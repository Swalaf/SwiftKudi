<?php

namespace Tests\Feature;

use App\Models\BoostPackage;
use App\Models\Contract;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Wallet;
use App\Services\PlatformFeePayments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Live mode: SwiftKudi only charges its own fees, straight to its Paystack merchant, and holds no customer money. */
class ProfitOnlyFeesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['platform-fees.only' => true]);
        SystemSetting::set('platform_fee_paystack_secret_key', 'sk_test_swiftmynd', 'payment', 'encrypted');
        Http::fake(['api.paystack.co/transaction/initialize' => fn ($request) => Http::response(['status' => true, 'data' => [
            'authorization_url' => 'https://checkout.paystack.com/abc123', 'reference' => $request['reference'],
        ]])]);
    }

    protected function member(array $attributes = []): User
    {
        $user = User::factory()->create(array_merge(['account_type' => 'freelancer', 'onboarding_completed' => true, 'freelancer_profile_completed' => true], $attributes));
        Wallet::updateOrCreate(['user_id' => $user->id], ['withdrawable_balance' => 0, 'promo_credit_balance' => 0, 'total_earned' => 0, 'total_spent' => 0, 'pending_balance' => 0, 'escrow_balance' => 0, 'is_activated' => true]);

        return $user->fresh();
    }

    /** Simulate Paystack confirming the latest purchase for this fee. */
    protected function confirm(string $feeKey): void
    {
        $p = DB::table('platform_fee_purchases')->where('fee_key', $feeKey)->latest('id')->first();
        $this->assertNotNull($p, "no purchase for {$feeKey}");
        $ok = app(PlatformFeePayments::class)->settle($p->reference, [
            'status' => 'success', 'reference' => $p->reference, 'currency' => 'NGN', 'amount' => (int) $p->amount_minor, 'id' => 987654,
            'integration' => (int) config('platform-fees.merchant_id'), 'domain' => 'live', 'fees' => 1500,
        ]);
        $this->assertTrue($ok);
    }

    public function test_pass_is_paid_to_swiftkudi_through_paystack_not_from_a_wallet()
    {
        $user = $this->member();

        $this->actingAs($user)->post(route('pass.purchase'))->assertRedirect('https://checkout.paystack.com/abc123');
        $this->assertNull($user->fresh()->pass_expires_at, 'nothing is granted before payment');

        $this->confirm('pass');
        $this->assertTrue($user->fresh()->pass_expires_at->isFuture());
        $this->assertEquals(0, $user->wallet->fresh()->withdrawable_balance, 'no wallet involved');
    }

    public function test_boost_starts_only_after_paystack_confirms()
    {
        \App\Models\SystemSetting::set('free_boost_slots', 0); // paid path; the free first Boost has its own test
        $package = BoostPackage::forceCreate(['name' => 'Starter Boost', 'slug' => 'starter', 'duration_days' => 3, 'price' => 500, 'is_active' => true, 'position' => 1]);
        $owner = $this->member();
        $job = Job::forceCreate(['user_id' => $owner->id, 'title' => 'Logo design', 'description' => str_repeat('Need a logo. ', 3), 'status' => 'active', 'listing_origin' => 'native']);

        $this->actingAs($owner)->post(route('boost.activate'), ['package_id' => $package->id, 'target_type' => 'job', 'target_id' => $job->id])
            ->assertRedirect('https://checkout.paystack.com/abc123');
        $this->assertFalse((bool) $job->fresh()->is_featured);

        $this->confirm("boost:{$package->id}:job:{$job->id}");
        $this->assertTrue((bool) $job->fresh()->is_featured);
    }

    public function test_client_pays_a_hiring_fee_then_pays_the_freelancer_directly()
    {
        $client = $this->member(['account_type' => 'buyer']);
        $freelancer = $this->member();
        $job = Job::forceCreate(['user_id' => $client->id, 'title' => 'Bakery logo', 'description' => str_repeat('Clean logo. ', 4), 'status' => 'active',
            'listing_origin' => 'native', 'budget_min' => 50000, 'budget_max' => 50000, 'positions_available' => 1]);
        $application = JobApplication::forceCreate(['job_id' => $job->id, 'user_id' => $freelancer->id, 'cover_letter' => 'I design food brands.', 'proposal_amount' => 50000, 'status' => 'pending']);

        $this->actingAs($client)->get(route('jobs.show', $job))->assertSee('Hire · ₦2,500 fee');
        $this->actingAs($client)->post(route('jobs.hire', $application))->assertRedirect('https://checkout.paystack.com/abc123');
        $this->assertSame('pending', $application->fresh()->status, 'not hired until the fee is paid');
        $this->assertEquals(250000, DB::table('platform_fee_purchases')->where('fee_key', 'hire:' . $application->id)->value('amount_minor'));

        $this->confirm('hire:' . $application->id);
        $contract = Contract::where('job_application_id', $application->id)->firstOrFail();
        $this->assertSame('hired', $application->fresh()->status);

        // The workroom tracks direct payment; SwiftKudi moves no money.
        $milestone = $contract->milestones()->firstOrFail();
        $this->actingAs($freelancer)->post(route('contracts.milestones.submit', [$contract, $milestone]), ['submission_message' => 'Final logo attached.'])->assertSessionHasNoErrors();
        $this->actingAs($client)->post(route('contracts.milestones.approve', [$contract, $milestone]))->assertSessionHasNoErrors();
        $this->assertSame('released', $milestone->fresh()->status);
        $this->assertSame('completed', $contract->fresh()->status);
        $this->assertEquals(0, $freelancer->wallet->fresh()->withdrawable_balance);
        $this->assertEquals(0, $client->wallet->fresh()->escrow_balance);
    }

    public function test_referrer_is_rewarded_from_the_first_fee()
    {
        SystemSetting::set('referral_bonus_amount', 300);
        $referrer = $this->member();
        $user = $this->member(['referred_by' => $referrer->id]);

        $this->actingAs($user)->post(route('pass.purchase'));
        $this->confirm('pass');

        $this->assertEquals(300, $referrer->wallet->fresh()->withdrawable_balance);
    }

    public function test_customer_funding_stays_closed_and_paid_task_paths_are_hidden()
    {
        $user = $this->member(['account_type' => null, 'onboarding_completed' => false]);

        $this->actingAs($user)->get(route('wallet.deposit'))->assertRedirect(route('platform-fees.index'));
        $this->actingAs($user)->get(route('onboarding.select'))->assertOk()
            ->assertDontSee('I want to earn from small tasks')
            ->assertSee('I fix, make or do things');
        $this->actingAs($user)->get(route('platform-fees.index'))->assertOk()->assertSee('You only pay SwiftKudi for SwiftKudi.');
    }

    public function test_finishing_sign_up_survives_badges_stored_as_text()
    {
        DB::table('badges')->insert(['name' => 'First task', 'slug' => 'first-task', 'description' => 'Complete a task', 'icon' => 'star',
            'requirements' => json_encode(json_encode('{"tasks_completed":1}')), 'xp_reward' => 10, 'created_at' => now(), 'updated_at' => now()]);
        $user = $this->member(['account_type' => null, 'onboarding_completed' => false]);

        $this->actingAs($user)->post(route('onboarding.select.post'), ['path' => 'freelancer', 'trade' => 'Graphic designer', 'country' => 'NG'])
            ->assertRedirect();
        $this->assertSame('professional', $user->fresh()->provider_kind);
    }
}
