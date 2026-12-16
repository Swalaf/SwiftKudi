<?php

namespace App\Console\Commands;

use App\Models\UserBoost;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireBoosts extends Command
{
    protected $signature = 'boosts:expire';

    protected $description = 'End boosts whose time is up and remove the featured flag from their listings';

    public function handle(): int
    {
        $tables = ['job' => 'jobs', 'task' => 'tasks', 'service' => 'professional_services', 'product' => 'digital_products', 'growth' => 'growth_listings'];
        $ended = 0;

        UserBoost::where('is_active', true)->where('expires_at', '<=', now())->get()->each(function (UserBoost $boost) use ($tables, &$ended) {
            $boost->forceFill(['is_active' => false])->save();

            // Keep the listing featured if another boost for it is still running.
            $stillBoosted = UserBoost::where('is_active', true)->where('target_type', $boost->target_type)
                ->where('target_id', $boost->target_id)->where('expires_at', '>', now())->exists();
            if (!$stillBoosted && isset($tables[$boost->target_type])) {
                DB::table($tables[$boost->target_type])->where('id', $boost->target_id)->update(['is_featured' => false]);
            }
            $ended++;
        });

        $this->info("Ended {$ended} boosts.");

        return self::SUCCESS;
    }
}
