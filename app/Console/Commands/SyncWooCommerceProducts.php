<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\MarketplaceFeedImporter;
use App\Services\WooCommerceProductFeed;
use Illuminate\Console\Command;

class SyncWooCommerceProducts extends Command
{
    protected $signature = 'marketplace:sync-woocommerce {store : Base URL of an approved WooCommerce store} {--owner=} {--limit=100} {--source=} {--dry-run}';
    protected $description = 'Import products from an approved public WooCommerce Store API';
    public function handle(WooCommerceProductFeed $feed, MarketplaceFeedImporter $importer): int
    {
        $owner = (int) ($this->option('owner') ?: config('marketplace.feeds.freehire.owner_id'));
        if (!$owner || !User::query()->whereKey($owner)->exists()) { $this->error('Provide a valid feed owner.'); return self::INVALID; }
        $source = (string) ($this->option('source') ?: parse_url($this->argument('store'), PHP_URL_HOST));
        try { $items = $feed->fetch($this->argument('store'), (int) $this->option('limit')); $summary = $importer->import('products', $items, $owner, $source, (bool) $this->option('dry-run')); }
        catch (\Throwable $e) { $this->error($e->getMessage()); return self::FAILURE; }
        $this->table(['Fetched','Created','Updated','Skipped'], [[count($items),$summary['created'],$summary['updated'],$summary['skipped']]]);
        return $summary['skipped'] ? self::FAILURE : self::SUCCESS;
    }
}
