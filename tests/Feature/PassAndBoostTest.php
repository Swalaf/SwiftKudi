<?php

namespace Tests\Feature;

use App\Models\BoostPackage;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\MarketplaceConversation;
use App\Models\OnboardingAccountConfig;
use App\Models\User;
use App\Models\UserBoost;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PassAndBoostTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Wallet-paid mode (live runs profit-only; see ProfitOnlyFeesTest).
        config(['platform-fees.only' => false]);
        OnboardingAccountConfig::query()->update(['activation_required' => false]);
    }

    protected function member(float $balance = 0, array $attributes = []): User
    {
        $user = User::factory()->create(array_merge(['account_type' => 'freelancer', 'email_verified_at' => now(), 'onboarding_completed' => true], $attributes));
        Wallet::updateOrCreate(['user_id' => $user->id], [
            'withdrawable_balance' => $balance, 'promo_credit_balance' => 0, 'total_earned' => $balance,
            'total_spent' => 0, 'pending_balance' => 0, 'escrow_balance' => 0, 'is_activated' => true,
        ]);

        return $user->fresh();
    }

    protected function nativeJob(?User $owner = null, array $attributes = []): Job
    {
        return Job::forceCreate(array_merge([
            'user_id' => ($owner ?? User::factory()->create())->id,
            'title' => 'Write product descriptions', 'description' => str_repeat('Clear, friendly copy. ', 5),
            'status' => 'active', 'country_code' => 'NG', 'delivery_mode' => 'remote', 'listing_origin' => 'native',
            'published_at' => now(),
        ], $attributes));
    }

    protected function applyTo(User $user, Job $job)
    {
        return $this->actingAs($user)->withSession(['discovery_country' => 'NG'])->post(route('jobs.apply', $job), [
            'cover_letter' => 'I have written copy for five Lagos shops.', 'proposal_amount' => 20000, 'estimated_duration' => '3 days',
        ]);
    }

    public function test_free_monthly_applications_then_the_pass()
    {
        $user = $this->member();
        foreach (range(1, 5) as $i) {
            JobApplication::forceCreate(['job_id' => $this->nativeJob()->id, 'user_id' => $user->id, 'cover_letter' => 'Earlier proposal text', 'status' => 'pending']);
        }

        $this->assertStringStartsWith(route('pass.show', ['for' => 'apply']), $this->applyTo($user, $this->nativeJob())->headers->get('Location'));
        $this->actingAs($user)->get(route('pass.show', ['for' => 'apply']))->assertOk()
            ->assertSee("You've used your free application for this month")
            ->assertSee('1 of 1 job and gig applications');

        $user->forceFill(['pass_expires_at' => now()->addDays(10)])->save();
        $job = $this->nativeJob();
        $this->applyTo($user->fresh(), $job)->assertSessionHasNoErrors();
        $this->assertTrue(JobApplication::where('job_id', $job->id)->where('user_id', $user->id)->exists());
    }

    public function test_buying_the_pass_charges_the_wallet_once_and_records_it()
    {
        $user = $this->member(1200);

        $this->actingAs($user)->post(route('pass.purchase'))->assertRedirect();

        $user->refresh();
        $this->assertTrue($user->pass_expires_at->between(now()->addDays(29), now()->addDays(31)));
        $this->assertEquals(700, $user->wallet->withdrawable_balance);
        $this->assertTrue(DB::table('wallet_ledgers')->where('wallet_id', $user->wallet->id)->where('type', 'swiftkudi_pass')->exists());
    }

    public function test_without_balance_the_member_is_sent_to_top_up_and_nothing_changes()
    {
        $user = $this->member(200);

        $this->actingAs($user)->post(route('pass.purchase'))->assertRedirect(route('wallet.deposit'));

        $this->assertNull($user->fresh()->pass_expires_at);
        $this->assertEquals(200, $user->wallet->fresh()->withdrawable_balance);
    }

    public function test_first_job_post_each_month_is_free()
    {
        $owner = $this->member();
        $this->nativeJob($owner);

        // Job posts are an employer fee: the second one goes back to the post page with the ₦1,000 option.
        $this->actingAs($owner)->post(route('jobs.store'), [])->assertRedirect(route('jobs.create'));
    }

    public function test_new_conversations_use_the_allowance_but_replies_stay_free()
    {
        $user = $this->member();
        $providers = User::factory()->count(6)->create();
        foreach ($providers->take(5) as $provider) {
            MarketplaceConversation::create(['type' => 'professional_service', 'reference_id' => 0, 'buyer_id' => $user->id, 'seller_id' => $provider->id, 'status' => 'active']);
        }

        $payload = fn ($recipient) => ['recipient_id' => $recipient->id, 'subject' => 'Logo request', 'message' => 'Can you design a logo this week?'];

        $this->actingAs($user)->postJson(route('professional-services.contact'), $payload($providers->last()))
            ->assertStatus(402)->assertJson(['redirect' => route('pass.show', ['for' => 'contact'])]);

        $this->actingAs($user)->postJson(route('professional-services.contact'), $payload($providers->first()))
            ->assertOk()->assertJson(['success' => true]);
    }

    public function test_owners_boost_their_listing_and_it_expires()
    {
        \App\Models\SystemSetting::set('free_boost_slots', 0); // paid path; the free first Boost has its own test
        $package = BoostPackage::forceCreate(['name' => 'Starter Boost', 'slug' => 'starter', 'duration_days' => 3, 'price' => 500, 'is_active' => true, 'position' => 1]);
        $owner = $this->member(800);
        $job = $this->nativeJob($owner);

        $this->actingAs($owner)->post(route('boost.activate'), ['package_id' => $package->id, 'target_type' => 'job', 'target_id' => $job->id])->assertRedirect();

        $this->assertTrue((bool) $job->fresh()->is_featured);
        $this->assertEquals(300, $owner->wallet->fresh()->withdrawable_balance);
        $boost = UserBoost::firstOrFail();
        $this->assertTrue((bool) $boost->is_active);

        // Someone else's listing cannot be boosted.
        $stranger = $this->member(800);
        $this->actingAs($stranger)->post(route('boost.activate'), ['package_id' => $package->id, 'target_type' => 'job', 'target_id' => $job->id])->assertForbidden();

        $boost->forceFill(['expires_at' => now()->subMinute()])->save();
        $this->artisan('boosts:expire')->assertExitCode(0);
        $this->assertFalse((bool) $job->fresh()->is_featured);
        $this->assertFalse((bool) $boost->fresh()->is_active);
    }

    public function test_owner_sees_the_boost_offer_and_pass_members_are_listed_first()
    {
        \App\Models\SystemSetting::set('free_boost_slots', 0); // paid path; the free first Boost has its own test
        BoostPackage::forceCreate(['name' => 'Starter Boost', 'slug' => 'starter', 'duration_days' => 3, 'price' => 500, 'is_active' => true, 'position' => 1]);
        $owner = $this->member();
        $job = $this->nativeJob($owner);
        $regular = User::factory()->create(['name' => 'Regular Applicant']);
        $member = User::factory()->create(['name' => 'Pass Applicant', 'pass_expires_at' => now()->addDays(5)]);
        JobApplication::forceCreate(['job_id' => $job->id, 'user_id' => $member->id, 'cover_letter' => 'Older proposal', 'status' => 'pending', 'created_at' => now()->subDay()]);
        JobApplication::forceCreate(['job_id' => $job->id, 'user_id' => $regular->id, 'cover_letter' => 'Newer proposal', 'status' => 'pending']);

        $this->actingAs($owner)->get(route('jobs.show', $job))->assertOk()
            ->assertSee('Boost from ₦500')
            ->assertSeeInOrder(['Pass Applicant', 'Regular Applicant']);
    }
}
