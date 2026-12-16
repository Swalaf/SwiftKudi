<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\FreehireFeed;
use App\Services\MarketplaceFeedImporter;
use Illuminate\Console\Command;

class SyncFreehireJobs extends Command
{
    protected $signature = 'marketplace:sync-freehire
        {--owner= : SwiftKudi user ID used as the internal feed owner}
        {--limit= : Maximum records to fetch}
        {--offset=0 : Freehire result offset}
        {--dry-run : Fetch and validate without writing records}';

    protected $description = 'Synchronize live, attributed jobs from the open Freehire API';

    public function handle(FreehireFeed $feed, MarketplaceFeedImporter $importer): int
    {
        $ownerId = (int) ($this->option('owner') ?: config('marketplace.feeds.freehire.owner_id'));
        $limit = (int) ($this->option('limit') ?: config('marketplace.feeds.freehire.limit', 100));

        if (!$ownerId || !User::query()->whereKey($ownerId)->exists()) {
            $this->error('Set MARKETPLACE_FEED_OWNER_ID or provide --owner with an existing user ID.');
            return self::INVALID;
        }

        try {
            $items = $feed->fetch($limit, (int) $this->option('offset'));
            $summary = $importer->import('jobs', $items, $ownerId, 'Freehire', (bool) $this->option('dry-run'));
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
