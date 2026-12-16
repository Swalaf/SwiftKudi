<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\RunsWebActions;
use App\Http\Controllers\ChatController as WebChat;
use App\Http\Controllers\Controller;
use App\Http\Controllers\SupportChatController;
use App\Models\MarketplaceConversation;
use App\Models\MarketplaceMessage;
use App\Models\UserBlock;
use App\Services\SwiftKudiPass;
use Illuminate\Http\Request;

/** Messages tab. Same conversations as /chat; starting one uses the same Pass rule (mayContact). */
class ChatController extends Controller
{
    use RunsWebActions;

    public function index(Request $request)
    {
        $uid = $request->user()->id;
        // Conversations with members you blocked are hidden.
        $blocked = UserBlock::blockedBy((int) $uid);
        $page = MarketplaceConversation::forUser($uid)
            ->when($blocked, fn ($q) => $q->whereNotIn('buyer_id', $blocked)->whereNotIn('seller_id', $blocked))
            ->with(['buyer', 'seller', 'latestMessage'])
            ->orderByDesc('last_message_at')->paginate(30);

        return response()->json([
            'data' => $page->getCollection()->map(function ($c) use ($uid) {
                $other = (int) $c->buyer_id === (int) $uid ? $c->seller : $c->buyer;

                return [
                    'id' => $c->id,
                    'type' => $c->type,
                    'status' => $c->status,
                    'other' => $other ? ['id' => $other->id, 'name' => $c->type === 'support' ? 'SwiftKudi Support' : $other->name, 'avatar' => $other->photoUrl()] : null,
                    'last_message' => $c->latestMessage?->message,
                    'last_message_at' => $c->last_message_at?->toIso8601String(),
                    'unread' => $c->messages()->where('sender_id', '!=', $uid)->where('is_read', false)->count(),
                ];
            }),
            'meta' => ['page' => $page->currentPage(), 'has_more' => $page->hasMorePages()],
        ]);
    }

    public function start(Request $request, SwiftKudiPass $pass)
    {
        $v = $request->validate([
            // Same conversation types the website lets members start (support has its own endpoint).
            'type' => ['required', 'in:task,professional_service,growth_service,digital_product,job'],
            'reference_id' => ['required', 'integer'],
            'participant_id' => ['required', 'integer', 'exists:users,id'],
        ]);
        $user = $request->user();
        abort_if((int) $v['participant_id'] === $user->id, 422, 'You cannot start a conversation with yourself.');
        abort_if(UserBlock::between($user->id, (int) $v['participant_id']), 403, "You can't message this member.");
        if (!$pass->mayContact($user, $v['type'], (int) $v['reference_id'], (int) $v['participant_id'])) {
            return response()->json(['message' => "You've used your free new conversation for this month.", 'pass_required' => true, 'for' => 'contact'], 402);
        }
        $c = MarketplaceConversation::findOrCreate($v['type'], $v['reference_id'], $user->id, $v['participant_id']);

        return response()->json(['data' => ['id' => $c->id]], 201);
    }

    public function messages(Request $request, MarketplaceConversation $conversation)
    {
        $uid = $request->user()->id;
        abort_unless($conversation->hasParticipant($uid), 403);
        $messages = $conversation->messages()->where('id', '>', (int) $request->query('since_id', 0))->orderBy('id')->limit(200)->get();
        MarketplaceMessage::whereIn('id', $messages->where('sender_id', '!=', $uid)->where('is_read', false)->pluck('id'))->update(['is_read' => true]);

        return response()->json([
            'data' => $messages->map(fn ($m) => self::message($m, (int) $uid)),
            'other' => (function () use ($conversation, $uid) {
                $o = (int) $conversation->buyer_id === (int) $uid ? $conversation->seller : $conversation->buyer;

                return $o ? ['id' => $o->id, 'name' => $conversation->type === 'support' ? 'SwiftKudi Support' : $o->name, 'avatar' => $o->photoUrl()] : null;
            })(),
            'type' => $conversation->type,
            'status' => $conversation->status,
        ]);
    }

    /**
     * Send through the website's ChatController@apiSend, so the recipient gets the same in-app,
     * email and push alert, and attachments (image/PDF/docs, 10 MB) work. Multipart for files.
     */
    public function send(Request $request, MarketplaceConversation $conversation)
    {
        $uid = $request->user()->id;
        abort_unless($conversation->hasParticipant($uid), 403);
        abort_if($conversation->status === 'closed', 422, 'This conversation is closed.');
        $otherId = (int) $conversation->buyer_id === (int) $uid ? (int) $conversation->seller_id : (int) $conversation->buyer_id;
        abort_if(UserBlock::between((int) $uid, $otherId), 403, "You can't message this member.");
        $request->merge(['conversation_id' => $conversation->id]);
        $this->asWebMember($request);
        $res = app(WebChat::class)->apiSend($request);
        if ($res->getStatusCode() >= 400) {
            return $res;
        }
        $m = MarketplaceMessage::findOrFail($res->getData(true)['message']['id']);

        return response()->json(['data' => self::message($m, $uid)], 201);
    }

    /** The member's one support thread with SwiftKudi (the website's "Chat with us"). */
    public function support(Request $request)
    {
        $member = $request->user();
        $agent = SupportChatController::agent();
        abort_unless($agent && !$member->is_admin, 404, 'Support chat is not available right now.');
        $c = MarketplaceConversation::findOrCreate('support', $member->id, $member->id, $agent->id);

        return response()->json(['data' => ['id' => $c->id]]);
    }

    public static function message(MarketplaceMessage $m, int $uid): array
    {
        return [
            'id' => $m->id,
            'mine' => (int) $m->sender_id === $uid,
            'message' => $m->message,
            'attachment' => $m->attachment_path ? [
                'type' => $m->attachment_type,
                'url' => route('api.v1.chat.attachment', $m),
                'is_image' => str_starts_with((string) $m->attachment_type, 'image/'),
            ] : null,
            'is_read' => (bool) $m->is_read,
            'created_at' => $m->created_at?->toIso8601String(),
        ];
    }

    /** Attachment download for participants (token auth), same storage as the website. */
    public function attachment(Request $request, MarketplaceMessage $message)
    {
        abort_unless($message->conversation && $message->conversation->hasParticipant($request->user()->id) && $message->attachment_path, 404);

        return \Illuminate\Support\Facades\Storage::disk('local')->response($message->attachment_path);
    }
}
