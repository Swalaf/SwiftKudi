<?php

namespace App\Console\Commands;

use App\Models\ContractMilestone;
use App\Models\SystemSetting;
use App\Services\ContractPayouts;
use Illuminate\Console\Command;

/** Pays freelancers when a client does not respond to submitted work within the set number of days. */
class AutoReleaseMilestones extends Command
{
    protected $signature = 'contracts:auto-release';
    protected $description = 'Release submitted milestones the client has not reviewed in time';

    public function handle(ContractPayouts $payouts): int
    {
        $days = SystemSetting::getEscrowAutoReleaseDays();
        $released = 0;
        ContractMilestone::with('contract')
            ->where('status', ContractMilestone::STATUS_SUBMITTED)
            ->where('submitted_at', '<=', now()->subDays($days))
            ->each(function (ContractMilestone $milestone) use ($payouts, &$released) {
                try {
                    $payouts->release($milestone->contract, $milestone, [ContractMilestone::STATUS_SUBMITTED], 'auto-release');
                    $released++;
                } catch (\Throwable $e) {
                    report($e);
                }
            });

        $this->info("Released {$released} milestone(s) after {$days} days without client review.");

        return 0;
    }
}
