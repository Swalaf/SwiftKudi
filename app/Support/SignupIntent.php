<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Remembers what a visitor was doing when they were asked to sign up, so they land back
 * there afterwards. Someone who came to hire skips the account-type questions entirely.
 */
class SignupIntent
{
    /** Called on the sign-up and sign-in pages: ?next=/path&intent=hire */
    public static function remember(Request $request): void
    {
        $next = $request->query('next');
        if (!is_string($next) || !str_starts_with($next, '/') || str_starts_with($next, '//') || str_contains($next, '\\')) {
            return;
        }
        session(['url.intended' => url($next)]);
        if ($request->query('intent') === 'hire') {
            session(['signup_intent' => 'hire']);
        }
    }

    /** After an account is created: a hirer is set up as a client and needs no onboarding. */
    public static function apply(User $user): void
    {
        if (session()->has('url.intended')) {
            // Also kept server-side, in case the email link is opened in another browser.
            Cache::put('signup_return:' . $user->id, session('url.intended'), now()->addDays(3));
        }
        if (session()->pull('signup_intent') === 'hire' && !$user->account_type) {
            $user->forceFill(['account_type' => 'buyer', 'onboarding_completed' => true, 'buyer_onboarding_completed' => true])->save();
        }
    }

    /** Where to go once the email address is confirmed, if sign-up started somewhere specific. */
    public static function returnUrl(User $user): ?string
    {
        return Cache::pull('signup_return:' . $user->id);
    }

    /** True when this member must confirm their email before messaging. */
    public static function mustVerify(?User $user): bool
    {
        return $user && !$user->is_admin && empty($user->google_id) && !$user->hasVerifiedEmail()
            && \App\Models\SystemSetting::isEmailVerificationRequired();
    }

    /** Sign-up / sign-in link that returns to the current page (optionally to an anchor). */
    public static function url(string $route = 'register', ?string $intent = null, string $anchor = ''): string
    {
        return route($route, array_filter(['next' => request()->getRequestUri() . $anchor, 'intent' => $intent]));
    }
}
