<?php

namespace App\Http\Controllers;

use App\Models\Job;
use App\Models\ProfessionalService;
use App\Models\ServiceProviderProfile;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $maps = [
            ['url' => route('sitemap.pages'), 'lastmod' => now()],
            ['url' => route('sitemap.jobs'), 'lastmod' => Job::where('status', 'active')->max('updated_at')],
            ['url' => route('sitemap.services'), 'lastmod' => ProfessionalService::active()->max('updated_at')],
            ['url' => route('sitemap.freelancers'), 'lastmod' => ServiceProviderProfile::whereNotNull('slug')->max('updated_at')],
            ['url' => route('sitemap.funding'), 'lastmod' => now()->startOfDay()],
            ['url' => route('sitemap.investors'), 'lastmod' => \App\Models\Investor::max('updated_at')],
        ];

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($maps as $map) {
            $xml .= "  <sitemap>\n";
            $xml .= '    <loc>' . $this->xml($map['url']) . "</loc>\n";
            if (!empty($map['lastmod'])) {
                $xml .= '    <lastmod>' . $this->xml((string) \Illuminate\Support\Carbon::parse($map['lastmod'])->toAtomString()) . "</lastmod>\n";
            }
            $xml .= "  </sitemap>\n";
        }
        $xml .= '</sitemapindex>';

        return $this->xmlResponse($xml);
    }

    public function pages(): Response
    {
        $routeNames = [
            'home' => ['1.0', 'daily'],
            'jobs.index' => ['0.9', 'daily'],
            'freelancers.index' => ['0.9', 'daily'],
            'professional-services.index' => ['0.9', 'daily'],
            'support' => ['0.5', 'monthly'],
            'opportunities.index' => ['0.9', 'daily'],
            'gigs.index' => ['0.9', 'daily'],
            'trust.payments' => ['0.6', 'monthly'],
            'trust.safety' => ['0.6', 'monthly'],
            'referrals.public' => ['0.5', 'monthly'],
            'legal.privacy' => ['0.4', 'yearly'],
            'legal.terms' => ['0.4', 'yearly'],
        ];

        $routeNames['features.public'] = ['0.9', 'weekly'];
        foreach (config('public-features', []) as [$featureRoute]) {
            if ($featureRoute !== 'matching.start') {
                $routeNames[$featureRoute] = ['0.8', 'daily'];
            }
        }

        $routeNames['guides.index'] = ['0.7', 'monthly'];
        $routeNames['funding.index'] = ['0.9', 'daily'];
        $entries = [];
        foreach (array_keys(config('guides', [])) as $slug) {
            $entries[] = ['loc' => route('guides.show', $slug), 'priority' => '0.7', 'changefreq' => 'monthly'];
        }
        $routeNames['investors.index'] = ['0.8', 'weekly'];
        $routeNames['vc-firms.index'] = ['0.8', 'weekly'];
        $routeNames['scholarships.index'] = ['0.9', 'daily'];
        foreach ($routeNames as $name => [$priority, $frequency]) {
            if (!Route::has($name)) {
                continue;
            }
            $entries[] = [
                'loc' => route($name),
                'priority' => $priority,
                'changefreq' => $frequency,
            ];
        }

        return $this->urlSetResponse($entries);
    }

    /** Every open funding opportunity (worldwide). */
    public function funding(): Response
    {
        $entries = [];
        try {
            foreach (app(\App\Services\FundingCatalog::class)->all()->take(45000) as $fund) {
                $entries[] = ['loc' => route('funding.show', [$fund['id'], $fund['slug']]), 'priority' => '0.7', 'changefreq' => 'weekly'];
            }
        } catch (\Throwable $e) {
            report($e);
        }
        return $this->urlSetResponse($entries);
    }

    public function investors(): Response
    {
        $entries = \App\Models\Investor::listed()->orderBy('id')->get(['id', 'slug', 'updated_at'])
            ->map(fn ($i) => ['loc' => route('investors.show', [$i->id, $i->slug]), 'lastmod' => $i->updated_at, 'changefreq' => 'monthly', 'priority' => '0.6'])
            ->all();
        return $this->urlSetResponse($entries);
    }

    public function jobs(): Response
    {
        // Only jobs the site currently shows (fresh, checked imports and member jobs), so Google spends
        // its crawling on live listings rather than thousands of stale ones. Cached: it is slow to build.
        $entries = \Illuminate\Support\Facades\Cache::remember('sitemap:jobs:v2', now()->addMinutes(30), fn () => Job::query()
            ->active()->discoverable()
            ->where(function ($query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->orderByDesc('published_at')
            ->limit(5000)
            ->get(['id', 'slug', 'updated_at', 'published_at', 'listing_origin', 'source_metadata', 'source_url', 'source_checked_at'])
            ->filter(fn (Job $job) => $this->listable($job))
            ->map(fn (Job $job) => [
                'loc' => route('jobs.show', $job),
                'lastmod' => $job->updated_at,
                'changefreq' => 'daily',
                'priority' => '0.8',
            ])
            ->values()->all());

        return $this->urlSetResponse($entries);
    }

    public function services(): Response
    {
        $entries = ProfessionalService::query()
            ->active()
            ->orderBy('id')
            ->get(['id', 'slug', 'updated_at', 'listing_origin', 'source_metadata'])
            ->filter(fn (ProfessionalService $service) => $this->listable($service))
            ->map(fn (ProfessionalService $service) => [
                'loc' => route('professional-services.show', $service),
                'lastmod' => $service->updated_at,
                'changefreq' => 'weekly',
                'priority' => '0.8',
            ])
            ->all();

        return $this->urlSetResponse($entries);
    }

    public function freelancers(): Response
    {
        $entries = ServiceProviderProfile::query()
            ->publiclyListed()
            ->orderBy('id')
            ->get(['id', 'slug', 'updated_at'])
            ->map(fn (ServiceProviderProfile $profile) => [
                'loc' => route('freelancers.show', $profile->slug),
                'lastmod' => $profile->updated_at,
                'changefreq' => 'weekly',
                'priority' => '0.8',
            ])
            ->all();

        return $this->urlSetResponse($entries);
    }

    public function robots(): Response
    {
        // Same rules as public/robots.txt, which nginx serves first; keep the two in step.
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /dashboard',
            'Disallow: /notifications',
            'Disallow: /settings',
            'Disallow: /contracts',
            'Disallow: /chat',
            'Disallow: /wallet',
            'Disallow: /escrow',
            'Disallow: /disputes',
            'Disallow: /onboarding',
            'Disallow: /out/',
            'Disallow: /go/',
            'Disallow: /register',
            'Disallow: /login',
            'Disallow: /*?*shuffle=',
            'Disallow: /*?*next=',
            'Disallow: /*?*search=',
            'Disallow: /*?*saved=',
            'Sitemap: ' . route('sitemap.index'),
        ];

        return response(implode("\n", $lines) . "\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function urlSetResponse(array $entries): Response
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($entries as $entry) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . $this->xml($entry['loc']) . "</loc>\n";
            if (!empty($entry['lastmod'])) {
                $xml .= '    <lastmod>' . $this->xml((string) \Illuminate\Support\Carbon::parse($entry['lastmod'])->toAtomString()) . "</lastmod>\n";
            }
            if (!empty($entry['changefreq'])) {
                $xml .= '    <changefreq>' . $this->xml($entry['changefreq']) . "</changefreq>\n";
            }
            if (!empty($entry['priority'])) {
                $xml .= '    <priority>' . $this->xml($entry['priority']) . "</priority>\n";
            }
            $xml .= "  </url>\n";
        }
        $xml .= '</urlset>';

        return $this->xmlResponse($xml);
    }

    private function xmlResponse(string $xml): Response
    {
        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /** Crawled listings without a direct contact are not offered to search engines in contact-only mode. */
    private function listable($record): bool
    {
        return !$record->is_external
            || ($record instanceof \App\Models\Job ? !\App\Services\ListingContactExtractor::jobsNeedContact() : !\App\Services\ListingContactExtractor::contactOnly())
            || (bool) app(\App\Services\OpportunityContact::class)->details($record);
    }
}
