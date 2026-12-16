<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\ContractMilestone;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GigLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Escrow and pre-funded task mode (switched off on live, kept for owners who turn it back on).
        config(['platform-fees.only' => false]);
    }

    protected function member(string $type, float $balance = 0): User
    {
        $user = User::factory()->create(['account_type' => $type, 'onboarding_completed' => true, 'freelancer_profile_completed' => true]);
        Wallet::updateOrCreate(['user_id' => $user->id], ['withdrawable_balance' => $balance, 'promo_credit_balance' => 0,
            'total_earned' => 0, 'total_spent' => 0, 'pending_balance' => 0, 'escrow_balance' => 0, 'is_activated' => true]);

        return $user->fresh();
    }

    /** Client posts, freelancer applies, client hires: returns the contract and its first milestone. */
    protected function hired(float $clientBalance = 60000): array
    {
        $client = $this->member('buyer', $clientBalance);
        $freelancer = $this->member('freelancer');
        $job = Job::forceCreate(['user_id' => $client->id, 'title' => 'Design a logo for my bakery', 'description' => str_repeat('Clean modern logo. ', 4),
            'status' => 'active', 'listing_origin' => 'native', 'country_code' => 'NG', 'delivery_mode' => 'remote', 'published_at' => now(),
            'budget_min' => 50000, 'budget_max' => 50000, 'positions_available' => 1]);

        $this->actingAs($freelancer)->withSession(['discovery_country' => 'NG'])->post(route('jobs.apply', $job), [
            'cover_letter' => 'I design logos for food brands in Lagos and can start today.', 'proposal_amount' => 50000, 'estimated_duration' => '5 days',
        ])->assertSessionHasNoErrors();
        $application = JobApplication::where('job_id', $job->id)->firstOrFail();

        $this->actingAs($client)->post(route('jobs.hire', $application))->assertRedirect();
        $contract = Contract::where('job_application_id', $application->id)->firstOrFail();

        return [$client, $freelancer, $contract, $contract->milestones()->firstOrFail()];
    }

    public function test_full_gig_is_paid_on_swiftkudi_with_commission_and_cash_payout()
    {
        [$client, $freelancer, $contract, $milestone] = $this->hired();

        $this->actingAs($freelancer)->get(route('contracts.show', $contract))->assertOk()->assertSee('You receive ₦45,000.00');
        $this->actingAs($client)->post(route('contracts.milestones.fund', [$contract, $milestone]))->assertSessionHasNoErrors();
        $this->assertEquals(50000, $client->wallet->fresh()->escrow_balance);

        $this->actingAs($freelancer)->post(route('contracts.milestones.submit', [$contract, $milestone]), ['submission_message' => 'Three logo options attached.'])->assertSessionHasNoErrors();
        $this->actingAs($client)->post(route('contracts.milestones.approve', [$contract, $milestone]))->assertSessionHasNoErrors();

        $wallet = $freelancer->wallet->fresh();
        $this->assertEquals(45000, $wallet->withdrawable_balance, '10% commission, the rest as cash');
        $this->assertEquals(0, $wallet->promo_credit_balance);
        $this->assertEquals(0, $client->wallet->fresh()->escrow_balance);
        $this->assertSame('completed', $contract->fresh()->status);
        $this->assertEquals(5000, DB::table('financial_transactions')->where('category', 'gig_commission')->sum('amount'));

        $this->actingAs($client)->post(route('contracts.review', $contract), ['rating' => 5, 'comment' => 'Fast and creative.'])->assertSessionHasNoErrors();
        $this->actingAs($freelancer)->get(route('contracts.show', $contract))->assertSee('Fast and creative.');
    }

    public function test_dispute_freezes_payment_until_admin_refunds()
    {
        [$client, $freelancer, $contract, $milestone] = $this->hired();
        $this->actingAs($client)->post(route('contracts.milestones.fund', [$contract, $milestone]));

        $this->actingAs($client)->post(route('contracts.milestones.dispute', [$contract, $milestone]), ['dispute_reason' => 'Nothing has been delivered after two weeks and no replies.'])->assertSessionHasNoErrors();
        $this->assertSame('disputed', $milestone->fresh()->status);
        $this->actingAs($client)->post(route('contracts.milestones.approve', [$contract, $milestone]))->assertSessionHas('error');

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get(route('admin.disputes'))->assertOk()->assertSee('Nothing has been delivered');
        $this->actingAs($admin)->post(route('admin.disputes.resolve', $milestone), ['decision' => 'refund', 'note' => 'No delivery or reply from the freelancer.'])->assertSessionHasNoErrors();

        $this->assertEquals(60000, $client->wallet->fresh()->withdrawable_balance);
        $this->assertEquals(0, $client->wallet->fresh()->escrow_balance);
        $this->assertEquals(0, $freelancer->wallet->fresh()->withdrawable_balance);
        $this->assertSame('cancelled', $milestone->fresh()->status);
    }

    public function test_submitted_work_is_paid_automatically_when_the_client_goes_quiet()
    {
        [$client, $freelancer, $contract, $milestone] = $this->hired();
        $this->actingAs($client)->post(route('contracts.milestones.fund', [$contract, $milestone]));
        $this->actingAs($freelancer)->post(route('contracts.milestones.submit', [$contract, $milestone]), ['submission_message' => 'Final files attached.']);
        $milestone->fresh()->forceFill(['submitted_at' => now()->subDays(8)])->save();

        $this->artisan('contracts:auto-release')->assertExitCode(0);

        $this->assertSame('released', $milestone->fresh()->status);
        $this->assertEquals(45000, $freelancer->wallet->fresh()->withdrawable_balance);
    }

    public function test_client_without_enough_money_is_told_exactly_what_to_add()
    {
        [$client, , $contract, $milestone] = $this->hired(20000);

        $this->actingAs($client)->post(route('contracts.milestones.fund', [$contract, $milestone]))
            ->assertSessionHasErrors(['wallet' => 'Your wallet balance is not enough to fund this milestone. Add ₦30,000.00 and fund it again; nothing is charged until you do.']);
        $this->assertSame(ContractMilestone::STATUS_PENDING_FUNDING, $milestone->fresh()->status);
    }
}
