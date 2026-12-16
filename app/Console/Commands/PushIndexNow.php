<?php

namespace App\Console\Commands;

use App\Http\Controllers\SitemapController;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Tells IndexNow search engines (Bing, Yandex, Naver, Seznam, Yep) about pages that are new
 * since the last run, so new jobs, funding and investors are indexed within hours.
 * Google does not take IndexNow; it finds the same pages through sitemap.xml.
 * The key is the one already published at /indexnow-key.txt.
 */
class PushIndexNow extends Command
{
    protected $signature = 'seo:indexnow-push {--dry-run : List what would be sent}';

    protected $description = 'Submit new sitemap URLs to IndexNow';

    private const LEDGER = 'indexnow-sent.json';

    public function handle(SitemapController $sitemaps): int
    {
        $keyFile = public_path('indexnow-key.txt');
        $key = is_file($keyFile) ? trim((string) file_get_contents($keyFile)) : '';
        if (!preg_match('/^[A-Za-z0-9-]{8,128}$/', $key)) {
            $this->error('public/indexnow-key.txt is missing or invalid.');
            return 1;
        }

        $urls = [];
        foreach (['pages', 'jobs', 'services', 'freelancers', 'funding', 'investors'] as $map) {
            preg_match_all('#<loc>([^<]+)</loc>#', $sitemaps->{$map}()->getContent(), $m);
            array_push($urls, ...array_map(fn ($u) => html_entity_decode($u, ENT_QUOTES | ENT_XML1), $m[1]));
        }

        $sent = Storage::exists(self::LEDGER) ? (array) json_decode(Storage::get(self::LEDGER), true) : [];
        $new = array_values(array_filter(array_unique($urls), fn ($u) => !isset($sent[md5($u)])));
        $this->info(count($new).' new of '.count($urls).' URLs.');
        if (!$new || $this->option('dry-run')) {
            return 0;
        }

        $host = parse_url(config('app.url'), PHP_URL_HOST);
        foreach (array_chunk($new, 10000) as $chunk) {
            $response = Http::timeout(60)->post('https://api.indexnow.org/indexnow', [
                'host' => $host,
                'key' => $key,
                'keyLocation' => rtrim(config('app.url'), '/').'/indexnow-key.txt',
                'urlList' => $chunk,
            ]);
            if (!in_array($response->status(), [200, 202], true)) {
                $this->error('IndexNow returned HTTP '.$response->status().': '.mb_substr($response->body(), 0, 200));
                return 1;
            }
            foreach ($chunk as $u) {
                $sent[md5($u)] = now()->toDateString();
            }
        }
        // Forget entries older than 90 days so pages that change get sent again eventually.
        $cutoff = now()->subDays(90)->toDateString();
        Storage::put(self::LEDGER, json_encode(array_filter($sent, fn ($d) => $d >= $cutoff)));
        $this->info('Submitted '.count($new).' URLs.');
        return 0;
    }
}
