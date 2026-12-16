<?php

namespace App\Console\Commands;

use App\Models\EmailDeliveryLog;
use App\Services\EmailDelivery;
use Illuminate\Console\Command;

class RetryEmailDeliveries extends Command
{
    protected $signature = 'email:retry
                            {--prune : Remove stored message bodies older than 30 days}';

    protected $description = 'Retry email deliveries that failed temporarily';

    public function handle(EmailDelivery $delivery): int
    {
        if ($this->option('prune')) {
            $pruned = EmailDeliveryLog::whereNotNull('payload')
                ->whereIn('status', [EmailDeliveryLog::STATUS_SENT, EmailDeliveryLog::STATUS_LOGGED, EmailDeliveryLog::STATUS_FAILED])
                ->where('updated_at', '<', now()->subDays(30))
                ->update(['payload' => null]);
            $this->info("Cleared stored bodies of {$pruned} old emails.");
            return self::SUCCESS;
        }

        $this->info('Retried ' . $delivery->retryDue() . ' deliveries.');

        return self::SUCCESS;
    }
}
