<?php

namespace Tests\Feature;

use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SoftSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_task_creators_can_look_around_and_get_a_reminder()
    {
        $user = User::factory()->create(['account_type' => 'task_creator', 'first_task_created' => false]);

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('Create your first task to complete your account setup.');
    }

    public function test_new_freelancers_reach_their_dashboard_before_finishing_the_profile()
    {
        $user = User::factory()->create(['account_type' => 'freelancer', 'freelancer_profile_completed' => false]);

        $this->actingAs($user)->get('/referrals')->assertOk()->assertSee('Do it now');
    }

    public function test_owner_can_switch_back_to_hard_setup_steps()
    {
        SystemSetting::set('onboarding_gate_mode', 'hard');
        $user = User::factory()->create(['account_type' => 'task_creator', 'first_task_created' => false]);

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('tasks.create.new'));
    }
}
