<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\User;
use App\Services\ListingContactExtractor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactOnlyFeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_extractor_finds_published_contacts_and_skips_noise()
    {
        $found = (new ListingContactExtractor())->extract('Send your CV to hiring@acme.ng or WhatsApp +234 803 123 4567. Do not write to noreply@acme.ng');

        $this->assertSame('hiring@acme.ng', $found['contact_email']);
        $this->assertSame('+234 803 123 4567', $found['contact_whatsapp']);
        $this->assertSame([], (new ListingContactExtractor())->extract('Apply on our careers page. Questions: noreply@acme.ng'));
        $tagged = (new ListingContactExtractor())->enrich(['osm_tags' => ['phone' => '+234 1 234 5678;+234 80 0000 0000', 'email' => 'info@clinic.ng']], 'Listed on OpenStreetMap.');
        $this->assertSame('+234 1 234 5678', $tagged['contact_phone']);
        $this->assertSame('info@clinic.ng', $tagged['contact_email']);
    }

    protected function crawledJob(string $description, string $title): Job
    {
        return Job::forceCreate([
            'user_id' => User::factory()->create()->id, 'title' => $title, 'description' => $description,
            'status' => 'active', 'listing_origin' => 'external', 'source_name' => 'Board', 'source_reference' => $title,
            'source_url' => 'https://board.example/'.md5($title), 'delivery_mode' => 'global', 'published_at' => now(),
            'source_checked_at' => now(),
        ]);
    }

    public function test_crawled_jobs_show_with_a_contact_or_as_a_sign_in_link_out()
    {
        $withContact = $this->crawledJob('Remote copywriter needed. Email jobs@studio.io with samples.', 'Copywriter with contact');
        $withoutContact = $this->crawledJob('Remote designer needed. Apply on our website.', 'Designer without contact');

        $this->artisan('feeds:extract-contacts')->assertExitCode(0);

        // jobs_link_out (default on): work listings without a contact are shown and open their source after sign-in.
        $this->get(route('opportunities.index', ['scope' => 'all']))->assertOk()
            ->assertSee('Copywriter with contact')
            ->assertSee('Designer without contact');
        $this->get(route('opportunities.go', ['job', $withoutContact->id]))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())
            ->get(route('opportunities.go', ['job', $withoutContact->id]))->assertRedirect($withoutContact->source_url);
        auth()->logout();

        // With link-out switched off, jobs are contact-only again.
        \App\Models\SystemSetting::set('jobs_link_out', 'false');
        \Illuminate\Support\Facades\Cache::flush();
        $this->get(route('opportunities.index', ['scope' => 'all']))->assertOk()
            ->assertSee('Copywriter with contact')
            ->assertDontSee('Designer without contact');

        // Nothing sends members to another website: old links land back on our listing page.
        $this->get(route('marketplace.outbound', ['type' => 'job', 'listing' => $withoutContact->id]))
            ->assertRedirect(route('jobs.show', $withoutContact));
        $this->assertSame('jobs@studio.io', $withContact->fresh()->source_metadata['contact_email']);
    }

    public function test_signing_in_from_a_listing_returns_to_that_listing_not_another_site()
    {
        \App\Models\SystemSetting::set('feed_contact_only', 'false');
        $job = $this->crawledJob('Remote editor needed.', 'Editor role');

        // Even with contact-only switched off, old outbound links never leave SwiftKudi.
        $this->get(route('marketplace.outbound', ['type' => 'job', 'listing' => $job->id]))
            ->assertStatus(301)->assertRedirect(route('jobs.show', $job));
    }

    public function test_a_posters_contact_is_hidden_from_job_text()
    {
        $text = ListingContactExtractor::redact('Send your CV to hr@acme.ng or call 0803 123 4567. Salary N150,000, posted 2026-11-19.');
        $this->assertStringNotContainsString('hr@acme.ng', $text);
        $this->assertStringNotContainsString('0803 123 4567', $text);
        $this->assertStringContainsString('N150,000', $text);
        $this->assertStringContainsString('2026-11-19', $text);

        $job = $this->crawledJob('Remote copywriter needed. Email jobs@studio.io with samples.', 'Copywriter hidden contact');
        $this->artisan('feeds:extract-contacts')->assertExitCode(0);
        $this->get(route('jobs.show', $job))->assertOk()->assertDontSee('jobs@studio.io');
        $this->getJson(route('api.v1.jobs.show', $job->id))->assertOk()
            ->assertJsonPath('data.external_url', null)->assertJsonPath('data.source_requires_login', true);
    }

    public function test_crawled_job_cards_open_on_swiftkudi()
    {
        $job = $this->crawledJob('Remote copywriter needed. Email jobs@studio.io with samples.', 'Copywriter card');
        $this->artisan('feeds:extract-contacts')->assertExitCode(0);

        $this->get(route('opportunities.index', ['scope' => 'all']))->assertOk()
            ->assertSee('Copywriter card')
            ->assertDontSee('Read the original');
    }
}
