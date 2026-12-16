<?php

namespace App\Http\Controllers;

use App\Models\Job;
use App\Models\ProfessionalService;
use App\Services\DiscoveryFeed;
use App\Support\AdSource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Landing page for ad traffic (/start): says what SwiftKudi is, shows real open work first,
 * and offers a three-field signup. Ad clicks sent to /register are forwarded here.
 */
class LandingController extends Controller
{
    public function __invoke(Request $request, DiscoveryFeed $discovery)
    {
        AdSource::remember($request);
        \App\Support\SignupIntent::remember($request);
        if ($request->user()) {
            return redirect()->route('dashboard');
        }
        // New members from an ad start on Find work (no email check needed to browse), not the
        // dashboard, which asks them to confirm their email before showing anything.
        if (!$request->session()->has('url.intended')) {
            $request->session()->put('url.intended', route('opportunities.index'));
        }

        $country = $discovery->country($request) ?: 'NG';
        $data = Cache::remember('landing:v1:' . $country, now()->addMinutes(10), function () use ($discovery, $country) {
            $open = Job::discoverable()->where('status', 'active')
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
            $latest = (clone $open)->latest('published_at')->latest('id')->limit(80)->get()
                ->filter(fn ($job) => $discovery->eligible($job, $country))->take(6)->values();

            return [
                'latest' => $latest,
                'newThisWeek' => (clone $open)->where('created_at', '>=', now()->subDays(7))->count(),
                'openJobs' => (clone $open)->count(),
                'services' => ProfessionalService::where('status', 'active')->count(),
            ];
        });

        return view('landing.start', $data + [
            'inApp' => AdSource::isInAppBrowser($request->userAgent()),
            'referralCode' => session('referral_code') ?? $request->query('ref'),
        ]);
    }
}
