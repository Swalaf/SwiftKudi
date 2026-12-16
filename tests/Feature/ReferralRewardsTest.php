<?php

namespace Tests\Feature;

use App\Models\OnboardingAccountConfig;
use App\Models\Referral;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Wallet;
use App\Services\SwiftKudiPass;
use App\Services\SwiftKudiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReferralRewardsTest extends TestCase
{
    use RefreshDatabase;

    protected function walletFor(User $user, float $balance = 0): Wallet
    {
        return Wallet::updateOrCreate(['user_id' => $user->id], [
            'withdrawable_balance' => $balance, 'promo_credit_balance' => 0, 'total_earned' => 0,
            'total_spent' => 0, 'pending_balance' => 0, 'escrow_balance' => 0, 'is_activated' => true,
        ]);
    }

    protected function pair(float $referredBalance = 2000, string $type = 'freelancer'): array
    {
        $referrer = User::factory()->create();
        $this->walletFor($referrer);
        $referred = User::factory()->create(['referred_by' => $referrer->id, 'account_type' => $type]);
        $this->walletFor($referred, $referredBalance);

        return [$referrer, $referred->fresh()];
    }

    public function test_reward_is_paid_once_from_the_first_fee()
    {
        SystemSetting::set('referral_bonus_amount', 300);
        [$referrer, $referred] = $this->pair(2000);

        $this->assertTrue(app(SwiftKudiPass::class)->purchase($referred)['success']);
        $this->assertEquals(300, $referrer->wallet->fresh()->withdrawable_balance);

        // A second fee from the same member pays nothing more.
        $this->assertTrue(app(SwiftKudiPass::class)->purchase($referred->fresh())['success']);
        $this->assertEquals(300, $referrer->wallet->fresh()->withdrawable_balance);
        $this->assertEquals(300, Referral::where('user_id', $referrer->id)->value('reward_earned'));
    }

    public function test_free_activation_pays_the_referrer_nothing()
    {
        OnboardingAccountConfig::updateOrCreate(['account_type' => 'freelancer'], ['activation_required' => false, 'activation_fee' => 0, 'enabled' => true]);
        [$referrer, $referred] = $this->pair(0);
        $referred->wallet->update(['is_activated' => false]);

        $this->assertTrue(app(SwiftKudiService::class)->activateUser($referred->fresh(), $referrer)['success']);

        $this->assertEquals(0, $referrer->wallet->fresh()->withdrawable_balance);
        $this->assertTrue((bool) Referral::where('user_id', $referrer->id)->value('is_activated'));
    }

    public function test_reward_never_exceeds_the_fee_paid()
    {
        SystemSetting::set('referral_bonus_amount', 800);
        [$referrer, $referred] = $this->pair(2000);

        app(SwiftKudiPass::class)->purchase($referred);

        $this->assertEquals(500, $referrer->wallet->fresh()->withdrawable_balance);
    }

    public function test_the_referral_task_no_longer_pays_out()
    {
        $member = User::factory()->create(['account_type' => 'earner', 'onboarding_completed' => true]);
        $this->walletFor($member);

        $this->actingAs($member)->post(route('onboarding.earn.referral.complete'))->assertRedirect(route('referrals.index'));

        $this->assertEquals(0, $member->wallet->fresh()->withdrawable_balance);
    }
}
