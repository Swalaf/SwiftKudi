<?php

namespace App\Console\Commands;

use App\Services\NotificationDispatchService;
use Dotenv\Dotenv;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Keeps the owner informed without them having to look:
 * 1. If the cached config was built from the wrong settings file (an .env.<APP_ENV> file is loaded
 *    instead of .env when APP_ENV is already set in the process), rebuild it from .env.
 * 2. If new errors were logged, or queued jobs sit unprocessed (there is no queue worker; the queue
 *    should be sync), alert the admins (in-app and email), at most once an hour.
 */
class WatchSiteHealth extends Command
{
    protected $signature = 'site:watch';
    protected $description = 'Repair a stale config cache and alert admins about new errors';

    /** .env key => config key that must match it when the config is cached. */
    private const CONFIG_CHECKS = [
        'APP_KEY' => 'app.key',
        'DB_DATABASE' => 'database.connections.mysql.database',
        'QUEUE_CONNECTION' => 'queue.default',
        'GOOGLE_CLIENT_ID' => 'services.google.client_id',
        'VAPID_PUBLIC_KEY' => 'services.vapid.public_key',
    ];

    public function handle(): int
    {
        $this->repairConfigCache();
        $this->alertNewErrors();
        $this->alertStuckQueue();

        return self::SUCCESS;
    }

    private function repairConfigCache(): void
    {
        $envFile = base_path('.env');
        if (!app()->configurationIsCached() || !is_readable($envFile)) {
            return;
        }
        $env = Dotenv::parse((string) file_get_contents($envFile));
        $wrong = collect(self::CONFIG_CHECKS)
            ->filter(fn ($configKey, $envKey) => ($env[$envKey] ?? '') !== '' && (string) config($configKey) !== $env[$envKey])
            ->keys();
        if ($wrong->isEmpty()) {
            return;
        }
        Artisan::call('config:cache');
        Log::warning('site:watch rebuilt the config cache; it did not match .env for ' . $wrong->implode(', '));
        $this->line('Config cache rebuilt (' . $wrong->implode(', ') . ').');
    }

    private function alertNewErrors(): void
    {
        $since = Cache::get('site-watch.checked-at', now()->subMinutes(10)->format('Y-m-d H:i:s'));
        $now = now()->format('Y-m-d H:i:s');
        $errors = [];
        foreach (array_unique([now()->subDay()->format('Y-m-d'), now()->format('Y-m-d')]) as $day) {
            $path = storage_path("logs/laravel-{$day}.log");
            if (!is_readable($path) || $day < substr($since, 0, 10)) {
                continue;
            }
            $handle = fopen($path, 'r');
            fseek($handle, max(0, filesize($path) - 2_000_000));
            while (($line = fgets($handle)) !== false) {
                if (preg_match('/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\] \w+\.(ERROR|CRITICAL|ALERT|EMERGENCY): (.*)$/', $line, $m) && $m[1] > $since) {
                    $errors[] = mb_strimwidth(preg_replace('/\s*\{"(userId|exception)".*$/', '', $m[3]), 0, 160, '…');
                }
            }
            fclose($handle);
        }
        Cache::forever('site-watch.checked-at', $now);

        // Unsent errors pile up until the hourly limit allows the next alert.
        $pending = array_merge(Cache::get('site-watch.pending', []), $errors);
        if ($pending === []) {
            return;
        }
        if (!Cache::add('site-watch.alerted', true, 3600)) {
            Cache::forever('site-watch.pending', array_slice($pending, -200));

            return;
        }
        Cache::forget('site-watch.pending');

        $top = collect($pending)->countBy()->sortDesc()->take(3)
            ->map(fn ($count, $message) => ($count > 1 ? "{$count}× " : '') . $message)->values();
        $total = count($pending);
        app(NotificationDispatchService::class)->notifyAdmins(
            "SwiftKudi: {$total} new error" . ($total === 1 ? '' : 's'),
            $top->implode("\n") . "\n\nSee all: " . url('/admin/errors'),
            ['url' => url('/admin/errors')],
            null,
            false
        );
        $this->line("Alerted admins about {$total} errors.");
    }

    private function alertStuckQueue(): void
    {
        $table = config('queue.connections.database.table', 'queue_jobs');
        if (!\Illuminate\Support\Facades\Schema::hasTable($table)) {
            return;
        }
        $stuck = \Illuminate\Support\Facades\DB::table($table)->where('created_at', '<', now()->subMinutes(30)->timestamp)->count();
        if ($stuck === 0 || !Cache::add('site-watch.queue-alerted', true, 86400)) {
            return;
        }
        app(NotificationDispatchService::class)->notifyAdmins(
            "SwiftKudi: {$stuck} queued jobs are not being sent",
            "Messages are waiting in the {$table} table and nothing is processing them. Check QUEUE_CONNECTION in .env (it should be sync).",
            [],
            null,
            false
        );
        $this->line("Alerted admins about {$stuck} stuck queued jobs.");
    }
}
