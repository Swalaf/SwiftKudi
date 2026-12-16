<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class GoogleSignInTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.google.client_id' => 'test-client.apps.googleusercontent.com',
            'services.google.client_secret' => 'test-secret',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
            'services.google.enabled' => true,
        ]);
    }

    protected function claims(array $overrides = []): array
    {
        return array_merge([
            'aud' => 'test-client.apps.googleusercontent.com',
            'iss' => 'https://accounts.google.com',
            'exp' => (string) (time() + 600),
            'email' => 'ngozi@example.com',
            'email_verified' => 'true',
            'sub' => '1234567890',
            'name' => 'Ngozi Eze',
        ], $overrides);
    }

    public function test_sign_in_settings_are_not_overwritten_by_the_search_keys()
    {
        // Load the real config file, not the test overrides.
        $services = require config_path('services.php');

        $this->assertArrayHasKey('client_id', $services['google']);
        $this->assertArrayHasKey('enabled', $services['google']);
        $this->assertArrayHasKey('search_api_key', $services['google']);
    }

    public function test_redirect_goes_to_google_when_configured()
    {
        $this->get('/auth/google')->assertRedirect()->assertRedirectContains('accounts.google.com');
    }

    public function test_one_tap_rejects_a_forged_token_google_does_not_accept()
    {
        Http::fake(['oauth2.googleapis.com/*' => Http::response(['error' => 'invalid_token'], 400)]);
        $victim = User::factory()->create(['email' => 'ngozi@example.com']);

        // Unsigned token claiming the victim's email.
        $forged = 'eyJhbGciOiJub25lIn0.' . rtrim(strtr(base64_encode(json_encode($this->claims())), '+/', '-_'), '=') . '.';
        $this->postJson('/auth/google/one-tap', ['credential' => $forged])->assertStatus(400);

        $this->assertGuest();
        $this->assertNull($victim->fresh()->google_id);
    }

    public function test_one_tap_rejects_tokens_for_another_app_or_unverified_email()
    {
        Http::fake(['oauth2.googleapis.com/*' => Http::sequence()
            ->push($this->claims(['aud' => 'someone-elses-app']), 200)
            ->push($this->claims(['email_verified' => 'false']), 200)
            ->push($this->claims(['exp' => (string) (time() - 5)]), 200)]);

        foreach (range(1, 3) as $i) {
            $this->postJson('/auth/google/one-tap', ['credential' => 'a.b.c'])->assertStatus(400);
        }
        $this->assertGuest();
    }

    public function test_one_tap_with_a_valid_token_signs_in_and_creates_the_account()
    {
        Http::fake(['oauth2.googleapis.com/*' => Http::response($this->claims(), 200)]);

        $this->postJson('/auth/google/one-tap', ['credential' => 'a.b.c'])
            ->assertOk()->assertJson(['success' => true, 'redirect' => route('dashboard')]);

        $user = User::where('email', 'ngozi@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('1234567890', $user->google_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotNull($user->wallet);
    }

    public function test_suspended_members_cannot_get_in_through_google()
    {
        Http::fake(['oauth2.googleapis.com/*' => Http::response($this->claims(), 200)]);
        User::factory()->create(['email' => 'ngozi@example.com', 'is_suspended' => true]);

        $this->postJson('/auth/google/one-tap', ['credential' => 'a.b.c'])->assertStatus(403);
        $this->assertGuest();
    }

    public function test_admins_are_sent_to_the_admin_login_instead()
    {
        Http::fake(['oauth2.googleapis.com/*' => Http::response($this->claims(), 200)]);
        User::factory()->create(['email' => 'ngozi@example.com', 'is_admin' => true]);

        $this->postJson('/auth/google/one-tap', ['credential' => 'a.b.c'])
            ->assertJson(['success' => false, 'redirect' => route('admin.login')]);
        $this->assertGuest();
    }

    public function test_oauth_callback_signs_in_verified_google_users_only()
    {
        $verified = (new SocialiteUser())->setRaw(['email_verified' => true])->map([
            'id' => '555', 'name' => 'Tunde Bello', 'email' => 'tunde@example.com', 'avatar' => null,
        ]);
        Socialite::shouldReceive('driver->user')->once()->andReturn($verified);

        $this->get('/auth/google/callback?code=abc&state=xyz')->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs(User::where('email', 'tunde@example.com')->firstOrFail());

        auth()->logout();
        $unverified = (new SocialiteUser())->setRaw(['email_verified' => false])->map([
            'id' => '556', 'name' => 'X', 'email' => 'x@example.com', 'avatar' => null,
        ]);
        Socialite::shouldReceive('driver->user')->once()->andReturn($unverified);

        $this->get('/auth/google/callback?code=abc&state=xyz')->assertRedirect(route('login'));
        $this->assertDatabaseMissing('users', ['email' => 'x@example.com']);
    }

    public function test_cancelled_google_consent_returns_to_login()
    {
        $this->get('/auth/google/callback?error=access_denied')->assertRedirect(route('login'));
    }
}
