<?php

namespace Tests\Feature;

use App\Models\ServiceProviderProfile;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** A visitor who picks someone to hire signs up and lands back on that person, ready to message. */
class HireSignupFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_hirer_signs_up_skips_onboarding_and_returns_to_the_provider()
    {
        SystemSetting::set('email_verification_required', 'true', 'general', 'boolean');
        $provider = User::factory()->create(['name' => 'Chidi Eze', 'account_type' => 'freelancer', 'onboarding_completed' => true]);
        ServiceProviderProfile::forceCreate(['user_id' => $provider->id, 'is_available' => true, 'provider_kind' => 'artisan', 'slug' => 'chidi-eze', 'professional_title' => 'Electrician', 'bio' => 'Wiring, solar and inverter installs for homes and shops.', 'skills' => json_encode(['Wiring']), 'region' => 'Lagos']);
        $profileUrl = route('freelancers.show', 'chidi-eze', false);

        $page = $this->get($profileUrl)->assertOk()->getContent();
        preg_match('/href="([^"]*\/register\?[^"]*intent=hire[^"]*)"/', $page, $m);
        $this->assertNotEmpty($m, 'guest sees a sign-up link that remembers the hire');
        $this->get(html_entity_decode($m[1]))->assertOk();

        $this->post('/register', ['name' => 'Ada Obi', 'email' => 'ada@example.com', 'password' => 'Secret-pass-123', 'password_confirmation' => 'Secret-pass-123', 'terms' => '1'])
            ->assertRedirect(url($profileUrl) . '#take-action');

        $ada = User::where('email', 'ada@example.com')->firstOrFail();
        $this->assertSame('buyer', $ada->account_type);
        $this->assertTrue((bool) $ada->onboarding_completed, 'a hirer is not asked to choose an account type');

        if (SystemSetting::isEmailVerificationRequired() && !$ada->hasVerifiedEmail()) {
            $this->actingAs($ada)->get($profileUrl)->assertOk()->assertSee('confirm your email')->assertDontSee('onclick="showContactModal()"', false);
            $verify = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $ada->id, 'hash' => sha1($ada->email)]);
            $this->flushSession();
            $this->actingAs($ada)->get($verify)->assertRedirect(url($profileUrl) . '#take-action');
        }

        $this->actingAs($ada->fresh())->get($profileUrl)->assertOk()->assertSee("onclick=\"showContactModal()\"", false)->assertDontSee("confirm your email");
    }
}
