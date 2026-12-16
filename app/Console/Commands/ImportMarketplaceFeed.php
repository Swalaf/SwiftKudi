<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\MarketplaceFeedImporter;
use Illuminate\Console\Command;

class ImportMarketplaceFeed extends Command
{
    protected $signature = 'marketplace:import-feed
        {type : jobs, services, products, or growth}
        {file : Absolute or project-relative JSON file}
        {--owner= : Existing SwiftKudi user ID used as the internal feed owner}
        {--source= : Public name of the feed or partner}
        {--dry-run : Validate and report without writing records}';

    protected $description = 'Import a permitted marketplace JSON feed with attribution and duplicate detection';

    public function handle(MarketplaceFeedImporter $importer): int
    {
        $ownerId = (int) $this->option('owner');
        $source = trim((string) $this->option('source'));
        $file = $this->resolveFile((string) $this->argument('file'));

        if (!$ownerId || !User::query()->whereKey($ownerId)->exists()) {
            $this->error('Provide --owner with an existing SwiftKudi user ID.');
            return self::INVALID;
        }
        if ($source === '') {
            $this->error('Provide --source with the feed or partner name.');
            return self::INVALID;
        }
        if (!is_file($file) || !is_readable($file)) {
            $this->error("Feed file is not readable: {$file}");
            return self::INVALID;
        }

        try {
            $decoded = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
            $items = isset($decoded['items']) ? $decoded['items'] : $decoded;
            if (!is_array($items) || !array_is_list($items)) {
                throw new \RuntimeException('The feed must be a JSON array or an object containing an items array.');
            }

            $summary = $importer->import(
                (string) $this->argument('type'),
                $items,
                $ownerId,
                $source,
                (bool) $this->option('dry-run')
            );
        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }

        $this->table(['Created', 'Updated', 'Skipped'], [[
            $summary['created'], $summary['updated'], $summary['skipped'],
        ]]);
        foreach ($summary['errors'] as $error) {
            $this->warn("Row {$error['row']}: {$error['message']}");
        }
        if ($this->option('dry-run')) {
            $this->info('Dry run complete. No records were written.');
        }

        return $summary['skipped'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function resolveFile(string $file): string
    {
        return str_starts_with($file, DIRECTORY_SEPARATOR) ? $file : base_path($file);
    }
}
