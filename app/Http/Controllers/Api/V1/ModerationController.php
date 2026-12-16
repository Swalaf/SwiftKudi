<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\MarketplaceConversation;
use App\Models\MarketplaceMessage;
use App\Models\ProfessionalService;
use App\Models\User;
use App\Models\UserBlock;
use App\Models\UserReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Report content or members, and block members (Google Play user-generated content policy). */
class ModerationController extends Controller
{
    public const REASONS = ['spam_scam', 'harassment', 'inappropriate', 'fake_impersonation', 'other'];

    public function report(Request $request)
    {
        $v = $request->validate([
            'type' => ['required', 'in:user,job,service,conversation,message'],
            'id' => ['required', 'integer'],
            'reason' => ['required', 'in:' . implode(',', self::REASONS)],
            'details' => ['nullable', 'string', 'max:1000'],
        ]);
        $uid = (int) $request->user()->id;

        $reported = match ($v['type']) {
            'user' => User::findOrFail($v['id'])->id,
            'job' => Job::findOrFail($v['id'])->user_id,
            'service' => ProfessionalService::findOrFail($v['id'])->user_id,
            'conversation' => (function () use ($v, $uid) {
                $c = MarketplaceConversation::findOrFail($v['id']);
                abort_unless($c->hasParticipant($uid), 403);

                return (int) $c->buyer_id === $uid ? $c->seller_id : $c->buyer_id;
            })(),
            'message' => (function () use ($v, $uid) {
                $m = MarketplaceMessage::findOrFail($v['id']);
                abort_unless($m->conversation && $m->conversation->hasParticipant($uid), 403);

                return $m->sender_id;
            })(),
        };
        abort_if((int) $reported === $uid, 422, "You can't report yourself.");

        $report = UserReport::create([
            'reporter_id' => $uid,
            'reported_user_id' => $reported,
            'subject_type' => $v['type'],
            'subject_id' => $v['id'],
            'reason' => $v['reason'],
            'details' => $v['details'] ?? null,
        ]);

        try {
            Mail::raw(
                "New report #{$report->id}\nType: {$v['type']} #{$v['id']}\nReason: {$v['reason']}\nReported member: #{$reported}\nReporter: #{$uid}\n\n" . ($v['details'] ?? ''),
                fn ($m) => $m->to('support@swiftkudi.com')->subject("SwiftKudi report #{$report->id}: {$v['reason']}")
            );
        } catch (\Throwable $e) {
            Log::warning('Report email failed', ['report' => $report->id, 'error' => $e->getMessage()]);
        }

        return response()->json(['message' => 'Thanks. Our team will review this within 24 hours.'], 201);
    }

    public function blocks(Request $request)
    {
        $rows = UserBlock::where('blocker_id', $request->user()->id)->with('blocked')->latest()->get();

        return response()->json(['data' => $rows->filter(fn ($b) => $b->blocked)->map(fn ($b) => [
            'id' => $b->blocked->id,
            'name' => $b->blocked->name,
            'avatar' => $b->blocked->photoUrl(),
            'blocked_at' => $b->created_at?->toIso8601String(),
        ])->values()]);
    }

    public function block(Request $request)
    {
        $v = $request->validate(['user_id' => ['required', 'integer', 'exists:users,id']]);
        $uid = (int) $request->user()->id;
        abort_if((int) $v['user_id'] === $uid, 422, "You can't block yourself.");
        abort_if((bool) User::whereKey($v['user_id'])->value('is_admin'), 422, "SwiftKudi support can't be blocked.");
        UserBlock::firstOrCreate(['blocker_id' => $uid, 'blocked_id' => (int) $v['user_id']]);

        return response()->json(['message' => 'Blocked. They can no longer message you.'], 201);
    }

    public function unblock(Request $request, int $userId)
    {
        UserBlock::where('blocker_id', $request->user()->id)->where('blocked_id', $userId)->delete();

        return response()->json(['message' => 'Unblocked.']);
    }
}
