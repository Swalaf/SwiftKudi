<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Stale-token logins recover instead of showing "CSRF token mismatch"; emails look trustworthy. */
class LoginAndEmailTrustTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_stale_token_gives_a_fresh_one_or_goes_back_to_the_form(): void
    {
        Route::middleware('web')->post('/_test/stale', fn () => abort(419, 'CSRF token mismatch.'));

        $this->postJson('/_test/stale')->assertStatus(419)
            ->assertJsonPath('message', 'This page had been open a while. Please press the button again.')
            ->assertJsonStructure(['csrf_token']);

        $this->from('/login')->post('/_test/stale', ['email' => 'ada@example.test', 'password' => 'secret'])
            ->assertRedirect('/login')
            ->assertSessionHas('status')
            ->assertSessionHasInput('email', 'ada@example.test')
            ->assertSessionMissing('_old_input.password');

        // A login form posts to its own address: it must go back to that form, not the homepage.
        $this->from('/_test/stale')->post('/_test/stale', ['email' => 'ada@example.test'])->assertRedirect('/_test/stale');
    }

    public function test_pages_can_fetch_a_fresh_token(): void
    {
        $this->getJson(route('csrf.token'))->assertOk()->assertJsonStructure(['token'])->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_verification_email_has_a_real_subject_and_text_even_when_settings_are_blank(): void
    {
        \App\Models\SystemSetting::set('notif_email_verify_subject', '');
        \App\Models\SystemSetting::set('notif_email_verify_body', '');
        $user = User::factory()->create(['name' => 'Ada Okafor', 'email_verified_at' => null]);

        $mail = (new VerifyEmailNotification)->toMail($user);
        $this->assertSame('Confirm your SwiftKudi email', $mail->subject);
        $this->assertSame('Hi Ada,', $mail->greeting);
        $this->assertNotEmpty($mail->introLines);
        $this->assertSame('Confirm my email', $mail->actionText);
    }

    public function test_password_reset_email_is_clearly_from_swiftkudi(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $user->sendPasswordResetNotification('token-123');

        Notification::assertSentTo($user, ResetPasswordNotification::class, function ($n) use ($user) {
            return $n->toMail($user)->subject === 'Reset your SwiftKudi password';
        });
    }

    public function test_onboarding_reminder_is_not_sent_on_day_one_or_more_than_weekly(): void
    {
        Notification::fake();
        $service = app(\App\Services\AccountTypeService::class);
        $before = \Illuminate\Support\Facades\DB::table('email_delivery_logs')->count();

        $new = User::factory()->create(['account_type' => null, 'created_at' => now()->subHours(2)]);
        $service->sendOnboardingReminder($new);

        $older = User::factory()->create(['account_type' => null, 'created_at' => now()->subDays(3)]);
        $service->sendOnboardingReminder($older);
        $service->sendOnboardingReminder($older); // a second login the same week

        $this->assertSame(1, \App\Models\Notification::where('title', 'Complete Your Onboarding')->count(), 'only the older member, once');
    }

    public function test_job_pages_carry_what_google_job_search_requires(): void
    {
        $owner = User::factory()->create(['name' => 'Ikeja Retail Ltd']);
        $local = \App\Models\Job::forceCreate(['user_id' => $owner->id, 'title' => 'Shop assistant', 'description' => str_repeat('Serve customers well. ', 4), 'status' => 'active',
            'listing_origin' => 'native', 'delivery_mode' => 'local', 'location' => 'Ikeja', 'country_code' => 'NG', 'published_at' => now(), 'budget_min' => 60000, 'budget_max' => 80000]);
        $remote = \App\Models\Job::forceCreate(['user_id' => $owner->id, 'title' => 'Remote writer', 'description' => str_repeat('Write articles. ', 4), 'status' => 'active',
            'listing_origin' => 'native', 'delivery_mode' => 'remote', 'country_code' => 'NG', 'published_at' => now()]);

        $schema = function ($job) {
            preg_match('#<script type="application/ld\+json">(\{"@context":"https://schema.org","@type":"JobPosting".*?)</script>#s', $this->get(route('jobs.show', $job))->getContent(), $m);
            return json_decode($m[1] ?? '{}', true);
        };

        $a = $schema($local);
        $this->assertSame('Ikeja Retail Ltd', $a['hiringOrganization']['name']);
        $this->assertSame('NG', $a['jobLocation']['address']['addressCountry']);
        $this->assertSame('NGN', $a['baseSalary']['currency']);
        $this->assertArrayHasKey('validThrough', $a);
        $this->assertArrayNotHasKey('unitText', $a['baseSalary']['value']);

        $b = $schema($remote);
        $this->assertSame('TELECOMMUTE', $b['jobLocationType']);
        $this->assertSame('NG', $b['applicantLocationRequirements'][0]['name']);
    }
}
