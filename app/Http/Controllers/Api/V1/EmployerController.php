<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\RunsWebActions;
use App\Http\Controllers\Controller;
use App\Http\Controllers\JobController as WebJobs;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\MarketplaceCategory;
use App\Services\EmployerEarnings;
use App\Services\PlatformFeeCheckout;
use App\Services\PlatformFeePayments;
use App\Services\SwiftKudiPass;
use Illuminate\Http\Request;

/**
 * The client side in the app: post a job, see applicants, decline or hire. Posting and hiring run
 * the website's JobController, so the free post / post credits, Business plan, applicant-contact
 * rule and the 5% hiring fee (Paystack) behave exactly as on swiftkudi.com.
 */
class EmployerController extends Controller
{
    use RunsWebActions;

    /** Form choices plus what posting costs this member right now. */
    public function options(Request $request, SwiftKudiPass $pass)
    {
        $user = $request->user();

        return response()->json([
            'categories' => MarketplaceCategory::where('type', 'job')->whereNull('parent_id')->orderBy('name')->get(['id', 'name']),
            'job_types' => ['full-time' => 'Full time', 'part-time' => 'Part time', 'contract' => 'Contract', 'internship' => 'Internship'],
            'levels' => ['entry' => 'Entry level', 'intermediate' => 'Intermediate', 'expert' => 'Expert'],
            'delivery' => ['local' => 'On-site', 'remote' => 'Remote', 'hybrid' => 'Hybrid'],
            'posting' => self::postingStatus($user, $pass),
            'prices' => [
                'post_credit' => EmployerEarnings::postPrice(),
                'business' => EmployerEarnings::businessPrice(),
                'business_days' => EmployerEarnings::businessDays(),
                'business_posts' => EmployerEarnings::businessPosts(),
                'urgent' => EmployerEarnings::urgentPrice(),
                'urgent_days' => EmployerEarnings::urgentDays(),
                'applicants' => EmployerEarnings::applicantUnlockPrice(),
                'applicants_free' => EmployerEarnings::applicantFreeContacts(),
            ],
        ]);
    }

    public static function postingStatus($user, SwiftKudiPass $pass): array
    {
        return [
            'can_post' => $pass->allows($user, 'post_job'),
            'free_left' => $pass->remaining($user, 'post_job'),
            'credits' => (int) $user->post_credits,
            'business_until' => optional($user->business_until)->toIso8601String(),
            'is_business' => EmployerEarnings::isBusiness($user),
        ];
    }

    /** Same fields as the website's post-a-job form. 402 fee=post_credit when a post must be bought first. */
    public function store(Request $request, SwiftKudiPass $pass)
    {
        $user = $request->user()->refresh(); // post credits change between requests
        abort_unless($user->hasFeatureAccess('task_creation'), 403, 'Posting jobs is not open for your account yet.');
        if (!$pass->allows($user, 'post_job')) {
            return response()->json(['message' => "You've used your free job post this month.", 'fee_required' => true, 'fee' => 'post_credit',
                'naira' => EmployerEarnings::postPrice()], 402);
        }
        $before = Job::where('user_id', $user->id)->max('id') ?? 0;
        $this->asWebMember($request);
        $res = app(WebJobs::class)->store($request);
        $job = Job::where('user_id', $user->id)->where('id', '>', $before)->latest('id')->first();
        if (!$job) {
            return response()->json(['message' => $this->webResult($request, $res)['error'] ?? $this->webResult($request, $res)['message'] ?? 'Could not post the job. Please try again.'], 422);
        }

        return response()->json(['data' => $this->summary($job), 'posting' => self::postingStatus($user->fresh(), $pass)], 201);
    }

    public function index(Request $request)
    {
        $jobs = Job::where('user_id', $request->user()->id)->latest()->limit(100)->get();

        return response()->json(['data' => $jobs->map(fn ($j) => $this->summary($j))]);
    }

    /** One of my jobs with its applicants, ordered like the website (Pass members first, then newest). */
    public function show(Request $request, Job $job)
    {
        abort_unless($job->user_id === $request->user()->id, 404);
        $apps = $job->applications()->with('user.freelancerProfile')->where('status', '!=', 'withdrawn')->get()
            ->sortBy([fn ($a, $b) => (int) optional($b->user->pass_expires_at)->isFuture() <=> (int) optional($a->user->pass_expires_at)->isFuture(), ['created_at', 'desc']])
            ->values();
        $hireOpen = $job->status === 'active' && !($job->expires_at && $job->expires_at->isPast()) && !$job->is_fully_hired;

        return response()->json(['data' => $this->summary($job) + [
            'applicants_unlocked' => $job->applicants_unlocked_at !== null || EmployerEarnings::isBusiness($job->user),
            'applicants' => $apps->map(function (JobApplication $a, int $i) use ($job, $hireOpen) {
                $u = $a->user;
                $visible = EmployerEarnings::canSeeApplicant($job, $i);
                $amount = (float) ($a->proposal_amount ?: $job->budget_max ?: $job->budget_min ?: 0);

                return [
                    'id' => $a->id,
                    'status' => $a->status,
                    'cover_letter' => $a->cover_letter,
                    'proposal_amount' => (float) $a->proposal_amount,
                    'estimated_duration' => $a->estimated_duration,
                    'created_at' => $a->created_at?->toIso8601String(),
                    'user' => ['id' => $u->id, 'name' => $u->name, 'photo' => $u->photoUrl(), 'verified' => $u->isVerified(),
                        'has_pass' => (bool) optional($u->pass_expires_at)->isFuture(), 'title' => $u->freelancerProfile?->professional_title],
                    'contact_visible' => $visible,
                    'contact' => $visible ? array_filter(['email' => $u->email, 'phone' => $u->phone, 'whatsapp' => $u->freelancerProfile?->whatsapp]) : null,
                    'can_decide' => $hireOpen && in_array($a->status, ['pending', 'reviewing', 'shortlisted'], true),
                    'hire_fee' => PlatformFeePayments::only() ? PlatformFeeCheckout::hireFee($amount) : 0,
                ];
            }),
        ]]);
    }

    /** Hire: the 5% fee goes to Paystack first (authorization_url); with no fee the contract is created at once. */
    public function hire(Request $request, JobApplication $application)
    {
        abort_unless($application->job && $application->job->user_id === $request->user()->id, 404);
        $this->asWebMember($request);
        $res = app(WebJobs::class)->hireApplicant($request, $application);
        $out = $this->webResult($request, $res);
        abort_if(isset($out['error']) && !isset($out['authorization_url']), 422, $out['error'] ?? '');

        return response()->json($out + ['status' => $application->fresh()->status]);
    }

    public function decline(Request $request, JobApplication $application)
    {
        abort_unless($application->job && $application->job->user_id === $request->user()->id, 404);
        $this->asWebMember($request);
        $out = $this->webResult($request, app(WebJobs::class)->rejectApplicant($application));
        abort_if(isset($out['error']), 422, $out['error'] ?? '');

        return response()->json($out + ['status' => $application->fresh()->status]);
    }

    public function close(Request $request, Job $job)
    {
        abort_unless($job->user_id === $request->user()->id, 404);
        $this->asWebMember($request);
        app(WebJobs::class)->close($job);

        return response()->json(['data' => $this->summary($job->fresh())]);
    }

    private function summary(Job $job): array
    {
        return [
            'id' => $job->id,
            'slug' => $job->slug,
            'title' => $job->title,
            'status' => $job->status,
            'job_type' => $job->job_type,
            'budget_min' => (float) $job->budget_min,
            'budget_max' => (float) $job->budget_max,
            'applications_count' => (int) $job->applications_count,
            'views_count' => (int) $job->views_count,
            'positions_available' => (int) $job->positions_available,
            'urgent' => EmployerEarnings::isUrgent($job),
            'expires_at' => $job->expires_at?->toIso8601String(),
            'created_at' => $job->created_at?->toIso8601String(),
        ];
    }
}
