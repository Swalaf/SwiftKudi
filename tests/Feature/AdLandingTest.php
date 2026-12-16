<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\User;
use App\Services\OpenStreetMapFeed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Ad visitors see value first and a short signup; crawlers stop looping; failing collectors recover. */
class AdLandingTest extends TestCase
{
    use RefreshDatabase;

    private const TIKTOK_UA = 'Mozilla/5.0 (Linux; Android 15; TECNO KM4k) AppleWebKit/537.36 Chrome/130 Mobile Safari/537.36 trill_370504 BytedanceWebview/d8a21c6';

    public function test_ad_clicks_on_register_go_to_the_landing_page_with_their_tags(): void
    {
        $this->get('/register?ttclid=abc123')->assertRedirect(route('start', ['ttclid' => 'abc123']));
        $this->get('/register')->assertOk(); // normal visitors keep the full form
    }

    public function test_landing_page_shows_real_work_and_a_short_signup(): void
    {
        Job::forceCreate(['user_id' => User::factory()->create()->id, 'title' => 'Sales rep in Ikeja', 'description' => str_repeat('Sell our products. ', 4),
            'status' => 'active', 'listing_origin' => 'native', 'delivery_mode' => 'global', 'published_at' => now()]);

        $this->get(route('start', ['ttclid' => 'abc']))->assertOk()
            ->assertSee('Find paid jobs and gigs in Nigeria')
            ->assertSee('Sales rep in Ikeja')
            ->assertSee('Create free account')
            ->assertDontSee('password_confirmation', false);

        $this->actingAs(User::factory()->create())->get(route('start'))->assertRedirect(route('dashboard'));
    }

    public function test_short_signup_works_and_records_the_ad_source(): void
    {
        $this->get(route('start', ['ttclid' => 'abc']));
        $this->post(route('register'), ['name' => 'Ada Okafor', 'email' => 'ada@example.test', 'password' => 'Str0ng!pass-2026', 'terms' => '1'])
            ->assertSessionHasNoErrors()->assertRedirect(route('opportunities.index'));

        $this->assertSame('tiktok_ads', User::where('email', 'ada@example.test')->value('signup_source'));
    }

    public function test_full_form_still_checks_the_two_passwords_match(): void
    {
        $this->post(route('register'), ['name' => 'Bola', 'email' => 'bola@example.test', 'password' => 'Str0ng!pass-2026',
            'password_confirmation' => 'different-pass-1', 'terms' => '1'])->assertSessionHasErrors('password');
    }

    public function test_google_sign_in_is_hidden_inside_tiktok_and_instagram(): void
    {
        config(['services.google.enabled' => true, 'services.google.client_id' => 'test-client']);

        $this->get(route('start'))->assertSee('Continue with Google');
        $this->withHeaders(['User-Agent' => self::TIKTOK_UA])->get(route('start'))->assertDontSee('Continue with Google');
        $this->withHeaders(['User-Agent' => self::TIKTOK_UA])->get('/register')->assertDontSee('accounts.google.com/gsi/client', false);
    }

    public function test_crawlers_without_a_session_stop_looping_on_shuffle_links(): void
    {
        $this->get('/opportunities?type=job&shuffle=Ab12Cd')->assertStatus(301)->assertRedirect('http://localhost/opportunities?type=job');
        $this->get(route('robots'))->assertSee('Disallow: /*?*shuffle=')->assertDontSee('Disallow: /opportunities');
    }

    public function test_llms_txt_makes_no_made_up_claims(): void
    {
        $text = file_get_contents(public_path('llms.txt'));
        $this->assertStringContainsString('does not hold customer money', $text);
        $this->assertStringNotContainsString('escrow', strtolower($text));
        $this->assertDoesNotMatchRegularExpression('/\d{1,3},\d{3}\+/', $text, 'no invented stats like 50,000+');
    }

    public function test_openstreetmap_falls_back_to_the_next_server(): void
    {
        Http::fake([
            'overpass-api.de/*' => Http::response('busy', 504),
            'maps.mail.ru/*' => Http::response(['elements' => [['type' => 'node', 'id' => 1, 'lat' => 7.4, 'lon' => 3.9, 'tags' => ['name' => 'Ade Tailoring', 'craft' => 'tailor']]]]),
        ]);
        $rows = app(OpenStreetMapFeed::class)->fetch('7.32,3.82,7.48,4.02');
        $this->assertNotEmpty($rows);
    }

    public function test_openstreetmap_says_clearly_when_every_server_is_busy(): void
    {
        Http::fake(['*' => Http::response('busy', 504)]);
        $this->expectExceptionMessage('All OpenStreetMap servers are busy');
        app(OpenStreetMapFeed::class)->fetch('7.32,3.82,7.48,4.02');
    }

    public function test_ga4_hears_about_each_signup_and_the_verify_page_mentions_spam(): void
    {
        config(['services.google.analytics_measurement_id' => 'G-TEST12345']);
        $this->get(route('start', ['ttclid' => 'abc']));
        $this->post(route('register'), ['name' => 'Chidi', 'email' => 'chidi@example.test', 'password' => 'Str0ng!pass-2026', 'terms' => '1']);

        $this->get(route('opportunities.index'))->assertSee("gtag('event', 'sign_up'", false)->assertSee('tiktok_ads');
        $this->get(route('opportunities.index'))->assertDontSee("gtag('event', 'sign_up'", false); // counted once

        $this->get(route('verification.notice'))->assertSee('Spam')->assertSee('Not spam')->assertSee('chidi@example.test');
    }

    public function test_guides_are_published_with_structured_data_and_in_the_sitemap(): void
    {
        $this->get(route('guides.index'))->assertOk()->assertSee('How to spot and avoid job scams in Nigeria');
        foreach (array_keys(config('guides')) as $slug) {
            $this->get(route('guides.show', $slug))->assertOk()
                ->assertSee('"@type":"FAQPage"', false)->assertSee('"@type":"Article"', false);
        }
        $this->get('/guides/not-a-guide')->assertNotFound();
        $this->get(route('sitemap.pages'))->assertSee(route('guides.show', 'avoid-job-scams-in-nigeria'));
        $this->get('/')->assertSee(route('guides.index'));
    }
}
