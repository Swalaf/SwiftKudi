<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Short choices are shown as visible options, not hidden in a dropdown. */
class FormChoicesTest extends TestCase
{
    use RefreshDatabase;

    protected function member(): User
    {
        $user = User::factory()->create(['account_type' => 'freelancer', 'onboarding_completed' => true, 'freelancer_profile_completed' => true, 'provider_kind' => 'artisan']);
        Wallet::updateOrCreate(['user_id' => $user->id], ['withdrawable_balance' => 0, 'promo_credit_balance' => 0, 'total_earned' => 0, 'total_spent' => 0, 'pending_balance' => 0, 'escrow_balance' => 0, 'is_activated' => true]);

        return $user->fresh();
    }

    public function test_provider_type_is_a_pair_of_visible_options_with_the_saved_one_ticked()
    {
        $user = $this->member();

        foreach ([route('professional-services.create'), route('professional-services.edit-profile')] as $url) {
            $html = $this->actingAs($user)->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('<select name="provider_kind"', $html);
            $this->assertMatchesRegularExpression('/type="radio" name="provider_kind" value="professional"/', $html);
            $this->assertMatchesRegularExpression('/name="provider_kind" value="artisan"\s+checked/', $html, $url);
            $this->assertStringContainsString('Skilled work with your hands', $html);
        }
    }

    public function test_job_form_and_settings_show_their_options()
    {
        $user = $this->member();

        $this->actingAs($user)->get(route('jobs.create'))->assertOk()
            ->assertSee('name="job_type" value="contract"', false)
            ->assertSee('name="delivery_mode" value="global"', false)
            ->assertSee('Anyone, anywhere')
            ->assertDontSee('@selected', false);

        $this->actingAs($user)->get(route('notification-settings.edit'))->assertOk()
            ->assertSee('name="email_frequency" value="weekly"', false)
            ->assertSee('Daily summary');
    }
}
