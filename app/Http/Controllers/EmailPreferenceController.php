<?php

namespace App\Http\Controllers;

use App\Models\NotificationPreference;
use Illuminate\Http\Request;

/**
 * Email preferences reachable from any email without signing in. The token is a long random
 * value stored per member; it only controls email preferences, never the account.
 */
class EmailPreferenceController extends Controller
{
    /** Categories a member can manage from an email link (security notices always stay on). */
    public const MANAGEABLE = [
        'jobs' => ['Opportunity alerts and weekly digest', 'New jobs, gigs and tasks that match you.'],
        'system' => ['Account tips and setup reminders', 'Welcome and at most two setup reminders.'],
        'marketing' => ['Ways to earn (monthly)', 'Off unless you turn it on.'],
        'messages' => ['Messages', 'When someone writes to you.'],
        'proposals' => ['Applications and proposals', 'Updates on jobs you applied for or posted.'],
        'payments' => ['Payments and wallet', 'Deposits, withdrawals and earnings.'],
    ];

    public function show(string $token)
    {
        $preference = $this->preference($token);

        return view('email-preferences.show', [
            'token' => $token,
            'preference' => $preference,
            'preferences' => $preference->resolvedPreferences(),
            'categories' => self::MANAGEABLE,
        ]);
    }

    public function update(Request $request, string $token)
    {
        $preference = $this->preference($token);
        $validated = $request->validate([
            'email' => ['nullable', 'array'],
            'email.*' => ['nullable', 'boolean'],
            'email_frequency' => ['required', 'in:instant,daily,weekly'],
        ]);

        $preferences = $preference->resolvedPreferences();
        foreach (array_keys(self::MANAGEABLE) as $category) {
            if ($category !== 'marketing') {
                $preferences[$category][NotificationPreference::CHANNEL_EMAIL] = (bool) ($validated['email'][$category] ?? false);
            }
        }

        $preference->forceFill(['preferences' => $preferences, 'email_frequency' => $validated['email_frequency']])->save();
        $preference->setMarketingEmail((bool) ($validated['email']['marketing'] ?? false));

        return redirect()->route('email.preferences', $token)->with('status', 'Your email preferences are saved.');
    }

    /** Confirmation page for the unsubscribe link in the email footer. */
    public function confirmUnsubscribe(string $token, string $category)
    {
        $this->preference($token);
        abort_unless($this->unsubscribable($category), 404);

        return view('email-preferences.unsubscribe', [
            'token' => $token,
            'category' => $category,
            'label' => $category === 'all' ? 'all optional SwiftKudi emails' : mb_strtolower(self::MANAGEABLE[$category][0] ?? NotificationPreference::categories()[$category]),
            'done' => false,
        ]);
    }

    /** One-click unsubscribe (RFC 8058 POST from mail clients, or the confirmation button). */
    public function unsubscribe(Request $request, string $token, string $category)
    {
        $preference = $this->preference($token);
        abort_unless($this->unsubscribable($category), 404);

        $preference->unsubscribe($category);

        if ($request->has('List-Unsubscribe') || !$request->acceptsHtml()) {
            return response()->noContent();
        }

        return view('email-preferences.unsubscribe', [
            'token' => $token,
            'category' => $category,
            'label' => $category === 'all' ? 'all optional SwiftKudi emails' : mb_strtolower(self::MANAGEABLE[$category][0] ?? NotificationPreference::categories()[$category]),
            'done' => true,
        ]);
    }

    protected function preference(string $token): NotificationPreference
    {
        abort_unless(strlen($token) >= 32, 404);

        return NotificationPreference::where('email_token', $token)->firstOrFail();
    }

    protected function unsubscribable(string $category): bool
    {
        return $category === 'all' || ($category !== 'security' && array_key_exists($category, NotificationPreference::categories()));
    }
}
