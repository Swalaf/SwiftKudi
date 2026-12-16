<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NicheFocusTest extends TestCase
{
    use RefreshDatabase;

    public function test_retired_sections_redirect_permanently_to_work_pages()
    {
        $this->get('/products')->assertStatus(301)->assertRedirect(route('opportunities.index'));
        $this->get('/products/some-item')->assertStatus(301)->assertRedirect(route('opportunities.index'));
        $this->get('/growth')->assertStatus(301);
        $this->get('/tasks')->assertStatus(301)->assertRedirect(route('gigs.index'));
        $this->get('/search?q=driver')->assertStatus(301)->assertRedirect(route('opportunities.index', ['q' => 'driver']));
        $this->get('/physical-products')->assertStatus(301);
        $this->get('/admin/tasks')->assertStatus(302); // admin pages are untouched (login redirect)
    }

    public function test_contact_flag_is_kept_in_step_with_metadata()
    {
        $job = Job::forceCreate([
            'user_id' => User::factory()->create()->id, 'title' => 'Driver', 'description' => 'Call us.',
            'status' => 'active', 'listing_origin' => 'external', 'source_name' => 'Board', 'source_reference' => 'd1',
            'source_url' => 'https://board.example/d1', 'source_metadata' => ['contact_policy' => 'public_business_contact', 'contact_phone' => '08031234567'],
        ]);
        $this->assertTrue($job->fresh()->has_contact);

        $job->update(['source_metadata' => ['contact_policy' => 'provider_application']]);
        $this->assertFalse($job->fresh()->has_contact);
    }

    public function test_pages_carry_no_retired_menu_entries()
    {
        $html = $this->get('/opportunities')->assertOk()->getContent();
        $this->assertStringNotContainsString(route('digital-products.index'), $html);
        $this->assertStringNotContainsString('Paid tasks', $html);
        $this->assertStringContainsString(route('funding.index'), $html);
    }

    public function test_homepage_shows_jobs_with_a_contact_and_hides_the_rest()
    {
        $base = ['user_id' => User::factory()->create()->id, 'status' => 'active', 'listing_origin' => 'external', 'source_name' => 'Board',
            'delivery_mode' => 'global', 'published_at' => now(), 'source_checked_at' => now(), 'job_type' => 'full-time'];
        Job::forceCreate($base + ['title' => 'Accountant with email', 'description' => 'Send CV.', 'source_reference' => 'a1', 'source_url' => 'https://b.example/1',
            'source_metadata' => ['contact_policy' => 'public_business_contact', 'contact_email' => 'hr@firm.ng']]);
        Job::forceCreate($base + ['title' => 'Designer without contact', 'description' => 'Apply online.', 'source_reference' => 'a2', 'source_url' => 'https://b.example/2']);

        $html = $this->get('/')->assertOk()->assertSee('Accountant with email')->assertSee('Contact checked')
            ->assertDontSee('Designer without contact')->getContent();
        $this->assertStringContainsString('data-theme="dark"', $html); // dark by default since Nov 2026
    }
}
