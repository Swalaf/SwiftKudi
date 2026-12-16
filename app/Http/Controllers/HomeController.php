<?php

namespace App\Http\Controllers;

use App\Models\Job;
use App\Models\ProfessionalService;
use App\Services\DiscoveryFeed;
use App\Services\FundingCatalog;
use App\Services\OpportunityContact;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/**
 * The homepage: work in Nigeria you can reach directly. A few fresh listings that carry a real
 * contact, funding closing soon, and people to hire. Built once every 10 minutes for everyone,
 * so a visit costs a handful of small queries at most.
 */
class HomeController extends Controller
{
    public function index(): View
    {
        $blocks = Cache::remember('home:blocks:v2', now()->addMinutes(10), function () {
            $jobs = $gigs = $people = collect();
            $counts = ['jobs' => 0, 'people' => 0, 'funding' => 0];

            try {
                // Two indexed queries instead of JSON scans over every job: fresh imports that
                // carry a contact, and listings members posted on SwiftKudi.
                $imported = Job::query()->active()->where('has_contact', true)
                    ->whereIn('listing_origin', [Job::ORIGIN_EXTERNAL, Job::ORIGIN_AFFILIATE, Job::ORIGIN_PARTNER])
                    ->where('published_at', '>=', now()->subDays(7))->where('published_at', '<=', now()->addMinutes(5))
                    ->where('source_checked_at', '>=', now()->subHours(48));
                $native = Job::query()->active()->where(fn ($q) => $q->whereNull('listing_origin')
                    ->orWhereNotIn('listing_origin', [Job::ORIGIN_EXTERNAL, Job::ORIGIN_AFFILIATE, Job::ORIGIN_PARTNER]));
                $counts['jobs'] = (clone $imported)->count() + (clone $native)->count();

                $discovery = app(DiscoveryFeed::class);
                $recent = $native->latest()->limit(30)->get()
                    ->concat($imported->latest('published_at')->limit(120)->get())
                    ->sortByDesc(fn ($job) => optional($job->published_at ?: $job->created_at)->timestamp);
                [$gigs, $jobs] = $recent->partition(fn ($job) => $discovery->isGig($job));
                $jobs = $jobs->take(6)->values();
                $gigs = $gigs->take(3)->values();
            } catch (\Throwable $e) {
                report($e);
            }

            try {
                $contact = app(OpportunityContact::class);
                $people = ProfessionalService::query()->active()->latest()->limit(60)->get()
                    ->filter(fn ($service) => !$service->is_external || $contact->details($service))
                    ->take(4)->values();
                $counts['people'] = ProfessionalService::query()->active()->count();
            } catch (\Throwable $e) {
                report($e);
            }

            try {
                $funding = app(FundingCatalog::class)->all();
                $counts['funding'] = $funding->count();
                $funding = $funding->take(4)->values();
            } catch (\Throwable $e) {
                report($e);
                $funding = collect();
            }

            return compact('jobs', 'gigs', 'people', 'funding', 'counts');
        });

        try {
            $blocks['reviews'] = \App\Models\SiteReview::summary();
        } catch (\Throwable $e) {
            report($e);
            $blocks['reviews'] = ['count' => 0, 'average' => 0, 'latest' => collect()];
        }

        return view('landing', $blocks);
    }
}
