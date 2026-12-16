<?php

namespace App\Console\Commands;

use App\Services\EmailCampaigns;
use Illuminate\Console\Command;

class SendEmailCampaign extends Command
{
    protected $signature = 'email:campaign
                            {campaign? : One of: welcome, setup_reminder, opportunity_alert, weekly_digest, activity_digest, inactive, saved_reminder, monetization, profile_finish, relaunch, whats_new (default: all)}
                            {--dry-run : Show who would receive what, without sending}';

    protected $description = 'Send automated engagement emails (deduplicated, capped and logged)';

    public function handle(EmailCampaigns $campaigns): int
    {
        $names = $this->argument('campaign') ? [$this->argument('campaign')] : EmailCampaigns::CAMPAIGNS;
        $dryRun = (bool) $this->option('dry-run');

        if (!config('email-engagement.enabled') && !$dryRun) {
            $this->warn('Automated email is switched off (EMAIL_ENGAGEMENT_ENABLED=false).');
            return self::SUCCESS;
        }

        foreach ($names as $name) {
            if (!in_array($name, EmailCampaigns::CAMPAIGNS, true)) {
                $this->error("Unknown campaign [$name].");
                return self::INVALID;
            }

            $result = $campaigns->run($name, $dryRun);
            $summary = collect($result['stats'][$name] ?? [])->map(fn ($n, $k) => "$k=$n")->implode(', ');
            $this->info(($dryRun ? '[dry run] ' : '') . "$name: " . ($summary ?: 'nobody eligible'));

            if ($dryRun && $this->getOutput()->isVerbose()) {
                foreach ($result['plan'] as $row) {
                    $this->line("  user {$row['user_id']}: {$row['result']} - {$row['subject']} ({$row['items']} items)");
                }
            }
        }

        return self::SUCCESS;
    }
}
