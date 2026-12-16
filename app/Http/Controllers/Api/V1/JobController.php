<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\JobBookmark;
use App\Models\MarketplaceCategory;
use App\Services\DiscoveryFeed;
use App\Services\NotificationManager;
use App\Services\SwiftKudiPass;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Jobs and gigs for the app. Same visibility rules as /jobs and /gigs (discoverable, active,
 * not expired, country-eligible); the API has no session, so the country comes from ?country=.
 */
class JobController extends Controller
{
    public function index(Request $request, DiscoveryFeed $discovery)
    {
        $v = $request->validate([
            'kind' => ['nullable', 'in:job,gig'],
            'search' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'integer'],
            'type' => ['nullable', 'in:full-time,part-time,contract,internship'],
            'level' => ['nullable', 'in:entry,intermediate,expert'],
            'delivery' => ['nullable', 'in:remote,local,hybrid,global'],
            'location' => ['nullable', 'string', 'max:120'],
            'sort' => ['nullable', 'in:newest,budget_high,budget_low'],
            'country' => ['nullable', 'string', 'size:2'],
            'page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);
        $gigs = ($v['kind'] ?? 'job') === 'gig';
        $country = isset($v['country']) ? strtoupper($v['country']) : null;

        $rows = Cache::remember('api:jobs:v1:' . md5(json_encode([$v, $country])), now()->addMinutes(5), function () use ($v, $gigs, $country, $discovery) {
            $q = Job::with(['category', 'user'])->discoverable()->where('status', 'active')
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
            if ($gigs) $q->gigListings();
            $q->when($v['category'] ?? null, fn ($q, $c) => $q->where('category_id', $c))
                ->when($v['type'] ?? null, fn ($q, $t) => $q->where('job_type', $t))
                ->when($v['level'] ?? null, fn ($q, $l) => $q->where('experience_level', $l))
                ->when($v['delivery'] ?? null, fn ($q, $d) => $q->where('delivery_mode', $d))
                ->when($v['location'] ?? null, fn ($q, $l) => $q->where('location', 'like', '%' . trim($l) . '%'))
                ->when($v['search'] ?? null, function ($q, $term) {
                    $term = trim($term);
                    $q->where(fn ($w) => $w->where('title', 'like', "%$term%")->orWhere('description', 'like', "%$term%"));
                });
            match ($v['sort'] ?? 'newest') {
                'budget_high' => $q->orderByDesc('budget_max'),
                'budget_low' => $q->orderBy('budget_min'),
                default => $q->orderByRaw("CASE WHEN listing_origin IN ('external','affiliate','partner') THEN 1 ELSE 0 END")->latest(),
            };

            return $q->limit(800)->get()
                ->filter(fn ($job) => $discovery->isGig($job) === $gigs && $discovery->eligible($job, $country))
                ->take(240)->values();
        });

        $page = (int) ($v['page'] ?? 1);
        $saved = $request->user('sanctum') ? JobBookmark::where('user_id', $request->user('sanctum')->id)->pluck('job_id')->all() : [];

        return response()->json([
            'data' => $rows->forPage($page, 20)->map(fn ($job) => $this->card($job, $saved))->values(),
            'meta' => ['page' => $page, 'per_page' => 20, 'total' => $rows->count(), 'has_more' => $rows->count() > $page * 20],
        ]);
    }

    public function show(Request $request, $job)
    {
        $job = ctype_digit((string) $job) ? Job::findOrFail((int) $job) : Job::where('slug', $job)->firstOrFail();
        $user = $request->user('sanctum');
        if (strtolower(trim((string) $job->getRawOriginal('status'))) !== 'active' && $user?->id !== $job->user_id) {
            abort(404);
        }
        if ($user?->id !== $job->user_id) $job->increment('views_count');
        $job->load(['category', 'user']);

        return response()->json(['data' => $this->card($job, $user ? JobBookmark::where('user_id', $user->id)->pluck('job_id')->all() : []) + [
            'description' => $job->publicDescription(),
            'requirements' => $job->is_external ? $job->publicList(is_array($job->requirements) ? $job->requirements : (json_decode((string) $job->requirements, true) ?: [])) : $job->requirements,
            'benefits' => $job->is_external ? $job->publicList(is_array($job->benefits) ? $job->benefits : (json_decode((string) $job->benefits, true) ?: [])) : $job->benefits,
            'duration' => $job->duration,
            'positions_available' => $job->positions_available,
            'applications_count' => $job->applications_count,
            'is_external' => (bool) $job->is_external,
            // Same as the website: the original source link is free but only for signed-in members; the
            // poster's contact details come from POST /jobs/{job}/contact behind the Pass rule.
            // Gigs never link out: they are pitched on SwiftKudi or through the poster's own contact.
            'external_url' => $job->is_external && $user && !app(\App\Services\DiscoveryFeed::class)->isGig($job) ? $job->source_url : null,
            'source_requires_login' => $job->is_external && !$user,
            'source_name' => $job->source_name ?: $job->external_provider_name,
            'has_contact' => $job->is_external && (bool) app(\App\Services\OpportunityContact::class)->details($job),
            'client' => $job->is_external ? null : ['id' => $job->user_id, 'name' => $job->user?->name],
            'has_applied' => $user ? JobApplication::where('job_id', $job->id)->where('user_id', $user->id)->where('status', '!=', 'withdrawn')->exists() : false,
            'web_url' => route('jobs.show', $job),
        ]]);
    }

    public function categories()
    {
        return response()->json(['data' => MarketplaceCategory::where('type', 'job')->whereNull('parent_id')->orderBy('name')->get(['id', 'name'])]);
    }

    /** 402 with pass_required when the free monthly application is used; the app then offers the Pass. */
    public function apply(Request $request, Job $job, SwiftKudiPass $pass, NotificationManager $notify)
    {
        $data = $request->validate([
            'cover_letter' => 'required|string|min:10|max:5000',
            'proposal_amount' => 'required|numeric|min:0|max:1000000000',
            'estimated_duration' => 'required|string|max:100',
        ]);
        $user = $request->user();
        abort_if($job->is_external, 422, 'This opportunity accepts applications through its listed provider.');
        abort_if($job->user_id === $user->id, 422, 'You cannot submit a proposal to your own job.');
        if (!$pass->allows($user, 'apply')) {
            return response()->json(['message' => "You've used your free application this month.", 'pass_required' => true, 'for' => 'apply'], 402);
        }

        $application = DB::transaction(function () use ($job, $user, $data) {
            $locked = Job::whereKey($job->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'active' || ($locked->expires_at && $locked->expires_at->isPast()) || $locked->is_fully_hired) {
                throw ValidationException::withMessages(['cover_letter' => 'This job is no longer accepting proposals.']);
            }
            if (JobApplication::where('job_id', $job->id)->where('user_id', $user->id)->exists()) {
                throw ValidationException::withMessages(['cover_letter' => 'You have already applied for this job.']);
            }
            $application = JobApplication::create($data + ['job_id' => $job->id, 'user_id' => $user->id, 'status' => 'pending']);
            $job->increment('applications_count');

            return $application;
        });

        foreach ([[$job->user, 'client'], [$user, 'freelancer']] as [$to, $role]) {
            $notify->notify(NotificationManager::EVENT_JOB_APPLICATION_SUBMITTED, $to, [
                'application_id' => $application->id, 'job_title' => $job->title, 'applicant_name' => $user->name,
                'recipient_role' => $role, 'action_url' => route('jobs.show', $job),
            ]);
        }

        return response()->json(['success' => true, 'message' => 'Proposal submitted successfully.'], 201);
    }

    /**
     * Contact details of an imported job, like /contact/job/{id} on the website: one free listing
     * a month (reaching the same listing again is free), then 402 pass_required.
     */
    public function contact(Request $request, Job $job, SwiftKudiPass $pass, DiscoveryFeed $discovery)
    {
        $user = $request->user();
        abort_unless($job->is_external && $discovery->eligible($job, null), 404);
        $details = app(\App\Services\OpportunityContact::class)->details($job);
        abort_unless($details, 404);
        if (!$pass->mayReach($user, 'job', $job->id)) {
            return response()->json(['message' => "You've used your free application this month.", 'pass_required' => true, 'for' => SwiftKudiPass::reachAction('job')], 402);
        }
        $pass->recordReach($user, 'job', $job->id);

        return response()->json(['data' => $details]);
    }

    public function save(Request $request, Job $job)
    {
        JobBookmark::firstOrCreate(['job_id' => $job->id, 'user_id' => $request->user()->id]);

        return response()->json(['saved' => true]);
    }

    public function unsave(Request $request, Job $job)
    {
        JobBookmark::where('job_id', $job->id)->where('user_id', $request->user()->id)->delete();

        return response()->json(['saved' => false]);
    }

    public function applications(Request $request)
    {
        $apps = JobApplication::with('job')->where('user_id', $request->user()->id)->latest()->paginate(20);

        return response()->json([
            'data' => $apps->getCollection()->map(fn ($a) => [
                'id' => $a->id, 'status' => $a->status, 'created_at' => $a->created_at?->toIso8601String(),
                'job' => $a->job ? ['id' => $a->job->id, 'slug' => $a->job->slug, 'title' => $a->job->title] : null,
            ]),
            'meta' => ['page' => $apps->currentPage(), 'has_more' => $apps->hasMorePages()],
        ]);
    }

    private function card(Job $job, array $saved): array
    {
        return [
            'id' => $job->id,
            'slug' => $job->slug,
            'title' => $job->title,
            // Same "who · where from" line as the website's gig card.
            'company' => $job->is_external ? ($job->external_provider_name ?: $job->source_name) : 'SwiftKudi project',
            'source' => $job->source_name ?: ($job->is_external ? 'Partner listing' : 'SwiftKudi'),
            'employer_verified' => !$job->is_external && (bool) $job->user?->employer_verified_at,
            'excerpt' => \Illuminate\Support\Str::limit($job->publicDescription(), 180),
            'category' => $job->category?->name,
            'job_type' => $job->job_type,
            'experience_level' => $job->experience_level,
            'location' => $job->location,
            'delivery_mode' => $job->delivery_mode,
            'budget_min' => $job->budget_min !== null ? (float) $job->budget_min : null,
            'budget_max' => $job->budget_max !== null ? (float) $job->budget_max : null,
            'currency' => $job->currency_code ?: 'NGN',
            'origin' => $job->listing_origin ?: 'native',
            'posted_at' => ($job->published_at ?? $job->created_at)?->toIso8601String(),
            'expires_at' => $job->expires_at?->toIso8601String(),
            'saved' => in_array($job->id, $saved, true),
        ];
    }
}
