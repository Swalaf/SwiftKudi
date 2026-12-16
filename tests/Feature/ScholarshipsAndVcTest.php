<?php

namespace Tests\Feature;

use App\Models\Investor;
use App\Services\InvestorCollector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScholarshipsAndVcTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_page_stands_alone_and_is_linked_from_home()
    {
        $this->get('/scholarships')->assertOk()->assertSee('Scholarships open now')->assertSee('Chevening')->assertDontSee('Tony Elumelu');
        $this->get('/funding')->assertOk()->assertSee('Tony Elumelu');
        $this->get('/funding?for=ngo')->assertOk()->assertDontSee('Tony Elumelu');
        $home = $this->get('/')->assertOk()->getContent();
        foreach (['/scholarships', '/investors', '/vc-firms'] as $path) {
            $this->assertStringContainsString($path, $home);
        }
    }

    public function test_vc_page_lists_only_vc_firms_including_the_african_list()
    {
        $this->assertGreaterThan(0, app(InvestorCollector::class)->curated());
        app(InvestorCollector::class)->curated(); // running again adds no duplicates
        $this->assertSame(count(config('investors-africa')), Investor::count());

        $this->get('/vc-firms')->assertOk()->assertSee('Ventures Platform')->assertDontSee('Sahel Capital');
        $this->get('/vc-firms?type=pe')->assertOk()->assertDontSee('Sahel Capital');
        $this->get('/investors?type=pe')->assertOk()->assertSee('Sahel Capital');
    }
}
