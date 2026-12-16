<?php

namespace App\Http\Controllers;

use App\Models\DigitalProduct;
use App\Models\GrowthListing;
use App\Models\Job;
use App\Models\ProfessionalService;
use App\Models\ServiceProviderProfile;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MarketplaceSearchController extends Controller
{
    /**
     * Unified public marketplace search backed by real SwiftKudi data.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'scope' => ['nullable', 'in:all,gigs,jobs,talent,services,products,growth,tasks'],
            'country' => ['nullable', 'string', 'size:2'],
            'delivery' => ['nullable', 'in:remote,local,hybrid,global'],
            'origin' => ['nullable', 'in:native,external,affiliate,partner'],
        ]);

        $term = trim((string) ($validated['q'] ?? ''));
        $scope = $validated['scope'] ?? 'all';
        $discovery = app(\App\Services\DiscoveryFeed::class);
        $country = $discovery->country($request);
        $delivery = $validated['delivery'] ?? '';
        $origin = $validated['origin'] ?? '';

        $gigs = collect();
        $jobs = collect();
        $talent = collect();
        $services = collect();
        $products = collect();
        $growth = collect();
        $tasks = collect();
        $counts = ['gigs' => 0, 'jobs' => 0, 'talent' => 0, 'services' => 0, 'products' => 0, 'growth' => 0, 'tasks' => 0];

        if ($term !== '') {
            $jobQuery = Job::query()
                ->active()
                ->with(['category', 'user'])
                ->where(function ($query) use ($term) {
                    $query->where('title', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%")
                        ->orWhere('requirements', 'like', "%{$term}%")
                        ->orWhereHas('category', fn ($category) => $category->where('name', 'like', "%{$term}%"));
                });

            $talentQuery = ServiceProviderProfile::query()
                ->publiclyListed()
                ->with('user')
                ->whereHas('user')
                ->where(function ($query) use ($term) {
                    $query->where('professional_title', 'like', "%{$term}%")
                        ->orWhere('bio', 'like', "%{$term}%")
                        ->orWhere('skills', 'like', "%{$term}%")
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$term}%"));
                });

            $serviceQuery = ProfessionalService::query()
                ->active()
                ->with(['category', 'seller'])
                ->where(function ($query) use ($term) {
                    $query->where('title', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%")
                        ->orWhereHas('category', fn ($category) => $category->where('name', 'like', "%{$term}%"));
                });

            $productQuery = DigitalProduct::query()
                ->active()
                ->with(['category', 'user'])
                ->where(function ($query) use ($term) {
                    $query->where('title', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%")
                        ->orWhereHas('category', fn ($category) => $category->where('name', 'like', "%{$term}%"));
                });

            $growthQuery = GrowthListing::query()
                ->active()
                ->with('seller')
                ->where(function ($query) use ($term) {
                    $query->where('title', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%")
                        ->orWhere('type', 'like', "%{$term}%");
                });

            $taskQuery = Task::query()
                ->active()
                ->where('is_sample', false)
                ->where(function ($query) use ($term) {
                    $query->where('title', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%")
                        ->orWhere('platform', 'like', "%{$term}%")
                        ->orWhere('task_type', 'like', "%{$term}%");
                });

            foreach ([$serviceQuery, $productQuery, $growthQuery, $taskQuery] as $listingQuery) {
                $listingQuery->when($country, fn ($query) => $query->where('country_code', $country))
                    ->when($delivery, fn ($query) => $query->where('delivery_mode', $delivery))
                    ->when($origin, fn ($query) => $query->where('listing_origin', $origin));
            }

            $talentQuery->when($country, fn ($query) => $query->where('country_code', $country))
                ->when($delivery === 'remote' || $delivery === 'global', fn ($query) => $query->where('works_remotely', true))
                ->when($delivery === 'local', fn ($query) => $query->where('works_remotely', false));

            $jobQuery->when($delivery, fn ($query) => $query->where('delivery_mode', $delivery))->when($origin, fn ($query) => $query->where('listing_origin', $origin));
            $gigCandidates=(clone $jobQuery)->gigListings()->latest()->limit(800)->get();
            $employmentCandidates=(clone $jobQuery)->whereNotIn('jobs.id',Job::select('id')->gigListings())->latest()->limit(800)->get();
            $eligible=$discovery->curate($gigCandidates,$country,120)->concat($discovery->curate($employmentCandidates,$country,120));
            $gigMatches = $eligible->filter(fn ($job) => $discovery->isGig($job))->values();
            $jobMatches = $eligible->reject(fn ($job) => $discovery->isGig($job))->values();
            $counts = ['gigs' => $gigMatches->count(), 'jobs' => $jobMatches->count(),
                'talent' => (clone $talentQuery)->count(), 'services' => (clone $serviceQuery)->count(),
                'products' => (clone $productQuery)->count(), 'growth' => (clone $growthQuery)->count(), 'tasks' => (clone $taskQuery)->count()];
            if ($scope === 'all' || $scope === 'gigs') $gigs = $gigMatches->take($scope === 'all' ? 8 : 24);
            if ($scope === 'all' || $scope === 'jobs') $jobs = $jobMatches->take($scope === 'all' ? 8 : 24);
            if ($scope === 'all' || $scope === 'talent') {
                $talent = $talentQuery->orderByDesc('average_rating')->orderByDesc('total_orders_completed')->limit($scope === 'all' ? 8 : 24)->get();
            }
            if ($scope === 'all' || $scope === 'services') {
                $services = $serviceQuery->orderByDesc('is_featured')->latest()->limit($scope === 'all' ? 8 : 24)->get();
            }
            if ($scope === 'all' || $scope === 'products') {
                $products = $productQuery->orderByDesc('is_featured')->latest()->limit($scope === 'all' ? 8 : 24)->get();
            }
            if ($scope === 'all' || $scope === 'growth') {
                $growth = $growthQuery->orderByDesc('is_featured')->latest()->limit($scope === 'all' ? 8 : 24)->get();
            }
            if ($scope === 'all' || $scope === 'tasks') {
                $tasks = $taskQuery->orderByDesc('is_featured')->latest()->limit($scope === 'all' ? 8 : 24)->get();
            }
        }

        return view('marketplace.search', compact('gigs', 'term', 'scope', 'country', 'delivery', 'origin', 'jobs', 'talent', 'services', 'products', 'growth', 'tasks', 'counts'));
    }
}
