<?php

namespace Tests\Feature;

use App\Models\SystemSetting;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DepositReconciliationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        SystemSetting::set('paystack_secret_key', 'sk_test_reconcile', 'payment', 'encrypted');
        SystemSetting::set('payment_mock_enabled', 'false', 'payment', 'boolean');
    }

    protected function deposit(string $reference, float $amount = 1000, int $minutesAgo = 120): Transaction
    {
        $user = User::factory()->create(['account_type' => 'buyer', 'onboarding_completed' => true]);
        Wallet::updateOrCreate(['user_id' => $user->id], ['withdrawable_balance' => 0, 'promo_credit_balance' => 0, 'total_earned' => 0, 'total_spent' => 0, 'pending_balance' => 0, 'escrow_balance' => 0]);
        $t = Transaction::create(['user_id' => $user->id, 'wallet_id' => $user->wallet->id, 'type' => 'deposit', 'amount' => $amount, 'currency' => 'NGN',
            'status' => 'pending', 'reference' => $reference, 'description' => 'Wallet deposit via payment gateway', 'metadata' => ['gateway' => 'paystack']]);
        Transaction::whereKey($t->id)->update(['created_at' => now()->subMinutes($minutesAgo)]);

        return $t->fresh();
    }

    protected function paystack(array $byReference): void
    {
        Http::fake(function ($request) use ($byReference) {
            $ref = basename(parse_url($request->url(), PHP_URL_PATH));
            if (!isset($byReference[$ref])) {
                return Http::response(['status' => false, 'message' => 'Transaction reference not found.'], 400);
            }
            [$status, $kobo] = $byReference[$ref];
            return Http::response(['status' => true, 'data' => ['status' => $status, 'amount' => $kobo, 'currency' => 'NGN', 'reference' => $ref]], 200);
        });
    }

    public function test_paid_deposit_missed_by_the_site_is_credited_once_at_the_requested_amount()
    {
        $paid = $this->deposit('ED_PAID1');
        $this->paystack(['ED_PAID1' => ['success', 101523]]); // customer paid ₦1,015.23 including Paystack's fee

        $this->artisan('payments:reconcile')->assertExitCode(0);
        $this->artisan('payments:reconcile')->assertExitCode(0);

        $this->assertSame('completed', $paid->fresh()->status);
        $this->assertEquals(1000, $paid->user->wallet->fresh()->withdrawable_balance, 'fee is not credited; credited only once');
    }

    public function test_abandoned_deposit_is_closed_with_one_friendly_reminder()
    {
        config(['platform-fees.only' => false]); // reminders only make sense while wallet top-ups are open
        $abandoned = $this->deposit('ED_LEFT1');
        $this->paystack(['ED_LEFT1' => ['abandoned', 100000]]);

        $this->artisan('payments:reconcile')->assertExitCode(0);

        $fresh = $abandoned->fresh();
        $this->assertSame('abandoned', $fresh->status);
        $this->assertNotEmpty($fresh->metadata['reminder_sent_at'] ?? null);
        $this->assertDatabaseHas('user_notifications', ['user_id' => $abandoned->user_id, 'title' => 'Your ₦1,000 top-up didn’t go through']);
        $this->assertEquals(0, $abandoned->user->wallet->fresh()->withdrawable_balance);
    }

    public function test_recent_and_unknown_attempts_are_left_alone_until_it_is_safe_to_close_them()
    {
        $fresh = $this->deposit('ED_NEW1', 1000, 10);
        $unknownOld = $this->deposit('ED_GONE1', 500, 60 * 30);
        $unknownRecent = $this->deposit('ED_GONE2', 500, 90);
        $this->paystack([]);

        $this->artisan('payments:reconcile')->assertExitCode(0);

        $this->assertSame('pending', $fresh->fresh()->status, 'people get 30 minutes to finish paying');
        $this->assertSame('failed', $unknownOld->fresh()->status);
        $this->assertSame('pending', $unknownRecent->fresh()->status);
    }

    public function test_browser_return_after_payment_credits_the_wallet()
    {
        $deposit = $this->deposit('ED_BACK1', 2000, 2);
        $this->paystack(['ED_BACK1' => ['success', 203000]]);

        $this->actingAs($deposit->user)->get(route('payment.callback', ['reference' => 'ED_BACK1']))->assertRedirect(route('wallet.index'));

        $this->assertSame('completed', $deposit->fresh()->status);
        $this->assertEquals(2000, $deposit->user->wallet->fresh()->withdrawable_balance);
    }

    public function test_paystack_webhook_is_accepted_with_the_key_from_admin_settings()
    {
        $deposit = $this->deposit('ED_HOOK1', 1500, 5);
        $body = json_encode(['event' => 'charge.success', 'data' => ['reference' => 'ED_HOOK1', 'amount' => 152300, 'currency' => 'NGN', 'status' => 'success']]);

        $this->call('POST', route('webhooks.paystack'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, 'sk_test_reconcile'),
        ], $body)->assertOk();

        $this->assertSame('completed', $deposit->fresh()->status);
        $this->assertEquals(1500, $deposit->user->wallet->fresh()->withdrawable_balance);
    }

    public function test_no_top_up_reminders_while_wallet_funding_is_closed()
    {
        config(['platform-fees.only' => true]);
        $abandoned = $this->deposit('ED_LEFT2');
        $this->paystack(['ED_LEFT2' => ['abandoned', 100000]]);

        $this->artisan('payments:reconcile')->assertExitCode(0);

        $this->assertSame('abandoned', $abandoned->fresh()->status);
        $this->assertDatabaseMissing('user_notifications', ['user_id' => $abandoned->user_id]);
    }
}
