<?php

namespace Tests\Feature;

use App\Models\OpportunityCandidate;
use App\Services\FundingCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class FundingTest extends TestCase
{
    use RefreshDatabase;

    private int $ref = 0;

    private function notice(string $title, string $text, string $source = 'opportunitydesk'): OpportunityCandidate
    {
        $this->ref++;
        return OpportunityCandidate::forceCreate([
            'source_key' => $source, 'reference' => 'ref-'.$this->ref, 'fingerprint' => md5($title.$this->ref), 'kind' => 'funding',
            'title' => $title, 'summary' => $text, 'source_url' => 'https://source.example/'.$this->ref,
            'payload' => ['description' => $text, 'provider_name' => 'Board'], 'status' => 'pending', 'published_at' => now(), 'checked_at' => now(),
        ]);
    }

    public function test_open_funding_is_listed_with_how_to_apply_and_get_picked_and_no_outbound_links()
    {
        $soon = now()->addDays(20)->format('F j, Y');
        $grant = $this->notice('Lagos Startup Growth Grant 2027 (up to $25,000)', "Deadline: {$soon} Applications are open for early-stage founders building in Nigeria.");
        $this->notice('The Lagos Startup Growth Grant 2027 for founders', "Application Deadline: {$soon} Applications are now open."); // same programme, other source
        $this->notice('10 Grants and Funding Opportunities Currently Open – November 7, 2026', "1. Something. Deadline: {$soon}");
        $this->notice('How to Ace Your Scholarship Interview: 12 Tips', 'Getting shortlisted is exciting.');
        $kenya = $this->notice('Kenya Power Attachment Programme 2027 for young Kenyan Students', "Application Deadline: {$soon}");
        $this->notice('Old Fellowship 2025', 'Deadline: January 5, 2025 Closed now.');
        $this->notice('Community Health NGO Grant 2027', "Deadline: {$soon} For registered NGOs and civil society groups.");
        Cache::forget(FundingCatalog::CACHE_KEY);

        $all = app(FundingCatalog::class)->all();
        // Worldwide now: other countries' programmes are listed and labelled, not hidden.
        $this->assertEqualsCanonicalizing(['Lagos Startup Growth Grant 2027 (up to $25,000)', 'Kenya Power Attachment Programme 2027 for young Kenyan Students', 'Community Health NGO Grant 2027'], $all->pluck('title')->all());
        $items = $all->keyBy('title');
        $lagos = $items['Lagos Startup Growth Grant 2027 (up to $25,000)'];
        $this->assertSame('startup', $lagos['audience']);
        $this->assertSame('nigeria', $lagos['region']);
        $this->assertSame('$25,000', $lagos['amount']);
        $this->assertSame('other', $items['Kenya Power Attachment Programme 2027 for young Kenyan Students']['region']);
        $this->assertSame('ngo', $items['Community Health NGO Grant 2027']['audience']);
        $this->assertStringStartsWith('Applications are open', $lagos['summary']);
        $items = collect([$lagos]);

        $this->get(route('funding.index', ['for' => 'ngo']))->assertOk()->assertSee('Community Health NGO Grant')->assertDontSee('Lagos Startup');
        $this->get(route('funding.index', ['where' => 'nigerians']))->assertOk()->assertSee('Lagos Startup')->assertDontSee('Kenya Power')->assertSee('Open to Nigerians');
        $this->get(route('funding.index', ['where' => 'other']))->assertOk()->assertSee('Kenya Power')->assertDontSee('Lagos Startup');

        $page = $this->get(route('funding.show', [$grant->id, $items[0]['slug']]))->assertOk()
            ->assertSee('How to apply')->assertSee('How to get picked')->assertSee('Where to apply')->getContent();
        $this->assertDoesNotMatchRegularExpression('#<a[^>]+href="https?://(?!localhost|wa\.me/|t\.me/share|twitter\.com/intent|www\.facebook\.com/sharer|www\.linkedin\.com/sharing)#' /* share buttons are the only outside links */, preg_replace(['#<(link|script)[^>]*>#', '#<p class="sm-credit".*?</p>#s'], '', $page));

        $this->get(route('funding.show', [$grant->id, 'wrong-slug']))->assertStatus(301);
        $this->get(route('funding.show', [999999, 'x']))->assertNotFound()->assertSee('This funding has closed');
        $this->get('/sitemap-funding.xml')->assertOk()->assertSee(route('funding.show', [$grant->id, $items[0]['slug']]), false);
        $this->get('/sitemap.xml')->assertOk()->assertSee(route('sitemap.funding'), false)->assertSee(route('sitemap.investors'), false);
    }

    public function test_deadlines_are_read_in_the_common_formats()
    {
        $feeds = app(\App\Services\FundingFeeds::class);
        $y = now()->year + 1;
        foreach ([
            "Application deadline: 30 November {$y}" => "{$y}-11-30",
            "Deadline: December 13, {$y}. Apply now" => "{$y}-12-13",
            "Applications close on Friday, 5th of March {$y}" => "{$y}-03-05",
            "Closing date: {$y}-02-01" => "{$y}-02-01",
            "Apply by Jan. 9, {$y}" => "{$y}-01-09",
        ] as $text => $date) {
            $this->assertSame($date, optional($feeds->deadlineIn($text))->toDateString(), $text);
        }
        $this->assertNull($feeds->deadlineIn('Deadlines vary by programme.'));
    }

    public function test_grants_gov_and_eu_calls_are_collected_end_to_end()
    {
        $close = now()->addDays(40);
        \Illuminate\Support\Facades\Http::fake([
            'api.grants.gov/v1/api/search2' => \Illuminate\Support\Facades\Http::response(['data' => ['hitCount' => 2, 'oppHits' => [
                ['id' => '111', 'number' => 'ABC-27-001', 'title' => 'Community Water Research Grant', 'agency' => 'US Agency', 'openDate' => '01/02/2026', 'closeDate' => $close->format('m/d/Y')],
                ['id' => '222', 'number' => 'ABC-27-002', 'title' => 'Forecast Without Date', 'agency' => 'US Agency', 'openDate' => '', 'closeDate' => ''],
            ]]]),
            'api.grants.gov/v1/api/fetchOpportunity' => \Illuminate\Support\Facades\Http::response(['data' => ['synopsis' => [
                'synopsisDesc' => '<p>Funds research on clean community water.</p>', 'awardCeiling' => '500000',
                'applicantTypes' => [['description' => 'Nonprofits having a 501(c)(3) status']],
            ]]]),
            'api.tech.ec.europa.eu/*' => \Illuminate\Support\Facades\Http::response(['totalResults' => 1, 'results' => [
                ['url' => 'https://ec.europa.eu/info/funding-tenders/x', 'metadata' => ['identifier' => ['HORIZON-27-X'], 'title' => ['Green cities topic'],
                    'callTitle' => ['Horizon Green Cities Call'], 'deadlineDate' => [$close->toIso8601String()], 'startDate' => [now()->toIso8601String()], 'descriptionByte' => ['<p>Pilot projects for greener cities.</p>']]],
            ]]),
        ]);
        $owner = \App\Models\User::factory()->create();
        $collector = app(\App\Services\OpportunityCollector::class);
        $this->assertSame(1, $collector->collect('grants-gov', config('opportunity-sources.grants-gov'), $owner->id)['accepted']);
        $this->assertSame(1, $collector->collect('eu-funding', config('opportunity-sources.eu-funding'), $owner->id)['accepted']);
        Cache::forget(FundingCatalog::CACHE_KEY);

        $items = app(FundingCatalog::class)->all()->keyBy('title');
        $us = $items['Community Water Research Grant'];
        $this->assertSame('us', $us['region']);
        $this->assertSame('US$500,000', $us['amount']);
        $this->assertSame('Grants.gov ABC-27-001', $us['reference']);
        $this->assertSame('ngo', $us['audience']);
        $this->assertSame('eu', $items['Horizon Green Cities Call']['region']);
        $this->get(route('funding.show', [$us['id'], $us['slug']]))->assertOk()->assertSee('Grants.gov ABC-27-001')->assertSee('Funds research on clean community water');

        // A second pass reuses the synopsis instead of fetching it again.
        $collector->collect('grants-gov', config('opportunity-sources.grants-gov'), $owner->id);
        \Illuminate\Support\Facades\Http::assertSentCount(4);
    }
}
