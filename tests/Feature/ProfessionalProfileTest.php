<?php

namespace Tests\Feature;

use App\Models\MarketplaceConversation;
use App\Models\ServiceProviderProfile;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** What clients need before reaching out: level, rate, place and a direct way to talk. */
class ProfessionalProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function member(array $attributes = []): User
    {
        $user = User::factory()->create(array_merge(['name' => 'Tola Bakare', 'account_type' => 'freelancer', 'onboarding_completed' => true, 'freelancer_profile_completed' => true, 'buyer_onboarding_completed' => true], $attributes));
        Wallet::updateOrCreate(['user_id' => $user->id], ['withdrawable_balance' => 0, 'promo_credit_balance' => 0, 'total_earned' => 0, 'total_spent' => 0, 'pending_balance' => 0, 'escrow_balance' => 0, 'is_activated' => true]);

        return $user->fresh();
    }

    protected function saveProfile(User $user): ServiceProviderProfile
    {
        $this->actingAs($user)->putJson(route('professional-services.update-profile'), [
            'professional_title' => 'Tailor and fashion designer', 'bio' => str_repeat('I make clothes that fit well. ', 3),
            'provider_kind' => 'artisan', 'is_available' => '1', 'region' => 'Lagos', 'city' => 'Ikorodu', 'works_remotely' => '0',
            'experience_level' => 'expert', 'years_experience' => '5+', 'rate_min' => 10000, 'rate_max' => 20000, 'rate_unit' => 'project',
            'whatsapp' => '0803 123 4567', 'public_email' => 'tola@example.com', 'skills' => json_encode(['Agbada', 'Senator wear']),
        ])->assertOk();

        return ServiceProviderProfile::where('user_id', $user->id)->firstOrFail();
    }

    public function test_profile_details_are_saved_and_shown_with_contact_for_members_only()
    {
        $tola = $this->member();
        $profile = $this->saveProfile($tola);

        $this->assertSame('artisan', $profile->provider_kind, 'provider type is saved');
        $this->assertSame('Ikorodu, Lagos', $profile->place());
        $this->assertSame('₦10,000 – ₦20,000 / project', $profile->rateLabel());

        $this->app['auth']->forgetGuards();
        $this->get(route('freelancers.show', $profile->slug))->assertOk()
            ->assertSee('Ikorodu, Lagos')->assertSee('Expert')->assertSee('5+ years')->assertSee('₦10,000 – ₦20,000 / project')
            ->assertSee('Agbada')->assertDontSee('wa.me/2348031234567')->assertSee('Sign in to see WhatsApp and email');

        $client = $this->member(['name' => 'Ada Obi', 'account_type' => 'buyer']);
        $this->actingAs($client)->get(route('freelancers.show', $profile->slug))->assertOk()
            ->assertSee('https://wa.me/2348031234567', false)->assertSee('mailto:tola@example.com', false);
    }

    public function test_artisans_are_found_by_state_and_trade()
    {
        $this->saveProfile($this->member());
        $this->app['auth']->forgetGuards();
        $this->get(route('artisans.index', ['country' => 'NG', 'state' => 'Lagos', 'search' => 'Agbada']))->assertOk()->assertSee('Tola Bakare')->assertSee('Plumber');
        $this->get(route('artisans.index', ['country' => 'NG', 'state' => 'Kano']))->assertOk()->assertDontSee('Tola Bakare');
    }

    public function test_admin_hides_a_profile_and_sees_support_and_errors()
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $profile = $this->saveProfile($this->member());

        $this->actingAs($admin)->get(route('admin.profiles'))->assertOk()->assertSee('Tola Bakare');
        $this->actingAs($admin)->post(route('admin.profiles.toggle', $profile))->assertSessionHas('success');
        $this->assertNotNull($profile->fresh()->hidden_at);
        auth()->logout();
        $this->get(route('freelancers.show', $profile->slug))->assertNotFound();
        $this->get(route('artisans.index', ['country' => 'NG']))->assertDontSee('Tola Bakare');

        $member = $this->member(['name' => 'Bola Ade', 'account_type' => 'buyer']);
        MarketplaceConversation::findOrCreate('support', $member->id, $member->id, $admin->id);
        $this->actingAs($admin)->get(route('admin.support-inbox'))->assertOk()->assertSee('Bola Ade');
        $this->actingAs($admin)->get(route('admin.errors'))->assertOk()->assertSee('Recent errors');
        $this->actingAs($member)->get(route('admin.profiles'))->assertForbidden();
    }
}
