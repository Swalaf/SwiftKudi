<?php

namespace Tests\Feature;

use App\Models\OnboardingAccountConfig;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FreeToStartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Live configuration: earners must activate (₦1,000).
        OnboardingAccountConfig::updateOrCreate(['account_type' => 'earner'], ['activation_required' => true, 'activation_fee' => 1000, 'enabled' => true]);
    }

    protected function earner(float $balance = 0, array $attributes = []): User
    {
        $user = User::factory()->create(array_merge([
            'account_type' => 'earner', 'email_verified_at' => now(), 'onboarding_completed' => false,
        ], $attributes));
        Wallet::updateOrCreate(['user_id' => $user->id], [
            'withdrawable_balance' => $balance, 'promo_credit_balance' => 0, 'total_earned' => $balance,
            'total_spent' => 0, 'pending_balance' => 0, 'escrow_balance' => 0, 'is_activated' => false
        ]);

        return $user->fresh();
    }

    public function test_earners_use_the_dashboard_without_paying_first()
    {
        $this->actingAs($this->earner())->get('/dashboard')->assertOk();
    }

    public function test_owner_can_switch_back_to_upfront_activation()
    {
        SystemSetting::set('activation_timing', 'upfront');

        $this->actingAs($this->earner())->get('/dashboard')->assertRedirect(route('wallet.activate'));
    }

    public function test_offering_a_service_needs_no_unlock_fee_by_default()
    {
        $user = $this->earner();

        $this->assertTrue($user->hasFeatureAccess('professional_services'));
        SystemSetting::set('feature_access_mode', 'paid');
        $this->assertFalse($user->fresh()->hasFeatureAccess('professional_services'));
    }

    public function test_first_withdrawal_takes_the_activation_from_earnings_once()
    {
        $user = $this->earner(5000);
        $this->assertSame(1000.0, $user->pendingActivationFee());
        $this->assertTrue($user->canWithdraw(), '₦5,000 covers the ₦3,000 minimum plus the ₦1,000 activation');

        // Asking for more than is left after the fee changes nothing.
        $this->actingAs($user)->post('/wallet/withdraw', ['amount' => 4500, 'method' => 'bank'])->assertRedirect(route('wallet.withdraw'));
        $this->assertFalse($user->wallet->fresh()->is_activated);
        $this->assertEquals(5000, $user->wallet->fresh()->withdrawable_balance);

        $this->actingAs($user)->post('/wallet/withdraw', ['amount' => 3500, 'method' => 'bank'])->assertRedirect(route('wallet.index'));

        $wallet = $user->wallet->fresh();
        $this->assertTrue($wallet->is_activated);
        $this->assertEquals(500, $wallet->withdrawable_balance, '5000 - 1000 activation - 3500 withdrawal');
        $this->assertDatabaseHas('withdrawals', ['user_id' => $user->id, 'amount' => 3500]);
        $this->assertSame(0.0, $user->fresh()->pendingActivationFee());
    }

    public function test_not_enough_for_minimum_plus_activation_explains_why()
    {
        $user = $this->earner(3500);

        $this->assertFalse($user->canWithdraw());
        $this->actingAs($user)->get('/wallet/withdraw')->assertOk()->assertSee('one-time ₦1,000 account activation');
        $this->actingAs($user)->post('/wallet/withdraw', ['amount' => 3000, 'method' => 'bank'])
            ->assertRedirect(route('wallet.withdraw'))->assertSessionHas('error');
        $this->assertFalse($user->wallet->fresh()->is_activated);
    }

    public function test_referrer_is_rewarded_when_the_referred_member_activates_at_withdrawal()
    {
        $referrer = User::factory()->create();
        Wallet::updateOrCreate(['user_id' => $referrer->id], ['withdrawable_balance' => 0, 'promo_credit_balance' => 0, 'total_earned' => 0, 'total_spent' => 0, 'pending_balance' => 0, 'escrow_balance' => 0, 'is_activated' => true]);
        $user = $this->earner(6000, ['referred_by' => $referrer->id]);

        $this->actingAs($user)->post('/wallet/withdraw', ['amount' => 3000, 'method' => 'bank'])->assertRedirect(route('wallet.index'));

        $this->assertTrue($user->wallet->fresh()->is_activated);
        $this->assertGreaterThan(0, (float) $referrer->wallet->fresh()->withdrawable_balance + (float) $referrer->wallet->fresh()->promo_credit_balance);
    }

    public function test_activation_reminders_stay_quiet_while_activation_is_deferred()
    {
        $this->earner(0, ['created_at' => now()->subHours(5)->subMinutes(30)]);

        $this->artisan('swiftkudi:send-activation-reminders')->expectsOutput('Earner activation is not required upfront; no reminders sent.')->assertExitCode(0);
    }

    public function test_wallet_shows_the_balance_instead_of_an_activation_wall()
    {
        $user = $this->earner(2500);

        $this->actingAs($user)->get('/wallet')->assertOk()
            ->assertDontSee('Account Activation Required')
            ->assertSee('2,500.00')
            ->assertSee('comes out of your earnings at your first withdrawal');

        // With upfront activation the member is sent to pay before using the wallet.
        SystemSetting::set('activation_timing', 'upfront');
        $this->actingAs($user)->get('/wallet')->assertRedirect(route('wallet.activate'));
    }
}
