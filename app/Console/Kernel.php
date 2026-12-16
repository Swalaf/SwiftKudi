<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
     protected function schedule(Schedule $schedule)
     {
         $schedule->command('payments:verify-platform-fees')->everyFiveMinutes()->withoutOverlapping(10);

         // Run revenue aggregation nightly at 02:00
         $schedule->command('revenue:aggregate')->dailyAt('02:00')->withoutOverlapping();

         // Run activation reminder check every hour
         $schedule->command('swiftkudi:send-activation-reminders')->dailyAt('09:15');

         // Auto-approve pending completions older than 48 hours, run every 30 minutes
         $schedule->command('tasks:auto-approve')->everyThirtyMinutes()->withoutOverlapping()->skip(fn () => \App\Services\PlatformFeePayments::only()); // paid tasks are paused

         // Setup reminders are sent by `email:campaign setup_reminder` (day 2 and day 7 only);
         // `onboarding:send-reminders` reminded every member without an account type daily, indefinitely.

// Send feature expiry reminders daily at 10:00
          $schedule->command('features:send-expiry-reminders')->dailyAt('10:00')->withoutOverlapping();

          $schedule->command('marketplace:collect-catalogues')->cron('20 */6 * * *')->withoutOverlapping(90)->appendOutputTo(storage_path('logs/catalogue-collector.log'));
          $schedule->command('discovery:maintain')->hourlyAt(7)->withoutOverlapping(90);
          $schedule->command('discovery:send-personal-matches')->hourlyAt(17)->withoutOverlapping(90);
          $schedule->command('discovery:process-requests')->everyTenMinutes()->withoutOverlapping(90);
          // The collector enforces per-source intervals and a process lock.
          $schedule->call(fn () => app(\App\Services\FundingCatalog::class)->warm())->name('funding:warm')->cron('10,40 * * * *')->withoutOverlapping(30);
          $schedule->command('seo:indexnow-push')->hourlyAt(25)->withoutOverlapping(50)->appendOutputTo(storage_path('logs/indexnow.log'));
          $schedule->command('push:digest')->dailyAt('08:30')->timezone('Africa/Lagos')->withoutOverlapping(30);
          $schedule->command('social:telegram-funding')->cron('15 7,10,13,16,19 * * *')->timezone('Africa/Lagos')->withoutOverlapping(20);
          $schedule->command('investors:collect')->weeklyOn(3, '04:30')->withoutOverlapping(120)->appendOutputTo(storage_path('logs/investor-collector.log'));
          $schedule->command('opportunities:collect')->cron('40 */6 * * *')->withoutOverlapping(90)->appendOutputTo(storage_path('logs/opportunity-collector.log'));

          // Engagement email (Africa/Lagos). Every campaign is deduplicated, capped and logged.
          $tz = config('email-engagement.timezone', 'Africa/Lagos');
          $schedule->command('email:campaign welcome')->everyTenMinutes()->withoutOverlapping(30);
          $schedule->command('email:campaign saved_reminder')->dailyAt('07:30')->timezone($tz)->withoutOverlapping(60);
          $schedule->command('email:campaign weekly_digest')->weeklyOn(1, '07:45')->timezone($tz)->withoutOverlapping(60);
          $schedule->command('email:campaign activity_digest')->dailyAt('07:50')->timezone($tz)->withoutOverlapping(60);
          $schedule->command('email:campaign opportunity_alert')->dailyAt('08:00')->timezone($tz)->withoutOverlapping(60);
          $schedule->command('email:campaign setup_reminder')->dailyAt('10:00')->timezone($tz)->withoutOverlapping(60);
          $schedule->command('email:campaign inactive')->dailyAt('11:00')->timezone($tz)->withoutOverlapping(60);
          // Unfinished profiles: one reminder a month at most (dedupe key is per member per month).
          $schedule->command('email:campaign profile_finish')->dailyAt('13:30')->timezone($tz)->withoutOverlapping(60);
          $schedule->command('email:campaign monetization')->monthlyOn(5, '12:00')->timezone($tz)->withoutOverlapping(60);
          $schedule->command('email:retry')->everyFifteenMinutes()->withoutOverlapping(30);
        $schedule->command('payments:reconcile')->hourlyAt(27)->withoutOverlapping(50);
        $schedule->command('contracts:auto-release')->hourlyAt(32)->withoutOverlapping()->skip(fn () => \App\Services\PlatformFeePayments::only()); // no escrow in profit-only mode
        $schedule->command('boosts:expire')->hourlyAt(37)->withoutOverlapping(30);
          $schedule->command('email:retry --prune')->dailyAt('04:00')->timezone($tz);
        $schedule->command('listings:prune')->dailyAt('03:20')->withoutOverlapping(60);
        // Repairs a config cache built from the wrong settings file; alerts admins about new errors.
        $schedule->command('site:watch')->everyFiveMinutes()->withoutOverlapping(10);
        // Collector output logs only need recent history: keep the last 512 KB of each.
        $schedule->call(function () {
            foreach (glob(storage_path('logs/*.log')) ?: [] as $file) {
                if (!preg_match('/laravel-\d{4}-/', $file) && filesize($file) > 2 * 1024 * 1024) {
                    $tail = file_get_contents($file, false, null, filesize($file) - 512 * 1024);
                    file_put_contents($file, substr($tail, (int) strpos($tail, "\n") + 1));
                }
            }
        })->name('trim-collector-logs')->dailyAt('03:40');

          if (config('marketplace.feeds.freehire.enabled') && config('marketplace.feeds.freehire.owner_id')) {
              $schedule->command('marketplace:sync-freehire')->cron('47 */6 * * *')->withoutOverlapping(); // big feed, few contacts: every 6 hours
          }

          if (config('marketplace.feeds.myjobmag.enabled') && config('marketplace.feeds.myjobmag.owner_id')) {
              // Nigerian jobs: every 3 hours; also re-checks older ones so they stay listed for their week.
              $schedule->command('marketplace:sync-myjobmag')->cron('52 */3 * * *')->withoutOverlapping(60)->appendOutputTo(storage_path('logs/myjobmag.log'));
          }

          if (config('marketplace.feeds.jobicy.enabled') && config('marketplace.feeds.jobicy.owner_id')) {
              $schedule->command('marketplace:sync-jobicy')->cron('50 */6 * * *')->withoutOverlapping();
          }
     }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
