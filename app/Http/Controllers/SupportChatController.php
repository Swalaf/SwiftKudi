<?php

namespace App\Http\Controllers;

use App\Models\MarketplaceConversation;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\Request;

/** The floating "Chat with us" button: one private conversation between a member and SwiftKudi support. */
class SupportChatController extends Controller
{
    public static function agent(): ?User
    {
        $configured = (int) SystemSetting::get('support_user_id', 0);

        return ($configured ? User::where('is_admin', true)->find($configured) : null)
            ?? User::where('is_admin', true)->where('is_suspended', false)->orderBy('id')->first();
    }

    public function open(Request $request)
    {
        $member = $request->user();
        if ($member->is_admin) {
            return redirect()->route('chat.index');
        }
        $agent = self::agent();
        if (!$agent) {
            return redirect()->route('support');
        }

        // reference_id is the member, so each member has exactly one support thread.
        $conversation = MarketplaceConversation::findOrCreate('support', $member->id, $member->id, $agent->id);

        return redirect()->route('chat.show', $conversation);
    }
}
