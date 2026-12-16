<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Where a new member came from (first touch, kept in the session until they sign up), so the
 * owner can see which ads bring real signups. Also spots in-app browsers (TikTok, Instagram,
 * Facebook…), where Google blocks its sign-in, so the Google button can be hidden there.
 */
class AdSource
{
    /** Click ids ad networks add to links => source name. */
    private const CLICK_IDS = ['ttclid' => 'tiktok_ads', 'fbclid' => 'facebook_ads', 'gclid' => 'google_ads', 'twclid' => 'x_ads', 'li_fat_id' => 'linkedin_ads'];

    public static function fromRequest(Request $request): ?string
    {
        foreach (self::CLICK_IDS as $param => $source) {
            if ($request->filled($param)) {
                return $source;
            }
        }
        $utm = strtolower(preg_replace('/[^a-z0-9_.-]/i', '', (string) $request->query('utm_source')));

        return $utm !== '' ? mb_substr($utm, 0, 40) : null;
    }

    public static function isAdClick(Request $request): bool
    {
        return collect(array_keys(self::CLICK_IDS))->contains(fn ($param) => $request->filled($param));
    }

    /** Remember the first source seen this visit; later pages don't overwrite it. */
    public static function remember(Request $request): void
    {
        $source = self::fromRequest($request);
        if ($source && !$request->session()->has('signup_source')) {
            $request->session()->put('signup_source', $source);
        }
    }

    public static function isInAppBrowser(?string $userAgent): bool
    {
        return (bool) preg_match('/BytedanceWebview|musical_ly|trill_|TikTok|Instagram|FBAN|FBAV|FB_IAB|Line\/|Snapchat|Twitter for|LinkedInApp/i', (string) $userAgent);
    }
}
