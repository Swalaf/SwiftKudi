<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\MarketplaceFeedImporter;
use App\Services\OpenStreetMapFeed;
use Illuminate\Console\Command;

class SyncOpenStreetMapServices extends Command
{
    protected $signature = 'marketplace:sync-osm-services {bbox : south,west,north,east} {--owner=} {--limit=100} {--dry-run}';
    protected $description = 'Import attributed local providers from OpenStreetMap for a geographic bounding box';

    public function handle(OpenStreetMapFeed $feed, MarketplaceFeedImporter $importer): int
    {
        $owner = (int) ($this->option('owner') ?: config('marketplace.feeds.freehire.owner_id'));
        if (!$owner || !User::query()->whereKey($owner)->exists()) {
            $this->error('Set MARKETPLACE_FEED_OWNER_ID or provide --owner with an existing user ID.');
            return self::INVALID;
        }
        try {
            $items = $feed->fetch((string) $this->argument('bbox'), (int) $this->option('limit'));
            $summary = $importer->import('services', $items, $owner, 'OpenStreetMap', (bool) $this->option('dry-run'));
        } catch (\Throwable $e) {
            $this->error($e->getMessage()); return self::FAILURE;
        }
        $this->table(['Fetched','Created','Updated','Skipped'], [[count($items),$summary['created'],$summary['updated'],$summary['skipped']]]);
        return $summary['skipped'] ? self::FAILURE : self::SUCCESS;
    }
}
