<?php

namespace Tests\Feature;

use App\Models\BoostPackage;
use App\Models\Job;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Wallet;
use App\Services\PlatformFeePayments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Weekly Pass, Verified badge and the free first Boost (live, profit-only mode). */
class GrowthOffersTest extends TestCase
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

    protected function confirm(string $feeKey): void
    {
        $p = DB::table('platform_fee_purchases')->where('fee_key', $feeKey)->latest('id')->first();
        $this->assertNotNull($p, "no purchase for {$feeKey}");
        $this->assertTrue(app(PlatformFeePayments::class)->settle($p->reference, [
            'status' => 'success', 'reference' => $p->reference, 'currency' => 'NGN', 'amount' => (int) $p->amount_minor, 'id' => random_int(1, 999999),
            'integration' => (int) config('platform-fees.merchant_id'), 'domain' => 'live',
        ]));
    }

    public function test_weekly_pass_costs_200_for_7_days()
    {
        $user = $this->member();
        $this->actingAs($user)->get(route('pass.show'))->assertOk()->assertSee('Or try 7 days for ₦200');

        $this->actingAs($user)->post(route('pass.purchase'), ['plan' => 'week'])->assertRedirect('https://checkout.paystack.com/abc123');
        $this->assertEquals(20000, DB::table('platform_fee_purchases')->where('fee_key', 'pass_week')->value('amount_minor'));

        $this->confirm('pass_week');
        $this->assertTrue($user->fresh()->pass_expires_at->between(now()->addDays(6), now()->addDays(8)));
    }

    public function test_verified_badge_is_paid_reviewed_and_documents_are_deleted()
    {
        Storage::fake('local');
        $user = $this->member(['name' => 'Ngozi Okafor']);
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($user)->post(route('verified.submit'), [
            'id_type' => 'nin', 'id_last4' => '7K21', 'consent' => '1',
            'id_document' => UploadedFile::fake()->image('id.jpg'), 'selfie' => UploadedFile::fake()->image('selfie.jpg'),
        ])->assertRedirect('https://checkout.paystack.com/abc123');

        $row = DB::table('user_verifications')->where('user_id', $user->id)->first();
        $this->assertSame('submitted', $row->status);
        $this->assertSame('••••7K21', $row->id_number, 'only the last 4 characters are kept');
        $this->assertEquals(100000, DB::table('platform_fee_purchases')->where('fee_key', 'verify:' . $row->id)->value('amount_minor'));

        $this->confirm('verify:' . $row->id);
        $this->assertSame('pending', DB::table('user_verifications')->find($row->id)->status);

        $this->actingAs($admin)->get(route('admin.verifications'))->assertOk()->assertSee('Ngozi Okafor');
        $this->actingAs($admin)->get(route('admin.verifications.document', [$row->id, 'id']))->assertOk();
        $this->actingAs($admin)->post(route('admin.verifications.decide', $row->id), ['decision' => 'approve'])->assertSessionHasNoErrors();

        $this->assertTrue($user->fresh()->isVerified());
        Storage::disk('local')->assertMissing($row->id_document_path);
        Storage::disk('local')->assertMissing($row->selfie_path);

        $job = Job::forceCreate(['user_id' => $this->member(['account_type' => 'buyer'])->id, 'title' => 'Logo', 'description' => str_repeat('Need a logo. ', 3), 'status' => 'active', 'listing_origin' => 'native']);
        \App\Models\JobApplication::forceCreate(['job_id' => $job->id, 'user_id' => $user->id, 'cover_letter' => 'Hello there', 'status' => 'pending']);
        $this->actingAs($job->user)->get(route('jobs.show', $job))->assertSee('sk-verified', false);
    }

    public function test_a_rejected_member_can_retry_once_for_free_and_members_cannot_see_admin_review()
    {
        Storage::fake('local');
        $user = $this->member();
        $admin = User::factory()->create(['is_admin' => true]);
        $submit = fn () => $this->actingAs($user)->post(route('verified.submit'), [
            'id_type' => 'passport', 'id_last4' => 'A123', 'consent' => '1',
            'id_document' => UploadedFile::fake()->image('id.jpg'), 'selfie' => UploadedFile::fake()->image('selfie.jpg'),
        ]);

        $submit();
        $first = DB::table('user_verifications')->where('user_id', $user->id)->first();
        $this->confirm('verify:' . $first->id);
        $this->actingAs($user)->get(route('admin.verifications'))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.verifications.decide', $first->id), ['decision' => 'reject', 'reason' => 'Selfie is too blurry.']);

        $submit()->assertRedirect(route('verified.show'));
        $this->assertSame('pending', DB::table('user_verifications')->where('user_id', $user->id)->latest('id')->value('status'), 'retry needs no payment');
    }

    public function test_first_boost_is_free_then_paid_and_slots_run_out()
    {
        SystemSetting::set('free_boost_slots', 1);
        $starter = BoostPackage::forceCreate(['name' => 'Starter Boost', 'slug' => 'starter', 'duration_days' => 3, 'price' => 500, 'is_active' => true, 'position' => 1]);
        $owner = $this->member();
        $job = Job::forceCreate(['user_id' => $owner->id, 'title' => 'Logo design', 'description' => str_repeat('Need a logo. ', 3), 'status' => 'active', 'listing_origin' => 'native']);

        $this->actingAs($owner)->get(route('jobs.show', $job))->assertSee('Boost free for 3 days');
        $this->actingAs($owner)->post(route('boost.activate'), ['package_id' => $starter->id, 'target_type' => 'job', 'target_id' => $job->id])
            ->assertSessionHas('success');
        $this->assertTrue((bool) $job->fresh()->is_featured);
        $this->assertSame(0, DB::table('platform_fee_purchases')->count(), 'no payment for the free boost');

        // The only slot is used: the next member pays.
        $other = $this->member();
        $otherJob = Job::forceCreate(['user_id' => $other->id, 'title' => 'Website', 'description' => str_repeat('Need a site. ', 3), 'status' => 'active', 'listing_origin' => 'native']);
        $this->actingAs($other)->post(route('boost.activate'), ['package_id' => $starter->id, 'target_type' => 'job', 'target_id' => $otherJob->id])
            ->assertRedirect('https://checkout.paystack.com/abc123');
    }
}
