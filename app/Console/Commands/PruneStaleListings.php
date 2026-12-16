<?php

namespace App\Console\Commands;

use App\Models\Job;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Imported job listings are only shown for 7 days, so older ones just take up space.
 * Expire them after 30 days and delete them after 120 days, unless a member applied or saved one.
 */
class PruneStaleListings extends Command
{
    protected $signature = 'listings:prune {--dry-run}';
    protected $description = 'Expire and delete old imported job listings nobody interacted with';

    public function handle(): int
    {
        $imported = fn () => Job::query()->whereIn('listing_origin', [Job::ORIGIN_EXTERNAL, Job::ORIGIN_AFFILIATE, Job::ORIGIN_PARTNER])
            ->whereDoesntHave('applications')
            ->whereNotIn('id', DB::table('job_bookmarks')->select('job_id'));
        $old = fn ($days) => fn ($q) => $q->whereRaw('COALESCE(published_at, created_at) < ?', [now()->subDays($days)]);

        $toExpire = $imported()->where('status', 'active')->where($old(30));
        $toDelete = $imported()->where($old(120));

        if ($this->option('dry-run')) {
            $this->info('Would expire ' . $toExpire->count() . ' and delete ' . $toDelete->count() . ' imported listings.');

            return self::SUCCESS;
        }

        $expired = $toExpire->update(['status' => 'expired', 'updated_at' => now()]);
        $deleted = 0;
        $toDelete->select('id')->chunkById(500, function ($rows) use (&$deleted) {
            $deleted += Job::whereIn('id', $rows->pluck('id'))->delete();
        });
        $this->info("Expired {$expired}, deleted {$deleted} imported listings.");

        return self::SUCCESS;
    }
}
