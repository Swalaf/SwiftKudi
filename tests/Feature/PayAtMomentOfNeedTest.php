<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\JobApplication;
use App\Models\MarketplaceConversation;
use App\Models\ProfessionalService;
use App\Models\ProfessionalServiceOrder;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** One free try of each action a month, then a one-tap ₦200 week Pass on the button the member pressed. */
class PayAtMomentOfNeedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['platform-fees.only' => true]);
        SystemSetting::set('platform_fee_paystack_secret_key', 'sk_test_swiftmynd', 'payment', 'encrypted');
        Http::fake([
            'api.paystack.co/transaction/initialize' => fn ($request) => Http::response(['status' => true, 'data' => [
                'authorization_url' => 'https://checkout.paystack.com/abc123', 'reference' => $request['reference'],
            ]]),
            'api.paystack.co/transaction/verify/*' => function ($request) {
                $p = DB::table('platform_fee_purchases')->latest('id')->first();

                return Http::response(['status' => true, 'data' => ['status' => 'success', 'reference' => $p->reference, 'currency' => 'NGN',
                    'amount' => (int) $p->amount_minor, 'id' => 4242, 'integration' => (int) config('platform-fees.merchant_id'), 'domain' => 'live']]);
            },
        ]);
    }

    private function member(): User
    {
        $user = User::factory()->create(['account_type' => 'freelancer', 'onboarding_completed' => true, 'freelancer_profile_completed' => true]);
        Wallet::updateOrCreate(['user_id' => $user->id], ['withdrawable_balance' => 0, 'promo_credit_balance' => 0, 'total_earned' => 0, 'total_spent' => 0, 'pending_balance' => 0, 'escrow_balance' => 0, 'is_activated' => true]);

        return $user->fresh();
    }

    private function job(): Job
    {
        return Job::forceCreate(['user_id' => User::factory()->create()->id, 'title' => 'Logo design for a bakery', 'description' => str_repeat('Need a clean logo. ', 4),
            'status' => 'active', 'listing_origin' => 'native', 'delivery_mode' => 'global', 'budget_min' => 10000, 'budget_max' => 20000]);
    }

    private function service(User $owner): ProfessionalService
    {
        return ProfessionalService::forceCreate(['user_id' => $owner->id, 'title' => 'Logo and brand design', 'slug' => 'logo-' . $owner->id, 'description' => str_repeat('Quality work. ', 10),
            'status' => 'active', 'listing_origin' => 'native', 'delivery_days' => 3, 'price' => 25000, 'delivery_mode' => 'global', 'provider_kind' => 'professional']);
    }

    public function test_first_application_is_free_then_the_button_becomes_a_200_naira_unlock(): void
    {
        $user = $this->member();
        $job = $this->job();

        $this->actingAs($user)->get(route('jobs.show', $job))->assertOk()
            ->assertSee('Submit proposal')->assertSee('This is your free application for ' . now()->format('F'));

        JobApplication::forceCreate(['job_id' => $this->job()->id, 'user_id' => $user->id, 'cover_letter' => 'Earlier proposal text', 'status' => 'pending']);

        $this->actingAs($user)->get(route('jobs.show', $job))->assertOk()
            ->assertDontSee('Submit proposal')
            ->assertSee('Apply to this job')
            ->assertSee('Unlock 7 days for ₦200');
    }

    public function test_paying_returns_the_member_to_the_job_they_were_applying_to(): void
    {
        $user = $this->member();
        $job = $this->job();
        $page = route('jobs.show', $job);

        $this->actingAs($user)->post(route('pass.purchase'), ['plan' => 'week', 'return' => $page])
            ->assertRedirect('https://checkout.paystack.com/abc123');
        $purchase = DB::table('platform_fee_purchases')->latest('id')->first();
        $this->assertSame('pass_week', $purchase->fee_key);
        $this->assertSame(20000, (int) $purchase->amount_minor, '₦200');

        $this->actingAs($user)->get(route('platform-fees.callback', ['reference' => $purchase->reference]))
            ->assertRedirect($page)->assertSessionHas('success');
        $this->assertTrue($user->fresh()->pass_expires_at->between(now()->addDays(6), now()->addDays(8)));

        $this->actingAs($user->fresh())->get($page)->assertSee('Submit proposal');
    }

    public function test_a_return_address_on_another_site_is_ignored(): void
    {
        $user = $this->member();
        $this->actingAs($user)->post(route('pass.purchase'), ['plan' => 'week', 'return' => 'https://evil.example/steal']);
        $purchase = DB::table('platform_fee_purchases')->latest('id')->first();

        $this->actingAs($user)->get(route('platform-fees.callback', ['reference' => $purchase->reference]))->assertRedirect(route('pass.show'));
    }

    public function test_contact_provider_is_free_once_a_month_then_offers_the_unlock(): void
    {
        $user = $this->member();
        $first = $this->service(User::factory()->create());
        $second = $this->service(User::factory()->create());

        $this->actingAs($user)->get(route('professional-services.show', $first))->assertSee('Contact provider');
        $this->actingAs($user)->get(route('direct-deal', ['service', $first->id]))->assertOk()->assertDontSee('Unlock 7 days');

        $this->actingAs($user)->get(route('direct-deal', ['service', $second->id]))->assertOk()
            ->assertSee('Contact this provider')->assertSee('Unlock 7 days for ₦200');

        // Going back to the provider already reached stays free.
        $this->actingAs($user)->get(route('direct-deal', ['service', $first->id]))->assertOk()->assertDontSee('Unlock 7 days');
        $this->assertSame(1, app(\App\Services\SwiftKudiPass::class)->used($user, 'contact'));
    }

    public function test_imported_job_contacts_count_as_the_free_application(): void
    {
        $user = $this->member();
        $pass = app(\App\Services\SwiftKudiPass::class);

        $this->assertTrue($pass->mayReach($user, 'job', 501));
        $pass->recordReach($user, 'job', 501);
        $pass->recordReach($user, 'job', 501); // the same listing is only counted once

        $this->assertSame(1, $pass->used($user, 'apply'));
        $this->assertTrue($pass->mayReach($user, 'job', 501), 'going back is free');
        $this->assertFalse($pass->mayReach($user, 'job', 502));
        $this->assertTrue($pass->mayReach($user, 'service', 77), 'contacting a provider is a separate free try');

        $user->forceFill(['pass_expires_at' => now()->addDays(7)])->save();
        $this->assertTrue($pass->mayReach($user->fresh(), 'job', 502));
    }

    public function test_open_chat_cannot_be_used_to_skip_the_limit(): void
    {
        $user = $this->member();
        $provider = User::factory()->create();
        $service = $this->service($provider);
        MarketplaceConversation::create(['type' => 'professional_service', 'reference_id' => 0, 'buyer_id' => $user->id, 'seller_id' => User::factory()->create()->id, 'status' => 'active']);

        $this->actingAs($user)->get(route('chat.open', ['type' => 'professional_service', 'referenceId' => $service->id, 'participantId' => $provider->id]))
            ->assertRedirect();
        $this->assertFalse(MarketplaceConversation::where('buyer_id', $user->id)->where('seller_id', $provider->id)->exists());

        $this->actingAs($user)->postJson(route('chat.start'), ['type' => 'professional_service', 'reference_id' => $service->id, 'seller_id' => $provider->id])
            ->assertStatus(402);
    }

    public function test_sellers_and_paying_customers_always_chat_free(): void
    {
        $seller = $this->member();
        $customer = $this->member();
        $service = $this->service($seller);
        foreach ([$seller, $customer] as $u) {
            MarketplaceConversation::create(['type' => 'professional_service', 'reference_id' => 0, 'buyer_id' => $u->id, 'seller_id' => User::factory()->create()->id, 'status' => 'active']);
        }
        ProfessionalServiceOrder::forceCreate(['service_id' => $service->id, 'buyer_id' => $customer->id, 'seller_id' => $seller->id, 'service_price' => 25000, 'total_amount' => 25000, 'status' => 'pending']);

        // The seller writes to their customer about their own service.
        $this->actingAs($seller)->get(route('chat.open', ['type' => 'professional_service', 'referenceId' => $service->id, 'participantId' => $customer->id]))
            ->assertRedirect();
        $this->assertTrue(MarketplaceConversation::between('professional_service', $service->id, $seller->id, $customer->id) !== null);

        // A customer with an order talks to the provider about it.
        $other = $this->member();
        $otherService = $this->service($other);
        MarketplaceConversation::create(['type' => 'professional_service', 'reference_id' => 0, 'buyer_id' => $customer->id, 'seller_id' => User::factory()->create()->id, 'status' => 'active']);
        ProfessionalServiceOrder::forceCreate(['service_id' => $otherService->id, 'buyer_id' => $customer->id, 'seller_id' => $other->id, 'service_price' => 25000, 'total_amount' => 25000, 'status' => 'pending']);
        $this->assertTrue(app(\App\Services\SwiftKudiPass::class)->mayContact($customer, 'professional_service', $otherService->id, $other->id));
    }

    public function test_a_blocked_message_never_reaches_the_provider(): void
    {
        $user = $this->member();
        $provider = User::factory()->create();
        MarketplaceConversation::create(['type' => 'professional_service', 'reference_id' => 0, 'buyer_id' => $user->id, 'seller_id' => User::factory()->create()->id, 'status' => 'active']);
        $before = DB::table('user_notifications')->where('user_id', $provider->id)->count();

        $this->actingAs($user)->postJson(route('professional-services.contact'), ['recipient_id' => $provider->id, 'subject' => 'Logo request', 'message' => 'Can you design a logo this week?'])
            ->assertStatus(402);

        $this->assertSame($before, DB::table('user_notifications')->where('user_id', $provider->id)->count());
        $this->assertFalse(MarketplaceConversation::where('seller_id', $provider->id)->exists());
    }

    public function test_second_job_post_shows_the_unlock_instead_of_the_form(): void
    {
        $owner = $this->member();
        Job::forceCreate(['user_id' => $owner->id, 'title' => 'Earlier post', 'description' => str_repeat('Earlier. ', 4), 'status' => 'active', 'listing_origin' => 'native']);

        $this->actingAs($owner)->get(route('jobs.create'))->assertOk()
            ->assertSee('₦1,000 for one more post')->assertDontSee('data-hire-publish', false);
    }

    public function test_support_and_applicant_chats_do_not_use_the_free_conversation(): void
    {
        $user = $this->member();
        foreach (['support', 'job'] as $type) {
            MarketplaceConversation::create(['type' => $type, 'reference_id' => $user->id, 'buyer_id' => $user->id, 'seller_id' => User::factory()->create()->id, 'status' => 'active']);
        }

        $pass = app(\App\Services\SwiftKudiPass::class);
        $this->assertSame(0, $pass->used($user, 'contact'));
        $this->assertTrue($pass->allows($user, 'contact'));
    }
}
