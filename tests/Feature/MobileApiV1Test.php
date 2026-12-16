<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** /api/v1 for the mobile app: tokens, the same Pass rules as the website, and no contact leaks. */
class MobileApiV1Test extends TestCase
{
    use RefreshDatabase;

    private function job(array $attributes = []): Job
    {
        return Job::forceCreate(array_merge(['user_id' => User::factory()->create()->id, 'title' => 'Shop assistant in Ikeja',
            'description' => str_repeat('Friendly shop assistant needed. ', 3), 'status' => 'active', 'listing_origin' => 'native',
            'delivery_mode' => 'global', 'budget_min' => 50000, 'budget_max' => 80000], $attributes));
    }

    private function importedJobWithContact(string $title = 'Copywriter'): Job
    {
        \App\Models\SystemSetting::set('feed_contact_only', 'false');

        return $this->job(['title' => $title, 'listing_origin' => 'external', 'source_name' => 'Board', 'source_reference' => $title,
            'source_url' => 'https://board.example/'.md5($title), 'published_at' => now(), 'source_checked_at' => now(),
            'source_metadata' => ['contact_policy' => 'public_business_contact', 'contact_email' => 'jobs@studio.io']]);
    }

    private function apply(Job $job)
    {
        return $this->postJson("/api/v1/jobs/{$job->id}/apply", ['cover_letter' => 'I have done this work for three years.',
            'proposal_amount' => 60000, 'estimated_duration' => '1 week']);
    }

    public function test_login_issues_a_token_that_reads_me_and_logout_revokes_it()
    {
        $user = User::factory()->create(['email' => 'ada@example.com', 'password' => bcrypt('secret-pass-1')]);

        $this->postJson('/api/v1/auth/login', ['email' => 'ada@example.com', 'password' => 'wrong', 'device_name' => 'test'])->assertStatus(422);
        $token = $this->postJson('/api/v1/auth/login', ['email' => 'ada@example.com', 'password' => 'secret-pass-1', 'device_name' => 'test'])
            ->assertOk()->assertJsonPath('user.id', $user->id)->json('token');

        $this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('user.email', 'ada@example.com')
            ->assertJsonStructure(['user' => ['pass' => ['active', 'remaining' => ['apply', 'contact', 'post_job']]]]);
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_register_creates_the_member_and_returns_a_token()
    {
        $this->postJson('/api/v1/auth/register', ['name' => 'Chidi Okafor', 'email' => 'chidi@example.com', 'password' => 'Str0ng-pass!',
            'password_confirmation' => 'Str0ng-pass!', 'terms' => true, 'device_name' => 'test'])
            ->assertCreated()->assertJsonStructure(['token', 'user' => ['id', 'name']]);
        $this->assertNotNull(User::where('email', 'chidi@example.com')->value('referral_code'));
    }

    public function test_jobs_list_and_detail_are_public_and_hide_closed_jobs()
    {
        $open = $this->job();
        $closed = $this->job(['title' => 'Closed role', 'status' => 'closed']);

        $ids = collect($this->getJson('/api/v1/jobs')->assertOk()->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($open->id));
        $this->assertFalse($ids->contains($closed->id));
        $this->getJson("/api/v1/jobs/{$open->id}")->assertOk()->assertJsonPath('data.title', 'Shop assistant in Ikeja');
        $this->getJson("/api/v1/jobs/{$closed->id}")->assertNotFound();
    }

    public function test_second_application_in_a_month_asks_for_the_pass()
    {
        Sanctum::actingAs($user = User::factory()->create(['email_verified_at' => now()]));

        $this->apply($first = $this->job())->assertCreated();
        $this->assertDatabaseHas('job_applications', ['job_id' => $first->id, 'user_id' => $user->id]);
        $this->apply($second = $this->job(['title' => 'Cashier']))->assertStatus(402)->assertJsonPath('pass_required', true);
        $this->assertSame(0, JobApplication::where('job_id', $second->id)->count());

        $user->forceFill(['pass_expires_at' => now()->addDays(7)])->save();
        $this->apply($second)->assertCreated();
    }

    public function test_imported_job_contact_is_never_public_and_follows_the_reach_rule()
    {
        $job = $this->importedJobWithContact();
        $detail = $this->getJson("/api/v1/jobs/{$job->id}")->assertOk();
        $this->assertStringNotContainsString('jobs@studio.io', $detail->getContent());
        $detail->assertJsonPath('data.has_contact', true);
        $this->postJson("/api/v1/jobs/{$job->id}/contact")->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(['email_verified_at' => now()]));
        $this->postJson("/api/v1/jobs/{$job->id}/contact")->assertOk()->assertJsonPath('data.email', 'jobs@studio.io');
        $this->postJson("/api/v1/jobs/{$job->id}/contact")->assertOk();
        $other = $this->importedJobWithContact('Editor');
        $this->postJson("/api/v1/jobs/{$other->id}/contact")->assertStatus(402)->assertJsonPath('pass_required', true);
    }

    public function test_member_endpoints_need_a_token()
    {
        foreach (['/api/v1/me', '/api/v1/conversations', '/api/v1/notifications', '/api/v1/pass', '/api/v1/applications'] as $url) {
            $this->getJson($url)->assertUnauthorized();
        }
    }

    public function test_pass_shows_both_plans_and_checkout_goes_through_the_fee_checkout()
    {
        Sanctum::actingAs($user = User::factory()->create(['email_verified_at' => now()]));
        $this->getJson('/api/v1/pass')->assertOk()->assertJsonPath('enabled', true)->assertJsonCount(2, 'plans');

        $this->mock(\App\Services\PlatformFeeCheckout::class, fn ($m) => $m->shouldReceive('start')->once()
            ->withArgs(fn ($u, $key) => $u->is($user) && $key === 'pass_week')->andReturn('https://checkout.paystack.com/test'));
        if (\App\Services\PlatformFeePayments::only()) {
            $this->postJson('/api/v1/pass/checkout', ['plan' => 'week'])->assertOk()->assertJsonPath('authorization_url', 'https://checkout.paystack.com/test');
        } else {
            $this->markTestSkipped('platform-fees.only is off in this environment');
        }
    }
}
