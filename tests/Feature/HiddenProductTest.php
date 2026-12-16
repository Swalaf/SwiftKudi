<?php

namespace Tests\Feature;

use App\Models\DigitalProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HiddenProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_hidden_product_page_is_gone_for_visitors()
    {
        $owner = User::factory()->create();
        $id = DB::table('digital_products')->insertGetId([
            'user_id' => $owner->id, 'title' => 'Removed plugin', 'description' => 'x',
            'price' => 0, 'is_active' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);

        // Today the whole section redirects away; the page itself must also refuse if it is ever restored.
        $this->get('/products/'.$id)->assertStatus(301);
        config(['niche.retired.products' => null]);
        $this->get('/products/'.$id)->assertStatus(410);
        $this->assertFalse((bool) DigitalProduct::find($id)->is_active);
    }

    public function test_takedown_blocklist_stops_reimport()
    {
        $feed = app(\App\Services\CatalogueFeed::class);
        $source = config('catalogue-sources.wordpress');
        $this->assertTrue($feed->blocked($source, 'google-analytics-for-wordpress', 'Some Author'));
        $this->assertTrue($feed->blocked($source, 'new-plugin', 'Awesome Motive, Inc.'));
        $this->assertFalse($feed->blocked($source, 'akismet', 'Automattic'));
    }

    public function test_product_importers_are_switched_off()
    {
        $this->assertFalse(config('catalogue-sources.wordpress.enabled'));
        $this->assertFalse(config('catalogue-sources.adafruit.enabled'));
        $owner = User::factory()->create();
        $this->artisan('marketplace:collect-catalogues', ['--owner' => $owner->id, '--source' => ['wordpress'], '--dry-run' => true])
            ->expectsOutput('wordpress: switched off')->assertExitCode(0);
    }

    public function test_copyright_page_is_linked_and_imported_jobs_show_a_summary()
    {
        $this->get('/copyright')->assertOk()->assertSee('support@swiftkudi.com')->assertSee('Counter-notice');
        $this->get('/terms-of-service')->assertSee(route('legal.copyright'), false);

        $job = new \App\Models\Job(['description' => str_repeat('Long copied paragraph. ', 100)]);
        $job->listing_origin = 'external';
        $this->assertTrue($job->is_external);
        $this->assertLessThanOrEqual(\App\Models\Job::EXTERNAL_SUMMARY_LENGTH + 3, mb_strlen($job->publicDescription()));
        $this->assertCount(5, $job->publicList(range(1, 9)));

        $own = new \App\Models\Job(['description' => str_repeat('Our own text. ', 100)]);
        $own->listing_origin = 'native';
        $this->assertGreaterThan(1000, mb_strlen($own->publicDescription()));
    }

    public function test_summary_keeps_words_apart_across_tags()
    {
        $job = new \App\Models\Job(['description' => '<p>HIRING</p><p>Job Type: Full-time<br>Qualification: BA/BSc/HND</p><ul><li>Experience: 4 years</li><li>Field</li></ul>']);
        $job->listing_origin = 'external';
        $this->assertSame('HIRING Job Type: Full-time Qualification: BA/BSc/HND Experience: 4 years Field', $job->publicDescription());
    }
}
