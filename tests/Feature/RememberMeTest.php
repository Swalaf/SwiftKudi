<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class RememberMeTest extends TestCase
{
    use RefreshDatabase;

    protected function idleMember(): User
    {
        return User::factory()->create(['account_type' => 'buyer', 'onboarding_completed' => true]);
    }

    public function test_idle_members_who_chose_remember_me_stay_signed_in()
    {
        $user = $this->idleMember();

        $response = $this->actingAs($user)
            ->withSession(['last_activity_at' => now()->subHours(5)->timestamp])
            ->withUnencryptedCookie(Auth::guard()->getRecallerName(), 'remembered')
            ->get('/dashboard');

        $this->assertNotEquals(route('login'), $response->headers->get('Location'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_idle_members_without_remember_me_are_signed_out()
    {
        $this->actingAs($this->idleMember())
            ->withSession(['last_activity_at' => now()->subHours(5)->timestamp])
            ->get('/dashboard')
            ->assertRedirect(route('login'));
    }
}
