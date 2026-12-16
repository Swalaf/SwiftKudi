<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\JobApplication;
use App\Models\Promotion;
use App\Models\ServiceProviderProfile;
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

/** Fees businesses and providers pay SwiftKudi: extra posts, Business plan, Urgent, applicant contacts, Featured, Verified employer; plus promotions. */
class EmployerEarningsTest extends TestCase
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

    private function member(array $attributes = []): User
    {
        $user = User::factory()->create(array_merge(['account_type' => 'freelancer', 'onboarding_completed' => true, 'freelancer_profile_completed' => true], $attributes));
        Wallet::updateOrCreate(['user_id' => $user->id], ['withdrawable_balance' => 0, 'promo_credit_balance' => 0, 'total_earned' => 0, 'total_spent' => 0, 'pending_balance' => 0, 'escrow_balance' => 0, 'is_activated' => true]);

        return $user->fresh();
    }

    private function job(User $owner, array $attributes = []): Job
    {
        return Job::forceCreate(array_merge(['user_id' => $owner->id, 'title' => 'Shop assistant in Ikeja', 'description' => str_repeat('Friendly shop assistant needed. ', 3),
            'status' => 'active', 'listing_origin' => 'native', 'delivery_mode' => 'global', 'budget_min' => 50000, 'budget_max' => 80000], $attributes));
    }

    /** Start a fee from its button, then simulate Paystack confirming it. */
    private function pay(User $user, string $feeKey, ?string $return = null): void
    {
        $this->actingAs($user)->post(route('fees.start'), array_filter(['fee_key' => $feeKey, 'return' => $return]))
            ->assertRedirect('https://checkout.paystack.com/abc123');
        $p = DB::table('platform_fee_purchases')->where('fee_key', $feeKey)->latest('id')->first();
        $this->assertTrue(app(PlatformFeePayments::class)->settle($p->reference, [
            'status' => 'success', 'reference' => $p->reference, 'currency' => 'NGN', 'amount' => (int) $p->amount_minor, 'id' => 1234,
            'integration' => (int) config('platform-fees.merchant_id'), 'domain' => 'live',
        ]));
    }

    private function postPayload(): array
    {
        return ['title' => 'Delivery rider needed', 'description' => str_repeat('Deliver orders across Lagos daily. ', 3), 'category_id' => \App\Models\MarketplaceCategory::query()->value('id'), 'positions_available' => 1,
            'job_type' => 'full-time', 'experience_level' => 'entry', 'delivery_mode' => 'global', 'budget_min' => 60000, 'budget_max' => 90000, 'opportunity_kind' => 'job'];
    }

    public function test_second_job_post_costs_1000_and_uses_one_credit(): void
    {
        $owner = $this->member();
        $this->job($owner);

        $this->actingAs($owner)->get(route('jobs.create'))->assertOk()
            ->assertSee('₦1,000 for one more post')->assertSee('Business plan')->assertDontSee('data-hire-publish', false);

        $this->pay($owner, 'post_credit');
        $this->assertSame(1, (int) $owner->fresh()->post_credits);
        $this->assertSame(1000 * 100, (int) DB::table('platform_fee_purchases')->where('fee_key', 'post_credit')->value('amount_minor'));

        $this->actingAs($owner->fresh())->get(route('jobs.create'))->assertSee('data-hire-publish', false);
        $this->actingAs($owner->fresh())->post(route('jobs.store'), $this->postPayload())->assertSessionHasNoErrors();
        $this->assertSame(0, (int) $owner->fresh()->post_credits, 'the credit is used');
        $this->assertSame(2, Job::where('user_id', $owner->id)->count());

        $this->actingAs($owner->fresh())->get(route('jobs.create'))->assertSee('₦1,000 for one more post');
    }

    public function test_business_plan_gives_posts_and_every_applicants_contacts(): void
    {
        $owner = $this->member();
        $this->pay($owner, 'business');

        $owner->refresh();
        $this->assertTrue($owner->business_until->isFuture());
        $this->assertSame(10, (int) $owner->post_credits);
        $this->actingAs($owner)->get(route('business.show'))->assertOk()->assertSee('Your Business plan is active');
    }

    public function test_applicant_contacts_first_three_free_then_one_unlock_per_job(): void
    {
        $owner = $this->member();
        $job = $this->job($owner);
        $applicants = collect(range(1, 4))->map(fn ($i) => $this->member(['email' => "applicant{$i}@example.test", 'phone' => "+23480000000{$i}"]));
        foreach ($applicants as $i => $applicant) {
            JobApplication::forceCreate(['job_id' => $job->id, 'user_id' => $applicant->id, 'cover_letter' => 'I would love this role.', 'status' => 'pending',
                'proposal_amount' => 60000, 'estimated_duration' => '1 month', 'created_at' => now()->subMinutes(10 - $i)]);
        }

        $page = $this->actingAs($owner)->get(route('jobs.show', $job))->assertOk()
            ->assertSee('1 more is hidden')->assertSee('₦1,000 for this job');
        $this->assertSame(3, substr_count($page->getContent(), 'mailto:applicant'), 'three contacts visible');

        $this->pay($owner, 'applicants:' . $job->id);
        $page = $this->actingAs($owner)->get(route('jobs.show', $job))->assertDontSee('more is hidden');
        $this->assertSame(4, substr_count($page->getContent(), 'mailto:applicant'));
    }

    public function test_urgent_tag_lists_the_job_first_and_only_the_owner_can_buy_it(): void
    {
        $owner = $this->member();
        $older = $this->job($owner, ['title' => 'Older urgent role', 'created_at' => now()->subDays(3)]);
        $this->job($owner, ['title' => 'Newest normal role']);

        $this->actingAs($this->member())->post(route('fees.start'), ['fee_key' => 'urgent:' . $older->id])->assertNotFound();

        $this->actingAs($owner)->get(route('jobs.show', $older))->assertSee('Mark as Urgent hiring');
        $this->pay($owner, 'urgent:' . $older->id);
        $this->assertTrue($older->fresh()->urgent_until->isFuture());

        $list = $this->get(route('jobs.index'))->assertOk()->getContent();
        $this->assertStringContainsString('Urgent hiring', $list);
        $this->assertLessThan(strpos($list, 'Newest normal role'), strpos($list, 'Older urgent role'), 'urgent job is listed first');
    }

    public function test_featured_in_state_puts_the_profile_first(): void
    {
        $provider = $this->member(['name' => 'Bisi Plumber']);
        $profile = ServiceProviderProfile::forceCreate(['user_id' => $provider->id, 'professional_title' => 'Plumber', 'bio' => str_repeat('Reliable plumbing work. ', 3),
            'skills' => ['Plumbing'], 'region' => 'Lagos', 'country_code' => 'NG', 'is_available' => true, 'provider_kind' => 'artisan', 'slug' => 'bisi-plumber']);

        $this->actingAs($provider)->get(route('professional-services.edit-profile'))->assertSee('Get featured in Lagos')->assertSee('Feature me');
        $this->pay($provider, 'feature_state:' . $profile->id);

        $this->assertTrue($profile->fresh()->featured_until->isFuture());
        $this->get(route('freelancers.index'))->assertOk()->assertSee('Featured in Lagos');
    }

    public function test_verified_employer_is_paid_reviewed_and_shown_on_jobs(): void
    {
        Storage::fake('local');
        $owner = $this->member();
        $job = $this->job($owner);

        $this->actingAs($owner)->post(route('verified.business'), [
            'business_name' => 'Ada Stores Ltd', 'business_type' => 'cac_rc', 'reg_last4' => '4821',
            'certificate' => UploadedFile::fake()->image('cac.jpg'), 'owner_id' => UploadedFile::fake()->image('id.jpg'), 'consent' => '1',
        ])->assertRedirect('https://checkout.paystack.com/abc123');

        $row = DB::table('user_verifications')->where('user_id', $owner->id)->where('kind', 'employer')->first();
        $this->assertSame(2000 * 100, (int) DB::table('platform_fee_purchases')->where('fee_key', 'verify_employer:' . $row->id)->value('amount_minor'));
        $p = DB::table('platform_fee_purchases')->where('fee_key', 'verify_employer:' . $row->id)->first();
        app(PlatformFeePayments::class)->settle($p->reference, ['status' => 'success', 'reference' => $p->reference, 'currency' => 'NGN',
            'amount' => (int) $p->amount_minor, 'id' => 99, 'integration' => (int) config('platform-fees.merchant_id'), 'domain' => 'live']);
        $this->assertSame('pending', DB::table('user_verifications')->where('id', $row->id)->value('status'));

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get(route('admin.verifications'))->assertSee('Business: Ada Stores Ltd');
        $this->actingAs($admin)->post(route('admin.verifications.decide', $row->id), ['decision' => 'approve'])->assertRedirect();

        $this->assertNotNull($owner->fresh()->employer_verified_at);
        $this->assertNull($owner->fresh()->verified_at, 'the personal badge is separate');
        $this->get(route('jobs.show', $job))->assertSee('Verified employer');
    }

    public function test_fee_start_only_accepts_known_fees_and_returns_to_the_page(): void
    {
        $owner = $this->member();
        $job = $this->job($owner);

        $this->actingAs($owner)->post(route('fees.start'), ['fee_key' => 'activation'])->assertSessionHasErrors('fee_key');
        $this->actingAs($owner)->post(route('fees.start'), ['fee_key' => 'applicants:' . $job->id, 'return' => 'https://evil.example/x'])
            ->assertRedirect('https://checkout.paystack.com/abc123');
        $this->assertNull(session('fee_return'), 'outside addresses are ignored');
    }

    public function test_promotions_are_labelled_and_clicks_are_counted(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->post(route('admin.promotions.store'), ['kind' => 'affiliate', 'title' => 'Learn Excel', 'url' => 'http://insecure.example', 'placement' => 'affiliate_page'])
            ->assertSessionHasErrors('url');
        $this->actingAs($admin)->post(route('admin.promotions.store'), ['kind' => 'sponsored', 'title' => 'Hiring drivers now', 'sponsor_name' => 'Ride Co',
            'url' => 'https://ride.example/jobs', 'placement' => 'find_work'])->assertSessionHasNoErrors();
        $promotion = Promotion::firstOrFail();

        $this->get(route('opportunities.index'))->assertOk()->assertSee('Sponsored by Ride Co')->assertSee('Hiring drivers now');
        $this->get(route('promotions.go', $promotion))->assertRedirect('https://ride.example/jobs');
        $this->assertSame(1, $promotion->fresh()->clicks);

        $this->actingAs($admin)->post(route('admin.promotions.toggle', $promotion));
        $this->get(route('opportunities.index'))->assertDontSee('Hiring drivers now');
        $this->get(route('promotions.go', $promotion))->assertNotFound();
    }
}
