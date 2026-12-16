<?php

namespace App\Http\Controllers;

use App\Models\Job;
use App\Models\JobApplication;
use App\Models\JobBookmark;
use App\Models\MarketplaceCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\NotificationManager;
use App\Services\ContractService;

class JobController extends Controller
{
    protected NotificationManager $notificationManager;

    public function __construct(NotificationManager $notificationManager)
    {
        $this->notificationManager = $notificationManager;
    }
    /**
     * Display a listing of jobs.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'integer', 'exists:marketplace_categories,id'],
            'type' => ['nullable', 'in:full-time,part-time,contract,internship'],
            'level' => ['nullable', 'in:entry,intermediate,expert'],
            'budget_min' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'budget_max' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'location' => ['nullable', 'string', 'max:120'],
            'saved' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:recommended,newest,oldest,budget_high,budget_low'],
            'country' => ['nullable', 'string', 'size:2'],
            'delivery' => ['nullable', 'in:remote,local,hybrid,global'],
            'origin' => ['nullable', 'in:native,external,affiliate,partner'],
        ]);

        $discovery = app(\App\Services\DiscoveryFeed::class);
        $country = $discovery->country($request);
        $discoveryCountries = config('marketplace.discovery_countries');
        $recommended = ($validated['sort'] ?? 'recommended') === 'recommended';
        $gigs = $request->route('opportunity_kind') === 'gig';
        $listingRoute = $gigs ? 'gigs.index' : 'jobs.index';

        $query = Job::with(['user', 'category'])
            ->discoverable()
            ->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });

        // Employment vs gig is decided per row by DiscoveryFeed::isGig below; a NOT IN subquery
        // over the JSON column here scanned every job and was the slowest part of the page.
        if ($gigs) $query->gigListings();

        // Add buyer category filter
        $user = auth()->user();
        if ($user && $user->account_type === 'buyer') {
            // Check if buyer onboarding is enabled and category selection is required
            if (\App\Services\OnboardingSettingsService::isBuyerOnboardingEnabled() &&
                \App\Services\OnboardingSettingsService::isBuyerCategorySelectionRequired() &&
                $user->buyer_onboarding_completed) {

                $buyerCategories = $user->getBuyerCategories();
                if (!empty($buyerCategories)) {
                    $query->whereIn('category_id', $buyerCategories);
                }
            }
        }

        // Filter by category
        if (!empty($validated['category'])) {
            $query->where('category_id', $validated['category']);
        }

        // Filter by type
        if (!empty($validated['type'])) {
            $query->where('job_type', $validated['type']);
        }

        // Filter by experience level
        if (!empty($validated['level'])) {
            $query->where('experience_level', $validated['level']);
        }

        // Budget filters
        if (isset($validated['budget_min'])) {
            $query->where('budget_max', '>=', (float) $validated['budget_min']);
        }
        if (isset($validated['budget_max'])) {
            $query->where('budget_min', '<=', (float) $validated['budget_max']);
        }
        if (!empty($validated['location'])) {
            $query->where('location', 'like', '%' . trim($validated['location']) . '%');
        }
        $query->when($validated['delivery'] ?? null, fn ($q, $delivery) => $q->where('delivery_mode', $delivery))
            ->when($validated['origin'] ?? null, fn ($q, $origin) => $q->where('listing_origin', $origin));

        // Saved jobs
        if ($request->boolean('saved') && Auth::check()) {
            $query->whereHas('bookmarks', fn ($q) => $q->where('user_id', Auth::id()));
        }

        // Search
        if (!empty($validated['search'])) {
            $term = trim($validated['search']);
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', '%' . $term . '%')
                    ->orWhere('description', 'like', '%' . $term . '%')
                    ->orWhere('requirements', 'like', '%' . $term . '%')
                    ->orWhereHas('category', fn ($category) => $category->where('name', 'like', '%' . $term . '%'));
            });
        }

        // Sort
        $sort = $validated['sort'] ?? 'newest';
        switch ($sort) {
            case 'oldest':
                $query->oldest();
                break;
            case 'budget_high':
                $query->orderByDesc('budget_max');
                break;
            case 'budget_low':
                $query->orderBy('budget_min');
                break;
            default:
                $query->latest();
        }

        // Urgent jobs are fetched first so they are never cut by the 800-row limit; curation re-ranks the rest.
        if($recommended)$query->reorder()->orderByRaw('CASE WHEN urgent_until > ? THEN 0 ELSE 1 END', [now()])->orderByRaw("CASE WHEN listing_origin IN ('external','affiliate','partner') THEN 1 ELSE 0 END")->latest();
        $build = function () use ($query, $discovery, $gigs, $country, $recommended) {
            $rows = $query->limit(800)->get()->filter(fn ($job) => $discovery->isGig($job) === $gigs && $discovery->eligible($job, $country));

            if (!$recommended) return $rows->take(120)->values();
            // Paid "Urgent hiring" jobs stay on top after curation.
            [$urgent, $rest] = $discovery->curate($rows, $country, 120)->partition(fn ($job) => \App\Services\EmployerEarnings::isUrgent($job));

            return $urgent->concat($rest)->values();
        };
        // The same filters give the same list for everyone in a country, so reuse it for a few
        // minutes. Personal views (saved jobs, a buyer's chosen categories) are never cached.
        $personal = $request->boolean('saved') || ($user && $user->account_type === 'buyer');
        $selected = $personal ? $build() : \Illuminate\Support\Facades\Cache::remember(
            'jobs:list:v1:' . md5(json_encode([$gigs, $country, $validated])), now()->addMinutes(5), $build);
        $page = \Illuminate\Pagination\Paginator::resolveCurrentPage();
        $jobs = new \Illuminate\Pagination\LengthAwarePaginator($selected->forPage($page, 12)->values(), $selected->count(), 12, $page, ['path' => $request->url(), 'query' => $request->query()]);
        $categories = MarketplaceCategory::where('type', 'job')
            ->whereNull('parent_id')
            ->orderBy('name')
            ->get();

        $savedJobIds = Auth::check()
            ? JobBookmark::where('user_id', Auth::id())->pluck('job_id')->all()
            : [];

        return view('jobs.index', compact('jobs', 'categories', 'savedJobIds', 'country', 'discoveryCountries', 'recommended', 'gigs', 'listingRoute'));
    }

    /**
     * Display the specified job.
     */
    public function show($job)
    {
        $job = $job instanceof Job
            ? $job
            : (ctype_digit((string) $job)
                ? Job::query()->findOrFail((int) $job)
                : Job::query()->where('slug', $job)->firstOrFail());

        if (strtolower(trim((string) $job->getRawOriginal('status'))) !== 'active'
            && (!Auth::check() || Auth::id() !== $job->user_id)) {
            abort(404);
        }

        if (Auth::id() !== $job->user_id) {
            $job->increment('views_count');
        }

        // Load relationships
        $job->load(['user.freelancerProfile', 'category', 'applications.user.freelancerProfile']);

        // Check if user has applied
        $hasApplied = false;
        $isSaved = false;
        if (Auth::check()) {
            $hasApplied = JobApplication::where('job_id', $job->id)
                ->where('user_id', Auth::id())
                ->where('status', '!=', 'withdrawn')
                ->exists();
            $isSaved = JobBookmark::where('job_id', $job->id)->where('user_id', Auth::id())->exists();
        }

        // Related jobs
        $relatedJobs = Job::with('user')
            ->where('id', '!=', $job->id)
            ->where('category_id', $job->category_id)
            ->where('status', 'active')
            ->where(function ($query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->latest()
            ->limit(5)
            ->get();

        $clientJobsPosted = Job::where('user_id', $job->user_id)->count();
        $clientHires = JobApplication::whereHas('job', fn ($q) => $q->where('user_id', $job->user_id))
            ->where('status', 'hired')
            ->count();

        $discovery = app(\App\Services\DiscoveryFeed::class);
        $country = $discovery->country(request());
        $isEligible = $discovery->eligible($job, $country);
        $contacts = app(\App\Services\OpportunityContact::class)->details($job);
        $relatedJobs = $discovery->curate($relatedJobs, $country, 3);
        $proposalTemplate = Auth::check() && \Illuminate\Support\Facades\Schema::hasTable('application_profiles') ? DB::table('application_profiles')->where('user_id',Auth::id())->first() : null;
        return view('jobs.show', compact('proposalTemplate', 'isEligible', 'country', 'contacts', 'job', 'hasApplied', 'isSaved', 'relatedJobs', 'clientJobsPosted', 'clientHires'));
    }

    /**
     * Show the form for creating a new job.
     */
    public function create()
    {
        $categories = MarketplaceCategory::where('type', 'job')
            ->whereNull('parent_id')
            ->orderBy('name')
            ->get();

        $gigs = request()->route('opportunity_kind') === 'gig';
        return view('jobs.create', compact('categories', 'gigs'));
    }

    /**
     * Store a newly created job.
     */
    public function store(Request $request)
    {
        if (!app(\App\Services\SwiftKudiPass::class)->allows(Auth::user(), 'post_job')) {
            return \App\Services\EmployerEarnings::postPrice() > 0
                ? redirect()->route('jobs.create')->withInput()->with('info', 'You\'ve used your free job post this month. Add a post below to publish.')
                : redirect()->route('pass.show', ['for' => 'post_job', 'return' => url()->previous()])->withInput();
        }

        $request->validate([
            'opportunity_kind' => 'nullable|in:gig,job',
            'country_code' => 'required_unless:delivery_mode,global|nullable|string|size:2',
            'delivery_mode' => 'required|in:local,remote,hybrid,global',
            'contact_email' => 'nullable|email|max:254',
            'contact_phone' => ['nullable','regex:/^\+?[0-9 ()-]{7,25}$/'],
            'title' => 'required|string|max:160',
            'description' => 'required|string|max:20000',
            'category_id' => 'required|exists:marketplace_categories,id',
            'job_type' => 'required|in:full-time,part-time,contract,internship',
            'experience_level' => 'required|in:entry,intermediate,expert',
            'budget_min' => 'required|numeric|min:0|max:1000000000',
            'budget_max' => 'required|numeric|gte:budget_min|max:1000000000',
            'duration' => 'nullable|string|max:100',
            'location' => 'nullable|string|max:255',
            'positions_available' => 'required|integer|min:1|max:50',
            'requirements' => 'nullable|string|max:10000',
            'benefits' => 'nullable|string|max:10000',
        ]);

        // Wrap in transaction for safety. Persist only validated marketplace fields.
        $payload = $request->only([
            'title', 'description', 'category_id', 'job_type', 'experience_level',
            'budget_min', 'budget_max', 'duration', 'location', 'positions_available', 'country_code', 'delivery_mode',
        ]);
        $payload['source_metadata'] = array_merge(isset($job) ? ($job->source_metadata ?? []) : [], ['opportunity_kind' => $request->input('opportunity_kind', 'job'), 'contact_email' => $request->input('contact_email'), 'contact_phone' => $request->input('contact_phone')]);
        if ($payload['source_metadata']['opportunity_kind'] === 'gig') $payload['job_type'] = 'contract';
        if ($request->filled('country_code') && !array_key_exists(strtoupper($request->input('country_code')), config('marketplace.discovery_countries'))) throw ValidationException::withMessages(['country_code' => 'Choose a valid discovery country.']);
        $payload['country_code'] = strtoupper((string) ($payload['country_code'] ?? '')) ?: null;
        $payload['published_at'] = now();
        $payload['requirements'] = $this->normalizeListInput($request->input('requirements'));
        $payload['benefits'] = $this->normalizeListInput($request->input('benefits'));

        // Past the free post, this post uses one paid credit.
        $pass = app(\App\Services\SwiftKudiPass::class);
        $usesCredit = \App\Services\EmployerEarnings::postPrice() > 0 && !Auth::user()->isAdmin() && $pass->remaining(Auth::user(), 'post_job') === 0;

        $job = DB::transaction(function () use ($payload, $usesCredit) {
            if ($usesCredit && !\App\Models\User::whereKey(Auth::id())->where('post_credits', '>', 0)->decrement('post_credits')) {
                throw ValidationException::withMessages(['title' => 'Your job post credit was already used. Please buy another to post.']);
            }
            $job = new Job($payload);
            $job->user_id = Auth::id();
            $job->status = 'active';
            $job->expires_at = now()->addDays(30);
            $job->save();
            return $job;
        });

        // Notify job owner
        $this->notificationManager->notify(
            NotificationManager::EVENT_JOB_CREATED,
            $job->user,
            ['job_title' => $job->title]
        );

        return redirect()->route('jobs.show', $job)
            ->with('success', 'Job posted successfully!');
    }

    /**
     * Show the user's job posts.
     */
    public function myJobs()
    {
        $jobs = Job::with(['category', 'applications'])->ofOrigin('native')
            ->where('user_id', Auth::id())
            ->latest()
            ->paginate(10);

        return view('jobs.my-jobs', compact('jobs'));
    }

    /**
     * Show the user's job applications.
     */
    public function applications()
    {
        $applications = JobApplication::with(['job', 'job.user', 'contract'])
            ->where('user_id', Auth::id())
            ->latest()
            ->paginate(10);

        return view('jobs.applications', compact('applications'));
    }

    /**
     * Apply for a job.
     */
    public function apply(Request $request, Job $job)
    {
        $discovery = app(\App\Services\DiscoveryFeed::class);
        if (!$discovery->eligible($job, $discovery->country($request))) return back()->with('error', 'Confirm your country and check eligibility before applying.');
        if ($job->is_external) {
            return back()->with('error', 'This opportunity accepts applications through its listed provider.');
        }

        $request->validate([
            'cover_letter' => 'required|string|min:10|max:5000',
            'save_template' => 'nullable|boolean',
            'proposal_amount' => 'required|numeric|min:0|max:1000000000',
            'estimated_duration' => 'required|string|max:100',
        ]);

        if ($job->user_id === Auth::id()) {
            return back()->with('error', 'You cannot submit a proposal to your own job.');
        }
        if (!app(\App\Services\SwiftKudiPass::class)->allows(Auth::user(), 'apply')) {
            return redirect()->route('pass.show', ['for' => 'apply', 'return' => url()->previous()])->withInput();
        }
        if ($job->status !== 'active' || ($job->expires_at && $job->expires_at->isPast())) {
            return back()->with('error', 'This job is no longer accepting proposals.');
        }
        if ($job->is_fully_hired) {
            return back()->with('error', 'All available positions for this job have been filled.');
        }

        // Check if already applied
        $existingApplication = JobApplication::where('job_id', $job->id)
            ->where('user_id', Auth::id())
            ->first();

        if ($existingApplication) {
            return back()->with('error', 'You have already applied for this job.');
        }

        $application = DB::transaction(function () use ($request, $job) {
            $locked = Job::whereKey($job->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'active' || ($locked->expires_at && $locked->expires_at->isPast()) || $locked->is_fully_hired) throw ValidationException::withMessages(['cover_letter'=>'This gig is no longer accepting proposals.']);
            if (JobApplication::where('job_id',$job->id)->where('user_id',Auth::id())->exists()) throw ValidationException::withMessages(['cover_letter'=>'You have already applied for this gig.']);
            if ($request->boolean('save_template')) DB::table('application_profiles')->updateOrInsert(['user_id'=>Auth::id()],['intro'=>$request->cover_letter,'estimated_duration'=>$request->estimated_duration,'created_at'=>now(),'updated_at'=>now()]);
            $application = JobApplication::create([
                'job_id' => $job->id,
                'user_id' => Auth::id(),
                'cover_letter' => $request->cover_letter,
                'proposal_amount' => $request->proposal_amount,
                'estimated_duration' => $request->estimated_duration,
                'status' => 'pending',
            ]);
            $job->increment('applications_count');
            return $application;
        });

        // Notify job owner about new application
        $this->notificationManager->notify(
            NotificationManager::EVENT_JOB_APPLICATION_SUBMITTED,
            $job->user,
            [
                'application_id' => $application->id,
                'job_title' => $job->title,
                'applicant_name' => Auth::user()->name ?? 'A user',
                'recipient_role' => 'client',
                'action_url' => route('jobs.show', $job)
            ]
        );

        // Notify applicant about successful application submission
        $this->notificationManager->notify(
            NotificationManager::EVENT_JOB_APPLICATION_SUBMITTED,
            Auth::user(),
            [
                'application_id' => $application->id,
                'job_title' => $job->title,
                'recipient_role' => 'freelancer',
                'action_url' => route('jobs.show', $job)
            ]
        );

        return back()->with('success', 'Proposal submitted successfully.');
    }

    public function save(Job $job)
    {
        JobBookmark::firstOrCreate(['job_id' => $job->id, 'user_id' => Auth::id()]);
        return back()->with('success', 'Job saved.');
    }

    public function unsave(Job $job)
    {
        JobBookmark::where('job_id', $job->id)->where('user_id', Auth::id())->delete();
        return back()->with('success', 'Job removed from saved jobs.');
    }

    /**
     * Withdraw an application.
     */
    public function withdrawApplication(JobApplication $application)
    {
        if ($application->user_id !== Auth::id()) {
            abort(403);
        }

        if (!in_array($application->status, ['pending', 'reviewing', 'shortlisted'], true)) {
            return back()->with('error', 'This proposal can no longer be withdrawn.');
        }

        $application->status = 'withdrawn';
        $application->save();
        $application->job()->where('applications_count', '>', 0)->decrement('applications_count');

        return back()->with('success', 'Application withdrawn successfully.');
    }

    /**
     * Edit a job post.
     */
    public function edit(Job $job)
    {
        if ($job->user_id !== Auth::id()) {
            abort(403);
        }

        $categories = MarketplaceCategory::where('type', 'job')
            ->whereNull('parent_id')
            ->orderBy('name')
            ->get();

        return view('jobs.edit', compact('job', 'categories'));
    }

    /**
     * Update a job post.
     */
    public function update(Request $request, Job $job)
    {
        if ($job->user_id !== Auth::id()) {
            abort(403);
        }

        $request->validate([
            'opportunity_kind' => 'nullable|in:gig,job',
            'country_code' => 'required_unless:delivery_mode,global|nullable|string|size:2',
            'delivery_mode' => 'required|in:local,remote,hybrid,global',
            'contact_email' => 'nullable|email|max:254',
            'contact_phone' => ['nullable','regex:/^\+?[0-9 ()-]{7,25}$/'],
            'title' => 'required|string|max:160',
            'description' => 'required|string|max:20000',
            'category_id' => 'required|exists:marketplace_categories,id',
            'job_type' => 'required|in:full-time,part-time,contract,internship',
            'experience_level' => 'required|in:entry,intermediate,expert',
            'budget_min' => 'required|numeric|min:0|max:1000000000',
            'budget_max' => 'required|numeric|gte:budget_min|max:1000000000',
            'duration' => 'nullable|string|max:100',
            'location' => 'nullable|string|max:255',
            'positions_available' => 'required|integer|min:1|max:50',
            'requirements' => 'nullable|string|max:10000',
            'benefits' => 'nullable|string|max:10000',
        ]);

        $payload = $request->only([
            'title', 'description', 'category_id', 'job_type', 'experience_level',
            'budget_min', 'budget_max', 'duration', 'location', 'positions_available', 'country_code', 'delivery_mode',
        ]);
        $payload['source_metadata'] = array_merge(isset($job) ? ($job->source_metadata ?? []) : [], ['opportunity_kind' => $request->input('opportunity_kind', 'job'), 'contact_email' => $request->input('contact_email'), 'contact_phone' => $request->input('contact_phone')]);
        if ($payload['source_metadata']['opportunity_kind'] === 'gig') $payload['job_type'] = 'contract';
        if ($request->filled('country_code') && !array_key_exists(strtoupper($request->input('country_code')), config('marketplace.discovery_countries'))) throw ValidationException::withMessages(['country_code' => 'Choose a valid discovery country.']);
        $payload['country_code'] = strtoupper((string) ($payload['country_code'] ?? '')) ?: null;
        $payload['published_at'] = $job->published_at ?: $job->created_at;
        $payload['requirements'] = $this->normalizeListInput($request->input('requirements'));
        $payload['benefits'] = $this->normalizeListInput($request->input('benefits'));
        $job->update($payload);

        return redirect()->route('jobs.show', $job)
            ->with('success', 'Job updated successfully!');
    }

    /**
     * Close a job post.
     */
    public function close(Job $job)
    {
        if ($job->user_id !== Auth::id()) {
            abort(403);
        }

        $job->status = 'closed';
        $job->save();

        // Notify job owner that job is closed
        $this->notificationManager->notify(
            NotificationManager::EVENT_JOB_CLOSED,
            $job->user,
            ['job_title' => $job->title]
        );

        return back()->with('success', 'Job closed successfully.');
    }

    /**
     * Delete a job post.
     */
    public function destroy(Job $job)
    {
        if ($job->user_id !== Auth::id()) {
            abort(403);
        }

        $job->delete();

        return redirect()->route('jobs.my-jobs')
            ->with('success', 'Job deleted successfully.');
    }

    /**
     * Hire an applicant (for job owner).
     */
    public function hireApplicant(Request $request, JobApplication $application)
    {
        $job = $application->job;

        if ($job->user_id !== Auth::id()) {
            abort(403);
        }

        if ($job->status !== 'active' || ($job->expires_at && $job->expires_at->isPast())) {
            return back()->with('error', 'This job is no longer open for hiring.');
        }

        if (!in_array($application->status, ['pending', 'reviewing', 'shortlisted'], true)) {
            return back()->with('error', 'This proposal can no longer be hired.');
        }

        if ($job->is_fully_hired) {
            return back()->with('error', 'All available positions for this job have already been filled.');
        }

        // Profit-only mode: the client pays SwiftKudi's small hiring fee first; the hire completes once Paystack confirms it.
        if (\App\Services\PlatformFeePayments::only() && \App\Services\PlatformFeeCheckout::hireFee((float) ($application->proposal_amount ?: $job->budget_max ?: $job->budget_min ?: 0)) > 0) {
            try {
                return redirect()->away(app(\App\Services\PlatformFeeCheckout::class)->start(Auth::user(), 'hire:' . $application->id));
            } catch (\Throwable $e) {
                report($e);
                return back()->with('error', 'Checkout is not available right now. No payment was taken; please try again shortly.');
            }
        }

        $contract = app(\App\Services\GigHiring::class)->hire($application, $request->input('employer_notes'));

        return redirect()->route('contracts.show', $contract)->with('success', 'Applicant hired. The contract workroom is ready.');
    }

    /**
     * Reject an applicant.
     */
    public function rejectApplicant(JobApplication $application)
    {
        $job = $application->job;

        if ($job->user_id !== Auth::id()) {
            abort(403);
        }

        if (!in_array($application->status, ['pending', 'reviewing', 'shortlisted'], true)) {
            return back()->with('error', 'This proposal can no longer be declined.');
        }

        $application->status = 'rejected';
        $application->reviewed_at = now();
        $application->save();

        // Notify the rejected applicant
        $this->notificationManager->notify(
            NotificationManager::EVENT_JOB_APPLICANT_REJECTED,
            $application->user,
            [
                'application_id' => $application->id,
                'job_title' => $job->title,
                'reason' => 'The client has chosen to move forward with other candidates.',
                'recipient_role' => 'freelancer',
                'action_url' => route('jobs.show', $job),
            ]
        );

        // Notify the job owner
        $this->notificationManager->notify(
            NotificationManager::EVENT_JOB_APPLICANT_REJECTED,
            $job->user,
            [
                'application_id' => $application->id,
                'job_title' => $job->title,
                'applicant_name' => $application->user->name ?? 'An applicant',
                'recipient_role' => 'client',
                'action_url' => route('jobs.show', $job),
            ]
        );

        return back()->with('success', 'Application rejected.');
    }

    private function normalizeListInput(?string $value): array
    {
        if ($value === null || trim($value) === '') {
            return [];
        }

        return collect(preg_split('/[\r\n]+/', $value) ?: [])
            ->map(fn ($item) => trim((string) $item, " \t\n\r\0\x0B-•"))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

}
