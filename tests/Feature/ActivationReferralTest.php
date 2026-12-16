<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\OnboardingAccountConfig;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Wallet;
use App\Services\SwiftKudiService;

class ActivationReferralTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Live configuration: ₦1,000 earner activation, ₦500 referral bonus.
        OnboardingAccountConfig::updateOrCreate(['account_type' => 'earner'], ['activation_required' => true, 'activation_fee' => 1000, 'enabled' => true]);
        SystemSetting::set('referral_bonus_amount', 500);
    }

    public function test_activation_deducts_fee_and_records_revenue()
    {
        $user = User::factory()->create(['account_type' => 'earner']);
        Wallet::create(['user_id' => $user->id, 'withdrawable_balance' => 1000, 'promo_credit_balance' => 0]);

        $res = $this->app->make(SwiftKudiService::class)->activateUser($user, null);

        $this->assertTrue($res['success']);
        $this->assertDatabaseHas('wallets', ['user_id' => $user->id, 'is_activated' => 1, 'withdrawable_balance' => 0]);
        $this->assertDatabaseHas('activation_logs', ['user_id' => $user->id, 'activation_fee' => 1000, 'platform_revenue' => 1000]);
    }

    public function test_referred_activation_pays_referrer_and_platform()
    {
        $referrer = User::factory()->create();
        Wallet::create(['user_id' => $referrer->id, 'withdrawable_balance' => 0, 'promo_credit_balance' => 0]);

        $referred = User::factory()->create(['account_type' => 'earner']);
        Wallet::create(['user_id' => $referred->id, 'withdrawable_balance' => 2000, 'promo_credit_balance' => 0]);

        $res = $this->app->make(SwiftKudiService::class)->activateUser($referred, $referrer);

        $this->assertTrue($res['success']);
        $this->assertDatabaseHas('wallets', ['user_id' => $referrer->id, 'withdrawable_balance' => 500]);
        $this->assertDatabaseHas('wallets', ['user_id' => $referred->id, 'withdrawable_balance' => 1000]);
        $this->assertDatabaseHas('activation_logs', ['user_id' => $referred->id, 'referral_bonus' => 500, 'platform_revenue' => 500]);
    }
}
