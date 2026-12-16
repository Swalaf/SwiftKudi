<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\JobicyFeed;
use App\Services\MarketplaceFeedImporter;
use Illuminate\Console\Command;

class SyncJobicyJobs extends Command
{
    protected $signature = 'marketplace:sync-jobicy
        {--owner= : SwiftKudi user ID used as the internal feed owner}
        {--limit= : Maximum records to fetch}
        {--dry-run : Fetch and validate without writing records}';

    protected $description = 'Synchronize attributed remote jobs from the public Jobicy API';

    public function handle(JobicyFeed $feed, MarketplaceFeedImporter $importer): int
    {
        $ownerId = (int) ($this->option('owner') ?: config('marketplace.feeds.jobicy.owner_id'));
        $limit = (int) ($this->option('limit') ?: config('marketplace.feeds.jobicy.limit', 100));

        if (!$ownerId || !User::query()->whereKey($ownerId)->exists()) {
            $this->error('Set MARKETPLACE_FEED_OWNER_ID or provide --owner with an existing user ID.');
            return self::INVALID;
        }

        try {
            $items = $feed->fetch($limit);
            $summary = $importer->import('jobs', $items, $ownerId, 'Jobicy', (bool) $this->option('dry-run'));
        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }

        $this->table(['Fetched', 'Created', 'Updated', 'Skipped'], [[
            count($items), $summary['created'], $summary['updated'], $summary['skipped'],
        ]]);
        foreach ($summary['errors'] as $error) {
            $this->warn("Row {$error['row']}: {$error['message']}");
        }

        return $summary['skipped'] ? self::FAILURE : self::SUCCESS;
    }
}
