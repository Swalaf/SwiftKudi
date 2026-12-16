<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The member dashboard stays short: one action, what needs you, shortcuts, one list. */
class SimpleDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function member(string $type, float $balance = 0): User
    {
        $user = User::factory()->create(['name' => 'Kemi Adeyemi', 'account_type' => $type, 'onboarding_completed' => true, 'freelancer_profile_completed' => true, 'buyer_onboarding_completed' => true]);
        Wallet::updateOrCreate(['user_id' => $user->id], ['withdrawable_balance' => $balance, 'promo_credit_balance' => 0, 'total_earned' => 0, 'total_spent' => 0, 'pending_balance' => 0, 'escrow_balance' => 0, 'is_activated' => true]);

        return $user->fresh();
    }

    public function test_freelancer_dashboard_is_short_and_focused()
    {
        $html = $this->actingAs($this->member('freelancer'))->get(route('dashboard'))->assertOk()
            ->assertSee('Hi Kemi')->assertSee('Find work')->assertSee('Gigs for you')
            ->assertSee('My proposals')->assertDontSee('Ways to earn')->assertDontSee('A clearer next move')
            ->assertDontSee('skd-tiles"><a href="' . route('wallet.index'), false)
            ->getContent();
        $this->assertStringNotContainsString('class="sd-nav"', $html);
    }

    public function test_client_sees_post_a_job_and_balance_tile_only_when_owed_money()
    {
        $this->actingAs($this->member('buyer', 1500))->get(route('dashboard'))->assertOk()
            ->assertSee('Post a job')->assertSee('Your posts')->assertSee('₦1,500.00 to withdraw');
    }
}
