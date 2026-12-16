<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\MarketplaceOutboundClick;
use App\Models\User;
use App\Services\MarketplaceFeedImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MarketplaceFeedImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_feed_import_is_attributed_and_idempotent(): void
    {
        $owner = User::factory()->create();
        $item = [
            'reference' => 'job-42',
            'title' => 'Remote product designer',
            'description' => 'Design customer-facing products. Send your CV to hiring@partner.io.',
            'source_url' => 'https://partner.example/jobs/42',
            'contact_url' => 'https://partner.example/jobs/42/apply',
            'country_code' => 'gb',
            'currency_code' => 'gbp',
            'price_min' => 2000,
            'price_max' => 3000,
        ];

        $importer = app(MarketplaceFeedImporter::class);
        $first = $importer->import('jobs', [$item], $owner->id, 'Example Partner');
        $second = $importer->import('jobs', [array_merge($item, ['title' => 'Senior product designer'])], $owner->id, 'Example Partner');

        $this->assertSame(1, $first['created']);
        $this->assertSame(1, $second['updated']);
        $this->assertDatabaseCount('jobs', 1);
        $this->assertDatabaseHas('jobs', [
            'source_reference' => 'job-42',
            'title' => 'Senior product designer',
            'country_code' => 'GB',
            'currency_code' => 'GBP',
            'listing_origin' => 'external',
        ]);
    }

    public function test_affiliate_links_stay_on_swiftkudi(): void
    {
        // Link-out mode, used only when the owner turns contact-only feeds off.
        \App\Models\SystemSetting::set('feed_contact_only', 'false');
        $owner = User::factory()->create();
        $job = Job::forceCreate([
            'user_id' => $owner->id,
            'title' => 'Affiliate opportunity',
            'description' => 'A disclosed affiliate listing.',
            'job_type' => 'contract',
            'experience_level' => 'entry',
            'budget_min' => 10,
            'budget_max' => 10,
            'status' => 'active',
            'positions_available' => 1,
            'listing_origin' => 'affiliate',
            'source_name' => 'Affiliate Network',
            'source_reference' => 'affiliate-1',
            // Fresh, worldwide listings pass the discovery eligibility check.
            'delivery_mode' => 'global',
            'published_at' => now(),
            'source_checked_at' => now(),
            'source_url' => 'https://network.example/item/1',
            'affiliate_url' => 'https://network.example/go/1',
            'affiliate_disclosure' => true,
        ]);

        // SwiftKudi never sends visitors to another website, affiliate or not.
        $this->get(route('marketplace.outbound', ['type' => 'job', 'listing' => $job->id]))
            ->assertStatus(301)->assertRedirect(route('jobs.show', $job));
        $this->assertSame(0, MarketplaceOutboundClick::query()->count());
    }

    public function test_external_links_stay_on_swiftkudi(): void
    {
        // Link-out mode, used only when the owner turns contact-only feeds off.
        \App\Models\SystemSetting::set('feed_contact_only', 'false');
        $owner = User::factory()->create();
        $job = Job::forceCreate([
            'user_id' => $owner->id,
            'title' => 'External opportunity',
            'description' => 'An externally supplied listing.',
            'job_type' => 'contract',
            'experience_level' => 'entry',
            'budget_min' => 10,
            'budget_max' => 10,
            'status' => 'active',
            'positions_available' => 1,
            'listing_origin' => 'external',
            'source_name' => 'Partner',
            'source_reference' => 'external-1',
            // Fresh, worldwide listings pass the discovery eligibility check.
            'delivery_mode' => 'global',
            'published_at' => now(),
            'source_checked_at' => now(),
            'source_url' => 'https://partner.example/item/1',
            'external_contact_url' => 'https://partner.example/apply/1',
        ]);

        $this->get(route('marketplace.outbound', ['type' => 'job', 'listing' => $job->id]))
            ->assertRedirect(route('jobs.show', $job));
        $this->assertDatabaseCount('marketplace_outbound_clicks', 0);
    }

    public function test_freehire_command_imports_live_api_shape_with_attribution(): void
    {
        $owner = User::factory()->create();
        Http::fake([
            'freehire.me/*' => Http::response(['data' => [[
                'public_slug' => 'product-designer-example',
                'external_id' => 'greenhouse:123',
                'url' => 'https://company.example/jobs/123?utm_source=freehire.me',
                'title' => 'Product Designer',
                'company' => 'Example Company',
                'location' => 'Remote, GB',
                'description' => '<p>Design useful products. Email jobs@company.io to apply.</p>',
                'countries' => ['gb'],
                'regions' => ['europe'],
                'cities' => ['London'],
                'skills' => ['figma'],
                'source' => 'greenhouse',
                'posted_at' => '2026-10-19T00:00:00Z',
                'enrichment' => ['employment_type' => 'full_time'],
            ]]], 200),
        ]);

        $this->artisan('marketplace:sync-freehire', ['--owner' => $owner->id, '--limit' => 1])
            ->assertExitCode(0);

        $this->assertDatabaseHas('jobs', [
            'source_name' => 'Freehire',
            'source_reference' => 'greenhouse:123',
            'external_provider_name' => 'Example Company',
            'country_code' => 'GB',
            'delivery_mode' => 'remote',
            'listing_origin' => 'external',
        ]);
    }

    public function test_jobs_without_a_contact_are_published_as_link_out_and_contacts_leave_the_text(): void
    {
        $owner = User::factory()->create();
        $result = app(MarketplaceFeedImporter::class)->import('jobs', [[
            'reference' => 'no-contact-1', 'title' => 'Apply elsewhere role',
            'description' => 'Apply on our careers page.', 'source_url' => 'https://partner.example/jobs/1',
        ], [
            'reference' => 'contact-1', 'title' => 'Email us role',
            'description' => 'Send your CV to hiring@partner.example today.', 'source_url' => 'https://partner.example/jobs/2',
            'application_text' => 'Or call 0803 123 4567.',
        ]], $owner->id, 'Example Partner');

        $this->assertSame(0, $result['skipped']);
        $this->assertSame('active', \App\Models\Job::where('source_reference', 'no-contact-1')->value('status'));
        $withContact = \App\Models\Job::where('source_reference', 'contact-1')->first();
        $this->assertSame('hiring@partner.example', $withContact->source_metadata['contact_email']);
        $this->assertSame('0803 123 4567', $withContact->source_metadata['contact_phone']);
        $this->assertStringNotContainsString('hiring@partner.example', $withContact->description);
        $this->assertArrayNotHasKey('application_text', $withContact->source_metadata);
    }

    public function test_jobs_without_a_contact_are_not_published_when_link_out_is_off(): void
    {
        \App\Models\SystemSetting::set('jobs_link_out', 'false');
        $owner = User::factory()->create();
        $result = app(MarketplaceFeedImporter::class)->import('jobs', [[
            'reference' => 'no-contact-1', 'title' => 'Apply elsewhere role',
            'description' => 'Apply on our careers page.', 'source_url' => 'https://partner.example/jobs/1',
        ]], $owner->id, 'Example Partner');

        $this->assertSame(1, $result['ignored']);
        $this->assertSame(0, $result['skipped']);
        $this->assertDatabaseCount('jobs', 0);
    }
}
