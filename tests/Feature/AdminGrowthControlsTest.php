<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminGrowthControlsTest extends TestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    public function test_owner_changes_money_settings_from_the_admin_panel()
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.growth-settings'))->assertOk()->assertSee('Referral reward');

        $this->actingAs($admin)->put(route('admin.growth-settings.update'), [
            'activation_timing' => 'withdrawal', 'feature_access_mode' => 'open', 'onboarding_gate_mode' => 'soft',
            'pass_enabled' => '1', 'pass_price' => 700, 'pass_days' => 30, 'pass_free_applications' => 3,
            'pass_free_contacts' => 5, 'pass_free_job_posts' => 1, 'referral_bonus_amount' => 250, 'gig_commission_rate' => 10, 'escrow_auto_release_days' => 7, 'hire_fee_percent' => 5, 'hire_fee_min' => 500, 'hire_fee_max' => 20000,
        ])->assertRedirect();

        $this->assertEquals(700, SystemSetting::getNumber('pass_price'));
        $this->assertEquals(250, SystemSetting::getReferralBonusAmount());
        // Unticked boxes switch features off.
        $this->assertFalse(\App\Services\ListingContactExtractor::contactOnly());
        $this->assertFalse(SystemSetting::isCompulsoryTaskCreationEnabled());
    }

    public function test_owner_edits_a_listing_and_adds_a_contact()
    {
        $job = Job::forceCreate(['user_id' => User::factory()->create()->id, 'title' => 'Old title', 'description' => str_repeat('Copy work. ', 3),
            'status' => 'active', 'listing_origin' => 'external', 'source_name' => 'Board', 'source_reference' => 'x1', 'source_url' => 'https://board.example/x1']);

        $this->actingAs($this->admin())->get(route('admin.control.inventory', ['kind' => 'jobs']))->assertOk()->assertSee(route('admin.listings.edit', ['job', $job->id]));
        $this->actingAs($this->admin())->get(route('admin.listings.edit', ['job', $job->id]))->assertOk();
        $this->actingAs($this->admin())->put(route('admin.listings.update', ['job', $job->id]), [
            'title' => 'New title', 'description' => 'Clear description of the work.', 'visible' => '1', 'contact_whatsapp' => '+2348031234567',
        ])->assertRedirect();

        $job->refresh();
        $this->assertSame('New title', $job->title);
        $this->assertSame(['whatsapp' => '+2348031234567'], app(\App\Services\OpportunityContact::class)->details($job));
    }

    public function test_members_cannot_open_admin_controls()
    {
        $member = User::factory()->create();
        $this->actingAs($member)->get(route('admin.growth-settings'))->assertStatus(403);
    }
}
