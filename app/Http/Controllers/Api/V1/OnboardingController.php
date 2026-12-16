<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\OnboardingController as WebOnboarding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * The website's sign-up quest for the app: same paths, trades and states as
 * onboarding/select-type, and saving runs the website's own storeAccountType, so the
 * account ends up exactly as if the member had onboarded on swiftkudi.com.
 */
class OnboardingController extends Controller
{
    /** Same list and wording as resources/views/onboarding/select-type.blade.php. */
    private const PATHS = [
        ['artisan', '🛠️', 'I fix, make or do things', 'Tailor, electrician, mechanic, hairdresser, caterer… get local customers.'],
        ['freelancer', '💻', 'I work online or in tech', 'Software, data, design, writing, marketing, IT support. Pitch for gigs and jobs.'],
        ['earner', '💰', 'I want to earn from small tasks', 'Like, follow, review and share for real businesses. Start in minutes.'],
        ['buyer', '🤝', 'I need to hire someone', 'Post a job free, compare offers and reviews, and pick the right person.'],
        ['task_creator', '📣', 'I want more customers or followers', 'Get real people to engage with your page, posts or business.'],
        ['digital_seller', '📦', 'I sell digital products', 'E-books, templates, courses and software.'],
    ];

    public function options()
    {
        $paths = self::PATHS;
        // Pre-funded tasks are closed in profit-only mode, so those paths are not offered.
        if (\App\Services\PlatformFeePayments::only()) {
            $paths = array_values(array_filter($paths, fn ($p) => !in_array($p[0], ['earner', 'task_creator'], true)));
        }
        $online = ['Tech & IT', 'Online & creative', 'Business & professional'];

        return response()->json([
            'paths' => array_map(fn ($p) => ['value' => $p[0], 'emoji' => $p[1], 'label' => $p[2], 'hint' => $p[3]], $paths),
            'trades' => collect(config('trades'))->map(fn ($trades, $group) => [
                'group' => $group, 'audience' => in_array($group, $online, true) ? 'online' : 'hands', 'trades' => array_values($trades),
            ])->values(),
            'countries' => collect(config('marketplace.discovery_countries'))->map(fn ($name, $code) => ['code' => $code, 'name' => $name])->values(),
            'states' => array_values(config('nigeria-states')),
        ]);
    }

    /** Body: path, country, trade?, trade_other?, state?, city?  → { user } */
    public function store(Request $request)
    {
        $user = $request->user();
        // The web action reads Auth::user() and the session; give it this member and a
        // throwaway in-memory session (its flash messages and redirect are not used here).
        Auth::guard('web')->setUser($user);
        $request->setLaravelSession(app('session')->driver('array'));
        app(WebOnboarding::class)->storeAccountType($request);

        // On the website the next onboarding page (freelancer profile, hirer categories, seller setup)
        // marks onboarding complete as soon as it opens. The app has no such page, so finish it here;
        // otherwise app members are sent back to onboarding the first time they open the website.
        $fresh = $user->fresh();
        if ($fresh->account_type && !$fresh->onboarding_completed) {
            $fresh->update(['onboarding_completed' => true, 'onboarding_completed_at' => now()]);
        }

        return response()->json(['user' => AuthController::profile($user->fresh())]);
    }
}
