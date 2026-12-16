<?php

namespace Tests\Feature;

use App\Models\Investor;
use App\Services\InvestorCollector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InvestorsTest extends TestCase
{
    use RefreshDatabase;

    private function binding(string $id, string $name, array $extra = []): array
    {
        $row = ['f' => ['value' => 'http://www.wikidata.org/entity/'.$id], 'name' => ['value' => $name]];
        foreach ($extra as $k => $v) {
            $row[$k] = ['value' => $v];
        }
        return $row;
    }

    public function test_the_collector_saves_investors_from_wikidata_once_each(): void
    {
        Http::fake(['query.wikidata.org/*' => Http::sequence()
            ->push(['results' => ['bindings' => [
                $this->binding('Q1', 'Lagos Ventures', ['about' => 'Nigerian venture capital firm', 'country' => 'Nigeria', 'code' => 'NG', 'city' => 'Lagos', 'website' => 'https://lagosventures.example', 'founded' => '2015']),
                $this->binding('Q2', 'Q2'), // no English name: skipped
            ]]])
            ->push(['results' => ['bindings' => [$this->binding('Q1', 'Lagos Ventures')]]]) // same firm again under another pattern
            ->whenEmpty(Http::response(['results' => ['bindings' => []]]))]);

        config(["investors-africa" => []]); // only Wikidata rows in this test
        $result = app(InvestorCollector::class)->collect();

        $this->assertSame(1, $result['total']);
        $investor = Investor::firstOrFail();
        $this->assertSame(['vc', 'NG', 'Lagos', 2015, 'lagosventures.example'], [$investor->type, $investor->country_code, $investor->city, $investor->founded, $investor->website_host]);
    }

    public function test_directory_pages_filters_api_and_sitemap(): void
    {
        $ng = Investor::create(['source_id' => 'Q1', 'name' => 'Lagos Ventures', 'slug' => 'lagos-ventures', 'type' => 'vc', 'country' => 'Nigeria', 'country_code' => 'NG',
            'city' => 'Lagos', 'website' => 'https://lagosventures.example', 'description' => 'Nigerian venture capital firm', 'last_seen_at' => now()]);
        Investor::create(['source_id' => 'Q2', 'name' => 'Berlin Accelerator', 'slug' => 'berlin-accelerator', 'type' => 'accelerator', 'country' => 'Germany', 'country_code' => 'DE', 'last_seen_at' => now()]);
        Investor::create(['source_id' => 'Q3', 'name' => 'Gone Capital', 'slug' => 'gone-capital', 'type' => 'vc', 'last_seen_at' => now()->subDays(90)]);

        $this->get(route('investors.index'))->assertOk()->assertSee('Lagos Ventures')->assertSee('Berlin Accelerator')->assertDontSee('Gone Capital');
        $this->get(route('investors.index', ['type' => 'accelerator']))->assertOk()->assertSee('Berlin Accelerator')->assertDontSee('Lagos Ventures');
        $this->get(route('investors.index', ['country' => 'NG']))->assertOk()->assertSee('Lagos Ventures')->assertDontSee('Berlin Accelerator');
        $this->get(route('investors.index', ['q' => 'berlin']))->assertOk()->assertSee('Berlin Accelerator')->assertDontSee('Lagos Ventures');

        $this->get(route('investors.show', [$ng->id, $ng->slug]))->assertOk()
            ->assertSee('How to approach Lagos Ventures')->assertSee('https://lagosventures.example', false)->assertSee('rel="nofollow noopener"', false);
        $this->get(route('investors.show', [$ng->id, 'wrong']))->assertStatus(301);

        $this->getJson('/api/v1/investors?country=NG')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Lagos Ventures');
        $this->get('/sitemap-investors.xml')->assertOk()->assertSee(route('investors.show', [$ng->id, $ng->slug]), false);
    }
}
