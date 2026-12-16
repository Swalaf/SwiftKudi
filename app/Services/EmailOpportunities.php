<?php

namespace App\Services;

use App\Models\Job;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Real listings for engagement emails, chosen with the same eligibility, matching and
 * ranking rules as the site (DiscoveryFeed, PersonalExperience, Matchmaker). Nothing is invented.
 */
class EmailOpportunities
{
    public function __construct(
        protected DiscoveryFeed $feed,
        protected PersonalExperience $personal
    ) {
    }

    /** The member's saved discovery preferences, or sensible defaults from their profile. */
    public function preferencesFor(User $user): array
    {
        $raw = DB::table('discovery_profiles')->where('user_id', $user->id)->value('preferences');
        $p = $raw ? (json_decode($raw, true) ?: []) : [];

        if (empty($p['skills']) && $user->freelancerProfile) {
            $p['skills'] = implode(', ', array_slice((array) $user->freelancerProfile->skills, 0, 6));
        }

        $country = strtoupper((string) ($p['country'] ?? $user->discovery_country ?? ''));
        if (!array_key_exists($country, config('marketplace.discovery_countries', []))) {
            $country = config('email-engagement.default_country', 'NG');
        }

        return array_merge([
            'goal' => 'gigs', 'focus' => 'open', 'skills' => '', 'experience' => 'any', 'work_mode' => 'any',
            'min_pay' => null, 'max_price' => null, 'currency' => 'NGN', 'pay_period' => 'any',
            'direct_only' => false, 'offers' => [],
        ], $p, ['country' => $country, 'max_age' => 14]);
    }

    /**
     * Listings published since $since that fit this member, best first.
     *
     * @return Collection<int, array{title:string,url:string,kind:string,location:string,source:string,date:?CarbonInterface,is_new:bool}>
     */
    public function forUser(User $user, CarbonInterface $since, ?int $limit = null): Collection
    {
        $limit ??= (int) config('email-engagement.items_per_email', 6);
        $p = $this->preferencesFor($user);
        $country = $p['country'];
        $blocked = $this->personal->blocked($user->id);
        $focus = Matchmaker::FOCUS[$p['focus'] ?? 'open'][1] ?? '';

        $jobs = Job::active()
            ->whereNotNull('published_at')
            ->where('published_at', '>=', $since)
            ->where('user_id', '!=', $user->id)
            ->latest('published_at')
            ->limit(1500)
            ->get()
            ->filter(fn (Job $job) => $this->feed->eligible($job, $country) && $this->personal->allows($job, $p, $blocked))
            ->sortByDesc(function (Job $job) use ($country, $focus) {
                $score = $this->feed->score($job, $country);
                if ($focus !== '' && preg_match('~' . $focus . '~i', $job->title)) {
                    $score += 500;
                }
                return $score;
            })
            ->unique(fn (Job $job) => mb_strtolower(trim($job->title)) . '|' . mb_strtolower((string) $job->external_provider_name));

        // At most two listings from the same provider keeps the email varied.
        $perProvider = [];
        $items = collect();
        foreach ($jobs as $job) {
            $provider = $this->personal->providerKey($job) ?? 'job:' . $job->id;
            if (($perProvider[$provider] = ($perProvider[$provider] ?? 0) + 1) > 2) {
                continue;
            }
            $items->push($this->jobItem($job));
            if ($items->count() >= $limit) {
                break;
            }
        }

        return $items->concat($this->memberTasks($user, $since, max(0, $limit - $items->count())))->values();
    }

    /** Open member tasks with free slots, for members who can earn from tasks. */
    protected function memberTasks(User $user, CarbonInterface $since, int $limit): Collection
    {
        if ($limit <= 0) {
            return collect();
        }

        return Task::openForWorkers()
            ->where('created_at', '>=', $since)
            ->where('user_id', '!=', $user->id)
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn (Task $task) => [
                'title' => $task->title,
                'url' => route('tasks.show', $task),
                'kind' => 'task',
                'location' => 'Online',
                'source' => 'SwiftKudi member',
                'date' => $task->created_at,
                'is_new' => $task->created_at->gt(now()->subHours(72)),
                'detail' => $task->worker_reward_per_task > 0 ? 'Reward per task: ' . number_format((float) $task->worker_reward_per_task, 2) : null,
            ]);
    }

    protected function jobItem(Job $job): array
    {
        $kind = $this->feed->isGig($job) ? 'gig' : 'job';

        return [
            'title' => Str::limit(strip_tags($job->title), 110),
            'url' => route('jobs.show', $job),
            'kind' => $kind,
            'location' => $job->delivery_mode === 'global' ? 'Remote, worldwide' : ($job->location ?: ($job->country_code ?: 'Remote')),
            'source' => $job->external_provider_name ?: ($job->is_external ? ($job->source_name ?: 'Partner listing') : 'SwiftKudi member'),
            'date' => $job->published_at,
            'is_new' => $job->published_at && $job->published_at->gt(now()->subHours(72)),
            'detail' => null,
        ];
    }
}
