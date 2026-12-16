<?php

namespace Tests\Feature;

use App\Models\Investor;
use App\Models\OpportunityCandidate;
use App\Services\FundingCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Getting SwiftKudi's pages in front of people: IndexNow, structured data and the Telegram channel. */
class ReachTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $deadline = now()->addDays(30)->format('F j, Y');
        OpportunityCandidate::forceCreate([
            'source_key' => 'ofa', 'reference' => 'r1', 'fingerprint' => 'f1', 'kind' => 'funding',
            'title' => 'Nigeria Women Founders Grant 2027 </script><b>x</b>', 'summary' => "Deadline: {$deadline} For women-led startups in Nigeria.",
            'source_url' => 'https://ofa.example/1', 'payload' => ['description' => "Deadline: {$deadline} For women-led startups in Nigeria.", 'provider_name' => 'OFA'],
            'status' => 'pending', 'published_at' => now(), 'checked_at' => now(),
        ]);
        Investor::create(['source_id' => 'Q1', 'name' => 'Lagos Ventures', 'slug' => 'lagos-ventures', 'type' => 'vc', 'last_seen_at' => now()]);
        Cache::forget(FundingCatalog::CACHE_KEY);
    }

    public function test_indexnow_sends_new_urls_once(): void
    {
        Http::fake(['api.indexnow.org/*' => Http::response('', 202)]);

        $this->artisan('seo:indexnow-push')->assertExitCode(0);
        Http::assertSent(fn ($r) => $r['host'] === parse_url(config('app.url'), PHP_URL_HOST)
            && str_ends_with($r['keyLocation'], '/indexnow-key.txt')
            && collect($r['urlList'])->contains(fn ($u) => str_contains($u, '/investors/'))
            && collect($r['urlList'])->contains(fn ($u) => str_contains($u, '/funding/')));

        $this->artisan('seo:indexnow-push')->assertExitCode(0);
        Http::assertSentCount(1);
    }

    public function test_funding_pages_carry_grant_and_breadcrumb_data_safely(): void
    {
        $item = app(FundingCatalog::class)->all()->first();
        $html = $this->get(route('funding.show', [$item['id'], $item['slug']]))->assertOk()->getContent();
        $this->assertStringContainsString('"@type":"MonetaryGrant"', $html);
        $this->assertStringContainsString('"@type":"BreadcrumbList"', $html);
        // A scraped title cannot close the script tag.
        $this->assertStringNotContainsString('2027 </script><b>', $html);
    }

    public function test_telegram_posts_each_item_once_and_only_when_set_up(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);

        $this->artisan('social:telegram-funding')->assertExitCode(0);
        Http::assertNothingSent();

        config(['services.telegram.bot_token' => 'test-token', 'services.telegram.channel' => '@swiftkudi_test']);
        $this->artisan('social:telegram-funding')->assertExitCode(0);
        Http::assertSent(fn ($r) => $r['chat_id'] === '@swiftkudi_test' && str_contains($r['text'], '/funding/')
            && str_contains($r['text'], '&lt;/script&gt;'));
        $this->artisan('social:telegram-funding')->assertExitCode(0);
        Http::assertSentCount(1);
    }
}
