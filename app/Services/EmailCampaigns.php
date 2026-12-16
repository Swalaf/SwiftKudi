<?php

namespace App\Services;

use App\Models\Job;
use App\Models\JobBookmark;
use App\Models\Notification as AppNotification;
use App\Models\NotificationPreference;
use App\Models\ProfessionalService;
use App\Models\SystemSetting;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Automated engagement email. Every campaign uses real platform data, sends at most once per
 * member per window (dedupe keys), and goes through EmailDelivery for consent, caps and logging.
 */
class EmailCampaigns
{
    public const CAMPAIGNS = [
        'welcome', 'setup_reminder', 'opportunity_alert', 'weekly_digest',
        'activity_digest', 'inactive', 'saved_reminder', 'monetization', 'relaunch', 'profile_finish',
        'whats_new',
    ];

    protected bool $dryRun = false;
    protected array $stats = [];
    protected array $plan = [];

    public function __construct(
        protected EmailDelivery $delivery,
        protected EmailOpportunities $opportunities
    ) {
    }

    /** @return array{stats: array, plan: array} */
    public function run(string $campaign, bool $dryRun = false): array
    {
        if (!in_array($campaign, self::CAMPAIGNS, true)) {
            throw new \InvalidArgumentException("Unknown email campaign [$campaign].");
        }

        $this->dryRun = $dryRun;
        $this->stats = [];
        $this->plan = [];

        if (config('email-engagement.enabled') || $dryRun) {
            $this->{\Illuminate\Support\Str::camel($campaign)}();
        }

        return ['stats' => $this->stats, 'plan' => $this->plan];
    }

    // ---------------------------------------------------------------- campaigns

    /** Welcome new members (password and Google sign-ups) within a few days of joining. */
    protected function welcome(): void
    {
        $since = max($this->startedAt(), now()->subDays(3));

        $this->members()->where('created_at', '>=', $since)->each(function (User $user) {
            $steps = [];
            if (empty($user->account_type)) {
                $steps['Choose what you want to do on SwiftKudi'] = route('onboarding.select');
            }
            $steps['Tell us your skills and where you are'] = route('matching.start');
            $steps['Browse current opportunities'] = route('opportunities.index');
            if ($app = $this->appUrl()) {
                $steps['Get the SwiftKudi app on Google Play'] = $app;
            }

            $this->deliver($user, 'welcome', 'system', false, "welcome:{$user->id}", 'Welcome to SwiftKudi', [
                'heading' => 'Welcome to SwiftKudi',
                'preheader' => 'Find work, offer your skills or hire help in one place.',
                'paragraphs' => [
                    'SwiftKudi brings jobs, freelance gigs, paid tasks and local professionals together, so there is usually more than one way to move forward.',
                    'A few minutes on these steps makes your recommendations far more useful:',
                ],
                'links' => $steps,
                'items' => $this->opportunities->forUser($user, now()->subDays(7), 3)->all(),
                'note' => 'Listings come from members and partner sites. Always check requirements before you apply, and never pay to be hired.',
                'reason' => 'You are receiving this because you created a SwiftKudi account.',
            ]);
        });
    }

    /** Day 2 and day 7 after sign-up, only while setup is unfinished. */
    protected function setupReminder(): void
    {
        foreach ([2, 7] as $day) {
            $this->members()
                ->whereBetween('created_at', [now()->subDays($day + 1), now()->subDays($day)])
                ->where('created_at', '>=', $this->startedAt()->copy()->subDays(8))
                ->where(fn (Builder $q) => $q->whereNull('account_type')->orWhere('account_type', '')->orWhere('onboarding_completed', false))
                ->each(function (User $user) use ($day) {
                    $next = empty($user->account_type) ? route('onboarding.select') : route('dashboard');
                    $this->deliver($user, 'setup_reminder', 'system', true, "setup:{$user->id}:{$day}", 'Finish setting up your SwiftKudi account', [
                        'heading' => 'Your account is almost ready',
                        'paragraphs' => [
                            'Choosing what you want to do (find work, offer a service or hire) lets SwiftKudi show the opportunities that fit you instead of everything at once.',
                        ],
                        'actionUrl' => $next,
                        'actionLabel' => 'Finish setup',
                        'items' => $this->opportunities->forUser($user, now()->subDays(7), 3)->all(),
                        'reason' => 'You are receiving this because your SwiftKudi setup is not finished. We send this reminder at most twice.',
                        'unsubscribe' => 'system',
                    ]);
                });
        }
    }

    /** New matches since the member's last alert. Nothing new means nothing is sent. */
    protected function opportunityAlert(): void
    {
        $this->engagedMembers()->each(function (User $user) {
            $preference = NotificationPreference::forUser($user);
            if ($preference->email_frequency === 'weekly') {
                return;
            }

            $last = $this->lastSent($user, 'opportunity_alert');
            $since = $last && $last->gt(now()->subDays(3)) ? $last : now()->subDay();
            $items = $this->opportunities->forUser($user, $since);
            if ($items->count() < (int) config('email-engagement.alert_min_items', 3)) {
                $this->count('opportunity_alert', 'not_enough_new');
                return;
            }

            $this->deliver($user, 'opportunity_alert', 'jobs', true, 'alert:' . $user->id . ':' . now()->toDateString(),
                $items->count() . ' new opportunities for you', [
                    'heading' => 'New opportunities that match you',
                    'preheader' => $items->first()['title'],
                    'paragraphs' => ['Published since your last update and chosen for ' . $this->countryName($user) . ' and your preferences.'],
                    'items' => $items->all(),
                    'actionUrl' => route('opportunities.index'),
                    'actionLabel' => 'See all opportunities',
                    'links' => ['Change what you are matched with' => route('matching.start')],
                    'reason' => 'You are receiving opportunity alerts from SwiftKudi.',
                ]);
        });
    }

    /** Monday summary: the week's best matches plus real platform numbers. */
    protected function weeklyDigest(): void
    {
        $week = now()->format('o-W');
        $since = now()->subWeek();
        $newJobs = Job::active()->where('published_at', '>=', $since)->count();
        $newServices = ProfessionalService::active()->where('created_at', '>=', $since)->count();
        [$newFunding, $fundingLinks] = $this->fundingThisWeek($since);

        $this->engagedMembers()->each(function (User $user) use ($week, $since, $newJobs, $newServices, $newFunding, $fundingLinks) {
            $items = $this->opportunities->forUser($user, $since);
            $unread = AppNotification::where('user_id', $user->id)->where('is_read', false)->count();
            if ($items->isEmpty() && $unread === 0) {
                $this->count('weekly_digest', 'nothing_new');
                return;
            }

            $paragraphs = ["This week on SwiftKudi: {$newJobs} new jobs and gigs, and {$newServices} new services."];
            if ($newFunding > 0) {
                $paragraphs[] = number_format($newFunding).' new grants, fellowships and scholarships were added this week. A few that close soon are linked below.';
            }
            if ($unread > 0) {
                $paragraphs[] = "You have {$unread} unread " . ($unread === 1 ? 'notification' : 'notifications') . ' waiting.';
            }

            $this->deliver($user, 'weekly_digest', 'jobs', true, "digest:{$user->id}:{$week}", 'Your SwiftKudi week', [
                'heading' => 'Your week on SwiftKudi',
                'paragraphs' => $paragraphs,
                'items' => $items->all(),
                'actionUrl' => route('opportunities.index'),
                'actionLabel' => 'Explore opportunities',
                'links' => array_filter($fundingLinks + [
                    'Read your notifications' => $unread > 0 ? route('notifications.index') : null,
                    'Hire a professional' => route('professional-services.index'),
                    'Investors and VC firms' => route('investors.index'),
                    'Get the SwiftKudi app' => $this->appUrl(),
                ]),
                'reason' => 'You are receiving the SwiftKudi weekly digest.',
            ]);
        });
    }

    /** New funding this week, and links to three open to Nigerians that close in the next month. */
    protected function fundingThisWeek($since): array
    {
        try {
            $all = app(\App\Services\FundingCatalog::class)->all();
        } catch (\Throwable $e) {
            return [0, []];
        }
        $new = $all->filter(fn ($f) => $f['published_at'] && $f['published_at'] >= $since->toDateString())->count();
        $links = $all->whereIn('region', ['nigeria', 'africa', 'worldwide'])
            ->filter(fn ($f) => $f['deadline'] >= now()->addDays(5)->toDateString() && $f['deadline'] <= now()->addDays(35)->toDateString())
            ->take(3)
            ->mapWithKeys(fn ($f) => [\Illuminate\Support\Str::limit($f['title'], 70).' (closes '.\Illuminate\Support\Carbon::parse($f['deadline'])->format('j M').')' => route('funding.show', [$f['id'], $f['slug']])])
            ->all();
        return [$new, $links];
    }

    /** Notifications held back for members who chose a daily or weekly email digest. */
    protected function activityDigest(): void
    {
        $frequencies = now()->isMonday() ? ['daily', 'weekly'] : ['daily'];

        NotificationPreference::whereIn('email_frequency', $frequencies)->with('user')->get()
            ->each(function (NotificationPreference $preference) {
                $user = $preference->user;
                if (!$user || $user->is_suspended || !$user->email) {
                    return;
                }

                $since = $preference->last_digest_at ?? now()->subDay();
                $digestible = config('email-engagement.digestible_categories', []);
                $notifications = AppNotification::where('user_id', $user->id)
                    ->where('created_at', '>', $since)
                    ->latest()
                    ->limit(50)
                    ->get()
                    ->filter(fn ($n) => in_array(NotificationManager::categoryForEvent((string) (($n->data['event'] ?? null) ?: $n->type)), $digestible, true)
                        && $preference->channelEnabled(NotificationManager::categoryForEvent((string) (($n->data['event'] ?? null) ?: $n->type)), NotificationPreference::CHANNEL_EMAIL));

                if ($notifications->isEmpty()) {
                    $this->count('activity_digest', 'nothing_new');
                    return;
                }

                $items = $notifications->take(10)->map(fn ($n) => [
                    'title' => $n->title,
                    'url' => $n->data['action_url'] ?? $n->data['url'] ?? route('notifications.index'),
                    'kind' => 'update',
                    'location' => \Illuminate\Support\Str::limit(strip_tags((string) $n->message), 140),
                    'source' => null,
                    'date' => $n->created_at,
                    'is_new' => false,
                ])->values()->all();

                $status = $this->deliver($user, 'activity_digest', 'system', false, "activity:{$user->id}:" . now()->toDateString(),
                    'Your SwiftKudi updates', [
                        'heading' => 'Updates since your last digest',
                        'paragraphs' => ['You asked for a ' . $preference->email_frequency . ' summary instead of one email per update.'],
                        'items' => $items,
                        'actionUrl' => route('notifications.index'),
                        'actionLabel' => 'Open notifications',
                        'reason' => 'You chose ' . $preference->email_frequency . ' email digests.',
                    ]);

                if (!$this->dryRun && in_array($status, ['sent', 'logged', 'retrying'], true)) {
                    $preference->forceFill(['last_digest_at' => now()])->save();
                }
            });
    }

    /** One-off: tell existing members what changed (paid tasks paused, direct deals, free listings). Sent once per member. */
    protected function relaunch(): void
    {
        $this->members()->whereNotNull('email_verified_at')->where('is_admin', false)->each(function (User $user) {
            $first = trim(\Illuminate\Support\Str::of($user->name)->before(' ')) ?: 'there';
            $balance = (float) optional($user->wallet)->withdrawable_balance;
            $paragraphs = [
                "Hi {$first}, SwiftKudi has changed, and we think you'll like it.",
                'You can now find gigs and jobs near you, get hired directly by clients, and list your skill or trade for free so customers can find you. Artisans, freelancers and tech people are all welcome.',
                'Paid tasks are paused for now. Instead of small tasks, you can earn by offering your skills: clients contact you on SwiftKudi and pay you directly. SwiftKudi takes no cut of what they pay you.',
            ];
            if ($balance > 0) {
                $paragraphs[] = 'Your wallet balance of ₦' . number_format($balance, 2) . ' is still yours, and you can withdraw it any time from your wallet.';
            }
            $paragraphs[] = 'It takes about two minutes to set up: tell us your trade or skill and where you are, and we will show you what fits.';

            $this->deliver($user, 'relaunch', 'jobs', true, "relaunch:{$user->id}:2026-10",
                'SwiftKudi has changed: find gigs, get hired, list your skill free', [
                    'heading' => 'SwiftKudi has changed',
                    'paragraphs' => $paragraphs,
                    'actionUrl' => route('professional-services.create'),
                    'actionLabel' => 'List my skill free',
                    'links' => ['Find gigs and jobs near you' => route('opportunities.index'), 'Get the Verified badge' => route('verified.show')],
                    'reason' => 'You are receiving this because you have a SwiftKudi account.',
                ]);
        });
    }

    /** One-off: what's new in November 2026 (Android app, Google sign-in, investors, funding filter, reviews). Not scheduled; sent by hand. */
    protected function whatsNew(): void
    {
        $app = $this->appUrl();

        $this->members()->whereNotNull('email_verified_at')->where('is_admin', false)->each(function (User $user) use ($app) {
            $paragraphs = ["Here is what's new on SwiftKudi."];
            if ($app) {
                $paragraphs[] = '• The SwiftKudi app is on Google Play. Search jobs and gigs, get the employer\'s contact in one tap, see open funding and message people, all from your phone.';
            }
            $paragraphs[] = '• Sign in with Google, on the website and in the app. It opens your existing account as long as your Google account uses the same email.';
            $paragraphs[] = '• Investors and venture capital firms: a directory of who is investing, with their website and LinkedIn, for founders who are raising.';
            $paragraphs[] = '• Funding you can apply for: filter grants, fellowships and scholarships by who can apply, such as open to Nigerians or open internationally.';
            $paragraphs[] = '• Member reviews: read what other members say, and tell others how SwiftKudi worked for you.';
            $paragraphs[] = '• Safer chats: in the app you can report or block any member.';

            $this->deliver($user, 'whats_new', 'jobs', true, "whats_new:{$user->id}:2026-11",
                'New on SwiftKudi: the Android app, investors and more', [
                    'heading' => 'New on SwiftKudi',
                    'preheader' => 'The Android app, Google sign-in, investors, funding filters and member reviews.',
                    'paragraphs' => $paragraphs,
                    'actionUrl' => $app ?: route('opportunities.index'),
                    'actionLabel' => $app ? 'Get the app' : 'See what is new',
                    'links' => [
                        'Funding open to Nigerians' => route('funding.index', ['where' => 'nigerians']),
                        'Investors and VC firms' => route('investors.index'),
                        'Write a review' => route('reviews.create'),
                    ],
                    'reason' => 'You are receiving this because you have a SwiftKudi account.',
                ]);
        });
    }

    /** Members whose freelancer/artisan profile is not public yet: tell them exactly what to add. Once a month at most. */
    protected function profileFinish(): void
    {
        $this->members()->whereNotNull('email_verified_at')->where('is_admin', false)
            ->whereHas('freelancerProfile', fn ($q) => $q->whereNull('hidden_at'))
            ->with('freelancerProfile')
            ->each(function (User $user) {
                $profile = $user->freelancerProfile;
                if (!$profile || $profile->isPublic() || !$profile->missingForPublic()) {
                    return;
                }
                $first = trim(\Illuminate\Support\Str::of($user->name)->before(' ')) ?: 'there';
                $this->deliver($user, 'profile_finish', 'jobs', true, 'profile_finish:' . $user->id . ':' . now()->format('Y-m'),
                    'Your SwiftKudi profile is almost ready, ' . $first, [
                        'heading' => "Clients can't see your profile yet",
                        'paragraphs' => array_merge([
                            "Hi {$first}, you started a profile on SwiftKudi, but it isn't public yet. Clients only see finished profiles, so right now nobody can find you.",
                            'It takes about two minutes. Just add:',
                        ], array_map(fn ($need) => '• ' . ucfirst($need), $profile->missingForPublic()), [
                            'As soon as you save, your profile goes live and clients can message you directly. SwiftKudi takes no cut of what they pay you.',
                        ]),
                        'actionUrl' => route('professional-services.edit-profile'),
                        'actionLabel' => 'Finish my profile',
                        'reason' => 'You are receiving this because you started a profile on SwiftKudi.',
                    ]);
            });
    }

    /** After 7, 21 and 45 days away, only when something new is waiting. */
    protected function inactive(): void
    {
        $thresholds = config('email-engagement.inactive_after_days', [7, 21, 45]);
        $maxDays = (int) config('email-engagement.inactive_max_days', 180);

        $this->members()->each(function (User $user) use ($thresholds, $maxDays) {
            $lastSeen = $user->last_activity_at ?? $user->created_at;
            $daysAway = (int) $lastSeen->diffInDays(now());
            $threshold = collect($thresholds)->filter(fn ($t) => $daysAway >= $t)->max();
            if (!$threshold || $daysAway > $maxDays) {
                return;
            }

            $items = $this->opportunities->forUser($user, $lastSeen->max(now()->subDays(14)));
            if ($items->isEmpty()) {
                $this->count('inactive', 'nothing_new');
                return;
            }

            $this->deliver($user, 'inactive', 'jobs', true, "inactive:{$user->id}:{$threshold}:" . $lastSeen->toDateString(),
                'New on SwiftKudi since your last visit', [
                    'heading' => 'Here is what is new since your last visit',
                    'paragraphs' => ['These were published after you were last on SwiftKudi and fit ' . $this->countryName($user) . ' and your preferences.'],
                    'items' => $items->all(),
                    'actionUrl' => route('opportunities.index'),
                    'actionLabel' => 'Catch up',
                    'links' => array_filter([
                        'Update your preferences' => route('matching.start'),
                        'Get the SwiftKudi app' => $this->appUrl(),
                    ]),
                    'reason' => 'You are receiving this because you have not visited SwiftKudi for a while.',
                ]);
        });
    }

    /** Saved jobs that close within 3 days, or that have just closed. */
    protected function savedReminder(): void
    {
        JobBookmark::with(['job', 'user'])
            ->whereHas('job')
            ->whereHas('user', fn ($q) => $q->where('is_suspended', false)->whereNotNull('email'))
            ->get()
            ->groupBy('user_id')
            ->each(function (Collection $bookmarks) {
                $user = $bookmarks->first()->user;
                $items = [];
                $keys = [];

                foreach ($bookmarks as $bookmark) {
                    $job = $bookmark->job;
                    $closed = $job->status !== 'active' || ($job->expires_at && $job->expires_at->isPast());
                    $closing = !$closed && $job->expires_at && $job->expires_at->lte(now()->addDays(3));
                    if ($closed && $job->updated_at->lt(now()->subDays(7))) {
                        continue;
                    }
                    if (!$closed && !$closing) {
                        continue;
                    }

                    $state = $closed ? 'closed' : 'closing';
                    $keys[] = $bookmark->id . $state[0];
                    $items[] = [
                        'title' => $job->title,
                        'url' => route('jobs.show', $job),
                        'kind' => 'saved',
                        'location' => $closed ? 'No longer accepting applications' : 'Closes ' . $job->expires_at->diffForHumans(),
                        'source' => $job->external_provider_name ?: null,
                        'date' => null,
                        'is_new' => false,
                    ];
                }

                if (!$items) {
                    return;
                }

                $this->deliver($user, 'saved_reminder', 'jobs', true, 'saved:' . $user->id . ':' . md5(implode(',', $keys)),
                    count($items) === 1 ? 'A job you saved needs attention' : 'Jobs you saved need attention', [
                        'heading' => 'Update on jobs you saved',
                        'items' => $items,
                        'actionUrl' => route('jobs.index', ['saved' => 1]),
                        'actionLabel' => 'Open saved jobs',
                        'links' => ['Find similar opportunities' => route('opportunities.index')],
                        'reason' => 'You are receiving this because you saved these jobs on SwiftKudi.',
                    ]);
            });
    }

    /** Monthly, marketing opt-in only: practical ways to earn, with honest terms. */
    protected function monetization(): void
    {
        $openTasks = Task::openForWorkers()->count();
        $referrals = SystemSetting::isReferralEnabled();

        $this->engagedMembers()->each(function (User $user) use ($openTasks, $referrals) {
            $links = [];
            if (!ProfessionalService::where('user_id', $user->id)->exists()) {
                $links['Offer a service people can hire you for'] = route('professional-services.create');
            }
            if ($openTasks > 0) {
                $links["Browse {$openTasks} open paid " . ($openTasks === 1 ? 'task' : 'tasks')] = route('tasks.index');
            }
            if ($referrals) {
                $links['Invite friends with your referral link'] = route('referrals.index');
            }
            if (!$links) {
                return;
            }

            $this->deliver($user, 'monetization', 'marketing', true, "monetization:{$user->id}:" . now()->format('Y-m'),
                'Ways to earn on SwiftKudi this month', [
                    'heading' => 'Ways to earn on SwiftKudi this month',
                    'paragraphs' => ['A short list of options that are open to you right now.'],
                    'links' => $links,
                    'note' => 'Earnings depend on the work you complete and the rules shown on each page, including any fees. SwiftKudi does not guarantee income.',
                    'reason' => 'You are receiving this because you opted in to SwiftKudi recommendations.',
                ]);
        });
    }

    // ---------------------------------------------------------------- helpers

    /** Google Play listing, or null when it is not configured. */
    protected function appUrl(): ?string
    {
        return config('services.play_store_url') ?: null;
    }

    /** Members who can receive email, in batches. */
    protected function members(): Builder
    {
        return User::query()
            ->where(fn ($q) => $q->whereNull('is_suspended')->orWhere('is_suspended', false))
            ->whereNotNull('email')
            ->orderBy('id');
    }

    /** Members seen recently enough that a regular update is still welcome (protects sender reputation). */
    protected function engagedMembers(): Builder
    {
        $cutoff = now()->subDays((int) config('email-engagement.inactive_max_days', 180));

        return $this->members()->where(fn ($q) => $q->where('last_activity_at', '>=', $cutoff)
            ->orWhere(fn ($q) => $q->whereNull('last_activity_at')->where('created_at', '>=', $cutoff)));
    }

    protected function deliver(User $user, string $campaign, string $category, bool $optional, string $dedupeKey, string $subject, array $view): string
    {
        if (($this->stats[$campaign]['sent'] ?? 0) >= (int) config('email-engagement.batch', 150)) {
            return $this->count($campaign, 'batch_limit');
        }

        $options = [
            'category' => $category,
            'campaign' => $campaign,
            'optional' => $optional,
            'dedupe_key' => $dedupeKey,
            'unsubscribe_category' => $view['unsubscribe'] ?? ($optional ? $category : null),
        ];

        if ($this->dryRun) {
            $reason = $this->delivery->blockedReason($user, $user->email, $options);
            $this->plan[] = ['user_id' => $user->id, 'campaign' => $campaign, 'subject' => $subject, 'items' => count($view['items'] ?? []), 'result' => $reason ?? 'would_send'];
            return $this->count($campaign, $reason ?? 'would_send');
        }

        $data = array_merge([
            'recipient' => $user,
            'subjectLine' => $subject,
            'preferencesUrl' => $this->delivery->preferencesUrl($user),
            'unsubscribeUrl' => $options['unsubscribe_category'] ? $this->delivery->unsubscribeUrl($user, $options['unsubscribe_category']) : null,
            'actionUrl' => null,
            'actionLabel' => null,
        ], $view);

        $status = $this->delivery->send($user, $user->email, $subject, view('emails.engagement', $data)->render(), $options + [
            'text' => view('emails.engagement-text', $data)->render(),
        ]);

        return $this->count($campaign, in_array($status, ['sent', 'logged'], true) ? 'sent' : $status);
    }

    protected function count(string $campaign, string $result): string
    {
        $this->stats[$campaign][$result] = ($this->stats[$campaign][$result] ?? 0) + 1;
        return $result;
    }

    protected function lastSent(User $user, string $campaign): ?CarbonInterface
    {
        $sentAt = \App\Models\EmailDeliveryLog::where('user_id', $user->id)
            ->where('campaign', $campaign)
            ->whereIn('status', ['sent', 'logged'])
            ->latest('sent_at')
            ->value('sent_at');

        return $sentAt ? \Carbon\Carbon::parse($sentAt) : null;
    }

    /** Campaigns only consider members who joined after automated email was switched on. */
    protected function startedAt(): CarbonInterface
    {
        $value = SystemSetting::get('email_engagement_started_at');
        if (!$value) {
            $value = now()->toIso8601String();
            if (!$this->dryRun) {
                SystemSetting::set('email_engagement_started_at', $value, 'notification');
            }
        }

        return \Carbon\Carbon::parse($value);
    }

    protected function countryName(User $user): string
    {
        $code = $this->opportunities->preferencesFor($user)['country'];

        return config("marketplace.discovery_countries.$code", $code);
    }
}
