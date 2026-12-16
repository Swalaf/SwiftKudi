<?php

namespace App\Services;

use App\Models\Job;
use App\Models\JobBookmark;
use App\Models\OpportunityCandidate;
use App\Models\ProfessionalService;
use App\Models\SavedListing;
use App\Models\SystemSetting;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The single opportunity feed: jobs, freelance gigs, member paid tasks and reviewed external
 * opportunities, filtered by eligibility and location scope, ranked for the member, deduplicated,
 * and lightly reshuffled each day. Listings a visitor keeps scrolling past sink; nothing is invented.
 */
class OpportunityFeed
{
    public const TYPES = [
        'all' => 'Everything',
        'job' => 'Jobs',
        'gig' => 'Freelance gigs',
        'ai-task' => 'AI work',
        'customer-service' => 'Customer service',
        'funding' => 'Funding',
        'hire' => 'Hire help',
    ];

    public const NEW_HOURS = 72;
    public const OLDER_DAYS = 14;
    // Times a listing can be shown without a click before it is moved down.
    public const FATIGUE_AFTER = 4;

    public function __construct(protected DiscoveryFeed $discovery)
    {
    }

    /**
     * @return array{items: Collection, country: ?string, scope: string, locality: ?string}
     */
    public function build(Request $request, string $type = 'all', string $q = ''): array
    {
        $country = $this->discovery->country($request);
        $scope = $this->discovery->scope($request);
        $locality = $this->discovery->locality($request);
        $visitor = $this->visitorKey($request);
        $keywords = $this->keywords($request);

        // The candidate set is the same for everyone with the same filters; ranking below is personal.
        $cacheKey = 'opportunity-feed:' . md5(json_encode([$country, $scope, $locality, $type, mb_strtolower($q)]));
        $gather = fn () => collect()
            ->concat($this->jobs($country, $scope, $locality, $type, $q))
            ->concat($this->memberTasks($country, $scope, $type, $q))
            ->concat($this->collected($country, $scope, $type, $q))
            ->concat($this->services($country, $scope, $locality, $type, $q))
            ->unique(fn ($item) => mb_strtolower($item['title']) . '|' . mb_strtolower((string) ($item['source'] ?? $item['feed'] ?? '')))
            ->values()
            ->all();
        try {
            // Stale-while-revalidate: building the set takes seconds, so visitors and crawlers are served the
            // last copy (up to 2 hours old) while one request refreshes it after its response has been sent.
            $slot = $cacheKey . ':v2';
            $stored = \Illuminate\Support\Facades\Cache::get($slot);
            if (is_array($stored) && isset($stored['at'], $stored['items'])) {
                $items = collect($stored['items']);
                if (time() - $stored['at'] > 600 && \Illuminate\Support\Facades\Cache::add($slot . ':lock', 1, 180)) {
                    app()->terminating(function () use ($gather, $slot) {
                        try {
                            \Illuminate\Support\Facades\Cache::put($slot, ['at' => time(), 'items' => $gather()], now()->addHours(2));
                        } catch (\Throwable $e) {
                            report($e);
                        } finally {
                            \Illuminate\Support\Facades\Cache::forget($slot . ':lock');
                        }
                    });
                }
            } else {
                $built = $gather();
                \Illuminate\Support\Facades\Cache::put($slot, ['at' => time(), 'items' => $built], now()->addHours(2));
                $items = collect($built);
            }
        } catch (\Throwable $e) {
            // An unwritable cache must never take the feed down.
            report($e);
            $items = collect($gather());
        }

        $history = $visitor ? DB::table('discovery_impressions')
            ->where('visitor_key', $visitor)
            ->whereIn('listing_key', $items->pluck('key'))
            ->get()->keyBy('listing_key') : collect();

        $seed = $visitor . '|' . now()->toDateString() . '|' . $request->query('shuffle', '');
        $items = $items
            ->map(function ($item) use ($history, $keywords, $country, $seed) {
                $item['score'] = $this->score($item, $history->get($item['key']), $keywords, $country, $seed);
                return $item;
            })
            ->sortByDesc('score')
            ->values();

        return ['items' => $this->spread($items), 'country' => $country, 'scope' => $scope, 'locality' => $locality];
    }

    /** Remember what was shown, so unclicked listings sink over time. */
    public function recordImpressions(Request $request, Collection $items): void
    {
        $visitor = $this->visitorKey($request);
        if (!$visitor || $items->isEmpty()) {
            return;
        }

        try {
            foreach ($items as $item) {
                $row = DB::table('discovery_impressions')->where('visitor_key', $visitor)->where('listing_key', $item['key'])->first();
                if (!$row) {
                    DB::table('discovery_impressions')->insertOrIgnore([
                        'visitor_key' => $visitor, 'listing_key' => $item['key'], 'shown_count' => 1,
                        'last_shown_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                    ]);
                } elseif (!$row->last_shown_at || now()->diffInMinutes($row->last_shown_at) >= 30) {
                    // A reload within 30 minutes is not a new impression.
                    DB::table('discovery_impressions')->where('id', $row->id)->update([
                        'shown_count' => $row->shown_count + 1, 'last_shown_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function recordClick(Request $request, string $key): void
    {
        $visitor = $this->visitorKey($request);
        if (!$visitor) {
            return;
        }

        $row = DB::table('discovery_impressions')->where('visitor_key', $visitor)->where('listing_key', $key)->first();
        $row
            ? DB::table('discovery_impressions')->where('id', $row->id)->update(['click_count' => $row->click_count + 1, 'clicked_at' => now(), 'updated_at' => now()])
            : DB::table('discovery_impressions')->insertOrIgnore(['visitor_key' => $visitor, 'listing_key' => $key, 'click_count' => 1, 'clicked_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
    }

    /** Useful next steps when the feed is thin, with real counts. */
    public function alternatives(?string $country, string $scope): array
    {
        $alternatives = [];

        $tasks = config('niche.retired.tasks') ? 0 : Task::openForWorkers()->count();
        if ($tasks > 0) {
            $alternatives[] = ['Paid tasks you can start now', "{$tasks} open " . Str::plural('task', $tasks) . ' with the reward and requirements shown up front.', route('tasks.index'), 'fa-list-check'];
        }

        $alternatives[] = ['Offer your skills', 'List a service so clients and businesses can hire you directly.', route('professional-services.create'), 'fa-hand-holding-heart'];

        $services = ProfessionalService::active()
            ->when($country, fn ($q) => $q->where(fn ($q) => $q->where('country_code', $country)->orWhereIn('delivery_mode', ['remote', 'global'])))
            ->count();
        if ($services > 0) {
            $alternatives[] = ['Hire help instead', "{$services} professionals and artisans" . ($country ? ' available to you' : '') . '.', route('opportunities.index', ['type' => 'hire']), 'fa-user-tie'];
        }

        if ($scope !== 'all') {
            $alternatives[] = ['Widen your search', 'You are seeing ' . mb_strtolower(DiscoveryFeed::SCOPES[$scope]) . ' only.', route('opportunities.index', ['scope' => 'all']), 'fa-globe'];
        }

        if (SystemSetting::isReferralEnabled()) {
            $alternatives[] = ['Invite people you know', 'Earn referral rewards when invited members meet the programme rules.', route('referrals.public'), 'fa-people-arrows'];
        }

        return $alternatives;
    }

    /** Keys saved by this member, for the save buttons. */
    public function savedKeys(Request $request): array
    {
        $user = $request->user();
        if (!$user) {
            return [];
        }

        return JobBookmark::where('user_id', $user->id)->pluck('job_id')->map(fn ($id) => 'job:' . $id)
            ->concat(SavedListing::where('user_id', $user->id)->get()->map(fn ($s) => $s->listing_type . ':' . $s->listing_id))
            ->all();
    }

    public function visitorKey(Request $request): ?string
    {
        if ($request->user()) {
            return 'u:' . $request->user()->id;
        }
        if (!$request->hasSession() || $request->header('DNT') === '1' || $request->header('Sec-GPC') === '1') {
            return null;
        }

        return 's:' . substr(hash_hmac('sha256', $request->session()->getId(), (string) config('app.key')), 0, 40);
    }

    // ------------------------------------------------------------------ sources

    protected function jobs(?string $country, string $scope, ?string $locality, string $type, string $q): Collection
    {
        if (in_array($type, ['funding', 'paid-task', 'hire'], true)) {
            return collect();
        }

        return Job::active()->discoverable()->whereNotNull('published_at')
            ->where('published_at', '>=', now()->subDays(21))
            ->where('published_at', '<=', now()->addMinutes(5))
            ->latest('published_at')->limit(1500)->get()
            // Cheap rejections first (the same freshness rules eligible() applies to imported listings), so the
            // expensive contact/text checks only run on listings that could still be shown.
            ->filter(fn (Job $job) => !$job->is_external || ($job->source_url && $job->source_checked_at && $job->source_checked_at->gte(now()->subHours(48)) && $job->published_at && $job->published_at->gte(now()->subDays(7))))
            ->filter(fn (Job $job) => $this->discovery->eligible($job, $country) && $this->discovery->inScope($job, $country, $scope, $locality))
            ->map(function (Job $job) {
                $kind = $this->discovery->isGig($job) ? 'gig' : 'job';
                $topic = $job->source_metadata['topic'] ?? (preg_match('/data annotat|data label|ai train|model evaluat|ai tutor|rlhf/i', $job->title) ? 'ai-tasks'
                    : (preg_match('/customer (?:support|service|success)|chat support|email support/i', $job->title) ? 'customer-service' : 'general'));

                return $this->item('job', $job->id, $kind, $job->title, $job->publicDescription(), route('jobs.show', $job), [
                    'topic' => $topic,
                    // Cards name the employer, not the site the listing came from.
                    'source' => $job->is_external ? ($job->external_provider_name ?: null) : 'SwiftKudi member',
                    'feed' => $job->is_external ? ($job->source_name ?: 'partner') : 'swiftkudi', // for mixing sources only, never shown
                    'date' => $job->published_at,
                    'deadline' => $job->expires_at,
                    'location' => $job->delivery_mode === 'global' ? 'Remote · worldwide' : ($job->delivery_mode === 'remote' ? 'Remote' . ($job->country_code ? ' · ' . $job->country_code : '') : ($job->location ?: ($job->city ?: $job->country_code))),
                    'pay' => $this->pay($job->budget_min, $job->budget_max, $job->currency_code ?: $job->salary_currency, $job->salary_visible),
                    'native' => !$job->is_external,
                    'featured' => (bool) $job->is_featured,
                    'external' => false,
                ]);
            })
            ->filter(fn ($item) => $this->matchesType($item, $type) && $this->matchesQuery($item, $q))
            ->values();
    }

    protected function memberTasks(?string $country, string $scope, string $type, string $q): Collection
    {
        if (config('niche.retired.tasks') || !in_array($type, ['all', 'paid-task'], true) || in_array($scope, ['local', 'international'], true)) {
            return collect();
        }

        return Task::openForWorkers()
            ->where(fn ($q) => $q->whereNull('country_code')->when($country, fn ($q) => $q->orWhere('country_code', $country)))
            ->latest()->limit(200)->get()
            ->map(fn (Task $task) => $this->item('task', $task->id, 'paid-task', $task->title, $task->description, route('tasks.show', $task), [
                'source' => 'SwiftKudi member',
                'date' => $task->created_at,
                'deadline' => $task->expires_at,
                'location' => 'Online',
                'pay' => $task->worker_reward_per_task > 0 ? 'Reward ₦' . number_format((float) $task->worker_reward_per_task) . ' per completed task' : null,
                'native' => true,
                'featured' => (bool) $task->is_featured,
                'external' => false,
            ]))
            ->filter(fn ($item) => $this->matchesQuery($item, $q))
            ->values();
    }

    protected function collected(?string $country, string $scope, string $type, string $q): Collection
    {
        // These records only link to the source website: shown when work listings may link out, behind sign-in.
        if (in_array($scope, ['local', 'national'], true) || $type === 'hire' || ListingContactExtractor::jobsNeedContact()) {
            return collect();
        }

        return OpportunityCandidate::where('status', 'approved')
            ->where('checked_at', '>=', now()->subHours(48))
            ->where(fn ($query) => $query->where('published_at', '<=', now())
                ->orWhere(fn ($q) => $q->where('kind', 'funding')->whereNull('published_at')->whereNotNull('deadline')))
            ->latest('published_at')->limit(500)->get()
            ->filter(function (OpportunityCandidate $r) use ($country) {
                if (($r->deadline && $r->deadline->isPast()) || ($r->published_at && $r->published_at->lt(now()->subDays($r->kind === 'funding' ? 30 : 7)))) {
                    return false;
                }
                return $r->worldwide || ($country && in_array($country, $r->eligible_countries ?? [], true));
            })
            ->map(fn (OpportunityCandidate $r) => $this->item('opportunity', $r->id, $r->kind, $r->title, $r->summary, route('opportunities.go', ['opportunity', $r->id]), [
                'source' => null,
                'feed' => $r->source_key, // for mixing sources only, never shown
                'date' => $r->published_at,
                'deadline' => $r->deadline,
                'location' => $r->worldwide ? 'Worldwide' : implode(', ', $r->eligible_countries ?? []),
                'pay' => null,
                'native' => false,
                'featured' => false,
                'external' => true,
            ]))
            ->filter(fn ($item) => ($type === 'all' || $type === $item['kind']) && $this->matchesQuery($item, $q))
            ->values();
    }

    /** Professionals, freelancers and artisans available to the visitor (the "Hire help" view). */
    protected function services(?string $country, string $scope, ?string $locality, string $type, string $q): Collection
    {
        if ($type !== 'hire') {
            return collect();
        }

        return ProfessionalService::active()->with('seller:id,name')
            ->orderByRaw("CASE WHEN listing_origin IN ('external','affiliate','partner') THEN 1 ELSE 0 END")
            ->latest('id')->limit(1500)->get()
            ->filter(fn (ProfessionalService $s) => $this->discovery->eligible($s, $country) && $this->discovery->inScope($s, $country, $scope, $locality))
            ->map(function (ProfessionalService $service) {
                $place = trim(implode(', ', array_filter([$service->city, $service->region])));
                $item = $this->item('service', $service->id, $service->provider_kind === 'artisan' ? 'artisan' : 'service',
                    $service->title, $service->description, route('professional-services.show', $service), [
                        'source' => $service->external_provider_name ?: ($service->seller->name ?? 'SwiftKudi member'),
                        'date' => $service->created_at,
                        'deadline' => null,
                        'location' => in_array($service->delivery_mode, ['remote', 'global'], true) ? 'Works remotely' : ($place ?: ($service->country_code ?: 'Location not stated')),
                        'pay' => (float) $service->price > 0 ? 'From ₦' . number_format((float) $service->price) . ($service->delivery_days ? ' · ' . $service->delivery_days . '-day delivery' : '') : null,
                        'native' => !$service->is_external,
                        'featured' => (bool) $service->is_featured,
                        'verified' => !$service->is_external && (bool) optional($service->seller)->verified_at,
                        'external' => false,
                    ]);
                $item['is_older'] = false; // a provider listing does not go stale like a vacancy

                return $item;
            })
            ->filter(fn ($item) => $this->matchesQuery($item, $q))
            ->values();
    }

    // ------------------------------------------------------------------ ranking

    protected function item(string $listingType, int $id, string $kind, string $title, ?string $summary, string $target, array $extra): array
    {
        $date = $extra['date'] ?? null;

        return array_merge([
            'key' => $listingType . ':' . $id,
            'listing_type' => $listingType,
            'id' => $id,
            'kind' => $kind,
            'topic' => 'general',
            'title' => Str::limit(trim(strip_tags($title)), 140),
            'summary' => Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $summary))), 220),
            'target' => $target,
            'url' => route('opportunities.open', ['type' => $listingType, 'id' => $id]),
            'is_new' => $date && $date->gt(now()->subHours(self::NEW_HOURS)),
            'is_older' => $date && $date->lt(now()->subDays(self::OLDER_DAYS)),
        ], $extra, [
            // Nothing leaves SwiftKudi: crawled jobs, services and funding all open on our own pages.
            'external' => false,
        ]);
    }

    protected function score(array $item, $history, array $keywords, ?string $country, string $seed): float
    {
        $hours = $item['date'] ? max(0, $item['date']->diffInHours(now())) : 24 * 30;
        $score = 60 * exp(-$hours / 96);

        $score += $item['native'] ? 25 : 0;
        $score += $item['featured'] ? 45 : 0; // paid Boost: near the top, still below very fresh member listings
        $score += !empty($item['verified']) ? 15 : 0; // ID-checked providers rank a little higher
        $score += $item['pay'] ? 6 : 0;
        $score += ($item['deadline'] && $item['deadline']->between(now(), now()->addDays(7))) ? 5 : 0;

        if ($keywords) {
            $text = mb_strtolower($item['title'] . ' ' . $item['summary']);
            $hits = collect($keywords)->filter(fn ($k) => mb_strpos($text, $k) !== false)->count();
            $score += min(60, $hits * 30);
        }

        if ($history) {
            if ($history->click_count > 0) {
                $score -= 15; // already opened: keep visible, make room for new
            } elseif ($history->shown_count >= self::FATIGUE_AFTER) {
                $score -= 40 + 10 * min(6, $history->shown_count - self::FATIGUE_AFTER);
            }
        }

        // Small daily reshuffle among similar listings; "Show me different" changes it.
        return $score + (crc32($seed . $item['key']) % 1000) / 1000 * 12;
    }

    /** Avoid long runs of one type or one provider. */
    protected function spread(Collection $items): Collection
    {
        // Same rules as before, but the last three kinds and the running count are tracked directly:
        // slicing the growing result list on every step made this quadratic and cost seconds per page.
        $result = [];
        $pending = $items->values()->all();
        $perSource = [];
        $lastKinds = [];
        $count = 0;

        while ($pending) {
            $picked = null;
            foreach ($pending as $i => $item) {
                $tooMany = count($lastKinds) === 3 && count(array_unique($lastKinds)) === 1 && $lastKinds[0] === $item['kind'];
                $sourceFull = ($perSource[$item['feed'] ?? $item['source']] ?? 0) >= 2 && !$item['native'] && $count < 12;
                if (!$tooMany && !$sourceFull) {
                    $picked = $i;
                    break;
                }
            }
            $picked ??= array_key_first($pending);
            $item = $pending[$picked];
            unset($pending[$picked]);
            $perSource[$item['feed'] ?? $item['source']] = ($perSource[$item['feed'] ?? $item['source']] ?? 0) + 1;
            $result[] = $item;
            $count++;
            $lastKinds[] = $item['kind'];
            if (count($lastKinds) > 3) {
                array_shift($lastKinds);
            }
        }

        return collect($result);
    }

    protected function keywords(Request $request): array
    {
        $skills = '';
        if ($user = $request->user()) {
            $raw = DB::table('discovery_profiles')->where('user_id', $user->id)->value('preferences');
            $skills = $raw ? (json_decode($raw, true)['skills'] ?? '') : '';
            if ($skills === '' && $user->freelancerProfile) {
                $skills = implode(',', array_slice((array) $user->freelancerProfile->skills, 0, 6));
            }
        } else {
            $skills = (string) ($request->session()->get('matching.preferences')['skills'] ?? '');
        }

        return collect(explode(',', (string) $skills))->map(fn ($s) => mb_strtolower(trim($s)))->filter(fn ($s) => mb_strlen($s) >= 3)->take(8)->values()->all();
    }

    protected function matchesType(array $item, string $type): bool
    {
        return match ($type) {
            'all' => true,
            'job', 'gig' => $item['kind'] === $type,
            'ai-task' => $item['topic'] === 'ai-tasks',
            'customer-service' => $item['topic'] === 'customer-service',
            default => false,
        };
    }

    protected function matchesQuery(array $item, string $q): bool
    {
        return $q === '' || mb_stripos($item['title'] . ' ' . $item['summary'], $q) !== false;
    }

    protected function pay($min, $max, ?string $currency, $visible = true): ?string
    {
        // Prices arrive as decimal strings: "0.00" is truthy, so compare as numbers.
        $min = (float) $min;
        $max = (float) $max;
        if (!$visible || ($min <= 0 && $max <= 0)) {
            return null;
        }
        $symbol = strtoupper((string) $currency) === 'NGN' ? '₦' : (strtoupper((string) $currency) . ' ');
        $fmt = fn ($v) => $symbol . number_format((float) $v);

        return $min && $max && (float) $min !== (float) $max ? $fmt($min) . ' – ' . $fmt($max) : $fmt($max ?: $min);
    }
}
