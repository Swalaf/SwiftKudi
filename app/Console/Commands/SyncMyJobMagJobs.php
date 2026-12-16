<?php

namespace App\Console\Commands;

use App\Models\Job;
use App\Models\User;
use App\Services\MarketplaceFeedImporter;
use App\Services\MyJobMagFeed;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SyncMyJobMagJobs extends Command
{
    protected $signature = 'marketplace:sync-myjobmag
        {--owner= : SwiftKudi user ID used as the internal feed owner}
        {--pages=60 : Most new job pages to read this run}
        {--recheck=60 : Most older jobs to re-check this run}
        {--dry-run : Fetch and validate without writing records}';

    protected $description = 'Synchronize Nigerian jobs from the public MyJobMag feed and re-check older ones';

    public function handle(MyJobMagFeed $feed, MarketplaceFeedImporter $importer): int
    {
        // Kill switch: MYJOBMAG_FEED_ENABLED=false stops the source, scheduled or by hand.
        if (!config('marketplace.feeds.myjobmag.enabled')) {
            $this->warn('MyJobMag feed is switched off (MYJOBMAG_FEED_ENABLED=false).');
            return self::SUCCESS;
        }
        $ownerId = (int) ($this->option('owner') ?: config('marketplace.feeds.myjobmag.owner_id'));
        if (!$ownerId || !User::query()->whereKey($ownerId)->exists()) {
            $this->error('Set MARKETPLACE_FEED_OWNER_ID or provide --owner with an existing user ID.');
            return self::INVALID;
        }

        $dry = (bool) $this->option('dry-run');
        try {
            $items = $feed->fetch((int) config('marketplace.feeds.myjobmag.limit', 100), (int) $this->option('pages'));
            $summary = $importer->import('jobs', $items, $ownerId, 'MyJobMag', $dry);
        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }

        $withContact = collect($items)->filter(fn ($i) => ($i['application_text'] ?? '') !== '')->count();
        $this->table(['Fetched', 'With application text', 'Created', 'Updated', 'Skipped'], [[
            count($items), $withContact, $summary['created'], $summary['updated'], $summary['skipped'],
        ]]);
        foreach ($summary['errors'] as $error) {
            $this->warn("Row {$error['row']}: {$error['message']}");
        }

        $this->recheck((int) $this->option('recheck'), $dry, collect($items)->pluck('reference')->all());

        return self::SUCCESS;
    }

    /**
     * Jobs drop out of the feed within a day; re-check the ones still within their week so they stay
     * listed while the page is up, and close the ones MyJobMag has taken down.
     */
    private function recheck(int $max, bool $dry, array $inFeed): void
    {
        $due = Job::where('source_name', 'MyJobMag')->where('status', 'active')
            ->where('published_at', '>=', now()->subDays(7))
            ->where('source_checked_at', '<', now()->subHours(20))
            ->whereNotIn('source_reference', $inFeed)
            ->orderBy('source_checked_at')->limit(max(0, $max))->get();

        $kept = $closed = 0;
        foreach ($due as $job) {
            sleep(3);
            // Existence check only (HEAD): the page itself is not downloaded again.
            try {
                $res = Http::withHeaders(['User-Agent' => 'SwiftKudiJobs/1.0 (+https://swiftkudi.com/copyright)'])->withoutRedirecting()->timeout(20)->head($job->source_url);
            } catch (\Throwable $e) {
                continue; // network trouble: try again next run
            }
            $moved = $res->redirect() && !preg_match('#myjobmag\.com/job/#i', (string) $res->header('Location'));
            $gone = in_array($res->status(), [404, 410], true) || $moved;
            if ($dry) {
                $gone ? $closed++ : ($res->successful() ? $kept++ : null);
                continue;
            }
            if ($gone) {
                $job->forceFill(['status' => 'expired'])->save();
                $closed++;
            } elseif ($res->successful()) {
                $job->forceFill(['source_checked_at' => now()])->saveQuietly();
                $kept++;
            }
        }
        $this->info(($dry ? '[dry run] ' : '') . "Re-checked {$due->count()} older jobs: {$kept} still up, {$closed} closed.");
    }
}
