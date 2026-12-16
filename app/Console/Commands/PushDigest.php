<?php

namespace App\Console\Commands;

use App\Models\Job;
use App\Models\PushSubscription;
use App\Models\PushVisitor;
use App\Models\SystemSetting;
use App\Services\FundingCatalog;
use App\Services\WebPushSender;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * One alert a day, only when something new was posted: "3 new grants and scholarships, 24 new jobs".
 * Goes to every browser that opted in, signed in or not. Skips quiet days.
 */
class PushDigest extends Command
{
    protected $signature = 'push:digest {--dry-run : Show the alert and who would get it}';

    protected $description = 'Send the daily new jobs and funding alert to subscribed browsers';

    public function handle(FundingCatalog $funding, WebPushSender $sender): int
    {
        if (!SystemSetting::getBool('push_digest_enabled', true)) {
            return 0;
        }

        $since = now()->subDay();
        $newFunding = $funding->all()->filter(fn ($i) => !empty($i['published_at']) && $i['published_at'] >= $since->toDateString())->count();
        $newJobs = Job::discoverable()->where('status', 'active')->where('created_at', '>=', $since)->count();

        $parts = [];
        if ($newFunding) {
            $parts[] = $newFunding.' new '.($newFunding === 1 ? 'grant or scholarship' : 'grants and scholarships');
        }
        if ($newJobs) {
            $parts[] = $newJobs.' new '.($newJobs === 1 ? 'job' : 'jobs').' with direct contacts';
        }
        if (!$parts) {
            $this->info('Nothing new, no alert sent.');
            return 0;
        }

        $payload = ['title' => 'New on SwiftKudi today', 'body' => implode(' and ', $parts).'.', 'url' => $newFunding >= $newJobs && $newFunding ? '/funding' : '/jobs', 'tag' => 'sk-digest'];
        $members = PushSubscription::query()->get();
        $seen = $members->pluck('endpoint_hash')->all();
        $visitors = PushVisitor::query()->get()->reject(fn ($v) => in_array($v->endpoint_hash, $seen, true));
        $this->info($payload['body'].' To '.$members->count().' member and '.$visitors->count().' visitor browsers.');

        if ($this->option('dry-run')) {
            return 0;
        }
        // Once a day, even if the command runs twice.
        if (!Cache::add('push:digest:'.now('Africa/Lagos')->toDateString(), 1, now()->addHours(23))) {
            $this->info('Already sent today.');
            return 0;
        }

        $stale = array_merge($sender->send($members, $payload), $sender->send($visitors, $payload));
        if ($stale) {
            PushSubscription::whereIn('endpoint_hash', $stale)->delete();
            PushVisitor::whereIn('endpoint_hash', $stale)->delete();
        }
        $this->info(count($stale).' expired browsers removed.');

        return 0;
    }
}
