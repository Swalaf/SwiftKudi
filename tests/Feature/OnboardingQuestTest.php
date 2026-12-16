<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnboardingQuestTest extends TestCase
{
    use RefreshDatabase;

    protected function newcomer(): User
    {
        return User::factory()->create(['account_type' => null, 'onboarding_completed' => false, 'experience_points' => 0, 'level' => 1]);
    }

    public function test_the_quest_shows_friendly_paths_and_trades()
    {
        $this->actingAs($this->newcomer())->get(route('onboarding.select'))->assertOk()
            ->assertSee('I fix, make or do things')
            ->assertSee('Tailor / Fashion designer')
            ->assertSee('Tech &amp; IT', false)
            ->assertSee('Software engineer')
            ->assertSee('Data analyst')
            ->assertSee('Lagos');
    }

    public function test_an_artisan_signs_up_with_trade_and_area_and_earns_welcome_xp()
    {
        $user = $this->newcomer();

        $this->actingAs($user)->post(route('onboarding.select.post'), [
            'path' => 'artisan', 'trade' => 'Tailor / Fashion designer', 'country' => 'NG', 'state' => 'Lagos', 'city' => 'Ikeja',
        ])->assertRedirect()->assertSessionHas('xp_gain');

        $user->refresh();
        $this->assertSame('freelancer', $user->account_type);
        $this->assertSame('artisan', $user->provider_kind);
        $this->assertSame('Tailor / Fashion designer', $user->primary_trade);
        $this->assertSame('Lagos', $user->state);
        $this->assertSame(50, (int) $user->experience_points);

        $this->actingAs($user)->get(route('professional-services.create'))->assertOk()->assertSee('Tailor / Fashion designer in Ikeja');
    }

    public function test_a_custom_trade_wins_and_finishing_setup_steps_earns_more_xp()
    {
        $user = $this->newcomer();
        $this->actingAs($user)->post(route('onboarding.select.post'), ['path' => 'artisan', 'trade' => 'Tiler', 'trade_other' => 'Ankara bag maker', 'country' => 'NG']);
        $user->refresh();
        $this->assertSame('Ankara bag maker', $user->primary_trade);

        $user->update(['freelancer_profile_completed' => true]);
        $this->assertSame(90, (int) $user->fresh()->experience_points);
    }

    public function test_choosing_a_path_is_required()
    {
        $this->actingAs($this->newcomer())->post(route('onboarding.select.post'), ['country' => 'NG'])
            ->assertSessionHasErrors(['account_type' => 'Pick what brings you to SwiftKudi.']);
    }
}
