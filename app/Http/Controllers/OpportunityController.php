<?php

namespace App\Http\Controllers;

use App\Models\Job;
use App\Models\OpportunityCandidate;
use App\Models\Task;
use App\Services\DiscoveryFeed;
use App\Services\OpportunityFeed;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class OpportunityController extends Controller
{
    public function index(Request $request, OpportunityFeed $feed)
    {
        // "Show me different ones" makes a new address on every click. Crawlers, which keep no
        // session cookie, looped on them thousands of times a day; send them to the plain list.
        if ($request->has('shuffle') && !$request->hasCookie(config('session.cookie'))) {
            return redirect()->to($request->fullUrlWithQuery(['shuffle' => null]), 301);
        }

        // Paid tasks are retired; old filter links land on freelance gigs.
        if ($request->query('type') === 'paid-task' && config('niche.retired.tasks')) {
            return redirect()->route('opportunities.index', ['type' => 'gig'], 301);
        }

        $request->validate([
            'type' => 'nullable|in:' . implode(',', array_merge(array_keys(OpportunityFeed::TYPES), ['paid-task'])),
            'q' => 'nullable|string|max:120',
        ]);

        $type = $request->query('type', $request->route('opportunity_type', 'all'));
        $q = trim((string) $request->query('q', ''));
        $result = $feed->build($request, $type, $q);
        $items = $result['items'];

        $page = max(1, (int) $request->query('page', 1));
        $opportunities = new LengthAwarePaginator($items->forPage($page, 12)->values(), $items->count(), 12, $page, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);
        $feed->recordImpressions($request, $opportunities->getCollection());

        $thin = $items->count() < 12 || $page >= $opportunities->lastPage();

        return view('opportunities.index', [
            'opportunities' => $opportunities,
            'country' => $result['country'],
            'countryInferred' => (bool) $request->session()->get('discovery_country_inferred'),
            'scope' => $result['scope'],
            'locality' => $result['locality'],
            'type' => $type,
            'q' => $q,
            'newCount' => $items->where('is_new', true)->count(),
            'saved' => $feed->savedKeys($request),
            'alternatives' => $thin ? $feed->alternatives($result['country'], $result['scope']) : [],
        ]);
    }

    /** Count the click (for relevance) and continue to the listing. Targets come from the database only. */
    /**
     * Opens an imported listing's original page. Members must be signed in (route uses auth), so the
     * free source link is a reason to register; listings with a contact use the contact button instead.
     */
    public function go(Request $request, OpportunityFeed $feed, string $type, int $id)
    {
        $url = match ($type) {
            'job' => (function () use ($id) {
                $job = Job::findOrFail($id);
                abort_unless($job->is_external, 404);
                return $job->source_url;
            })(),
            'opportunity' => OpportunityCandidate::where('status', 'approved')->findOrFail($id)->source_url,
            // Funding: the organiser's apply page (or the full notice) from the funding catalogue.
            'funding' => (app(\App\Services\FundingCatalog::class)->find($id) ?? abort(404))['apply_url'] ?? null,
            default => abort(404),
        };
        abort_unless(is_string($url) && preg_match('#^https?://#i', $url), 404);

        try {
            $feed->recordClick($request, $type . ':' . $id);
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->away($url);
    }

    public function open(Request $request, OpportunityFeed $feed, string $type, int $id)
    {
        $target = match ($type) {
            'job' => route('jobs.show', Job::findOrFail($id)),
            'task' => route('tasks.show', Task::findOrFail($id)),
            'opportunity' => route('funding.show', OpportunityCandidate::where('status', 'approved')->findOrFail($id)->id),
            'service' => route('professional-services.show', \App\Models\ProfessionalService::findOrFail($id)),
            default => abort(404),
        };

        try {
            $feed->recordClick($request, $type . ':' . $id);
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->away($target);
    }
}
