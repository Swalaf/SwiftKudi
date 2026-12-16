<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\MarketplaceConversation;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SpeedAndSupportTest extends TestCase
{
    use RefreshDatabase;

    protected function imported(string $title, int $daysOld, int $checkedHoursAgo = 1): Job
    {
        return Job::forceCreate(['user_id' => User::factory()->create()->id, 'title' => $title, 'description' => str_repeat('Real work. ', 5), 'status' => 'active',
            'listing_origin' => 'external', 'source_url' => 'https://example.com/' . md5($title), 'source_name' => 'Example', 'external_provider_name' => 'Acme',
            'published_at' => now()->subDays($daysOld), 'source_checked_at' => now()->subHours($checkedHoursAgo), 'created_at' => now()->subDays($daysOld),
            'source_metadata' => ['contact_policy' => 'public_business_contact', 'contact_email' => 'jobs@example.com']]);
    }

    public function test_stale_imports_are_filtered_in_the_database_and_pruned()
    {
        $fresh = $this->imported('Fresh designer role', 1);
        $week = $this->imported('Eight day old role', 8);
        $month = $this->imported('Forty day old role', 40);
        $ancient = $this->imported('Ancient role', 200);
        $saved = $this->imported('Saved ancient role', 200);
        DB::table('job_bookmarks')->insert(['user_id' => User::factory()->create()->id, 'job_id' => $saved->id, 'created_at' => now(), 'updated_at' => now()]);

        $this->assertEquals([$fresh->id], Job::active()->discoverable()->pluck('id')->all());
        $noContact = $this->imported('Fresh role without contact', 1);
        $noContact->forceFill(['source_metadata' => []])->save();
        $this->assertContains($noContact->id, Job::active()->discoverable()->pluck('id')->all(), 'work listings may link out (jobs_link_out)');
        \App\Models\SystemSetting::set('jobs_link_out', 'false');
        $this->assertNotContains($noContact->id, Job::active()->discoverable()->pluck('id')->all(), 'imports without a public contact are filtered in SQL');
        \App\Models\SystemSetting::set('jobs_link_out', 'true');
        $noContact->delete();

        $this->artisan('listings:prune')->assertExitCode(0);
        $this->assertSame('active', $week->fresh()->status, 'recent but hidden listings stay');
        $this->assertSame('expired', $month->fresh()->status);
        $this->assertNull($ancient->fresh(), 'old untouched imports are deleted');
        $this->assertNotNull($saved->fresh(), 'a listing someone saved is kept');
    }

    public function test_support_chat_greets_the_member_and_alerts_the_admin_clearly()
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $member = User::factory()->create(['name' => 'Bola Ade', 'account_type' => 'buyer', 'onboarding_completed' => true, 'buyer_onboarding_completed' => true]);
        Wallet::updateOrCreate(['user_id' => $member->id], ['withdrawable_balance' => 0, 'promo_credit_balance' => 0, 'total_earned' => 0, 'total_spent' => 0, 'pending_balance' => 0, 'escrow_balance' => 0, 'is_activated' => true]);
        $conversation = MarketplaceConversation::findOrCreate('support', $member->id, $member->id, $admin->id);

        $this->actingAs($member)->get(route('chat.show', $conversation))->assertOk()
            ->assertSee('SwiftKudi Support')->assertSee('Hi Bola')->assertSee('A payment or fee')->assertDontSee('onclick="closeConversation()"', false);

        $this->actingAs($member)->postJson(route('chat.send'), ['conversation_id' => $conversation->id, 'message' => 'My Boost is not showing'])->assertOk();
        $this->assertDatabaseHas('user_notifications', ['user_id' => $admin->id, 'title' => 'New support message from Bola Ade']);

        $this->actingAs($admin)->get(route('chat.show', $conversation))->assertOk()->assertSee($member->email)->assertSee('My Boost is not showing');
    }

    public function test_member_disputes_list_and_boost_picker_open()
    {
        $member = User::factory()->create(['account_type' => 'freelancer', 'onboarding_completed' => true, 'freelancer_profile_completed' => true]);
        Wallet::updateOrCreate(['user_id' => $member->id], ['withdrawable_balance' => 0, 'promo_credit_balance' => 0, 'total_earned' => 0, 'total_spent' => 0, 'pending_balance' => 0, 'escrow_balance' => 0, 'is_activated' => true]);

        $this->actingAs($member)->get(route('disputes.index'))->assertOk();
        $this->actingAs($member)->getJson('/boost/items?type=all')->assertOk();
    }

    public function test_security_policy_lets_fee_checkouts_reach_paystack()
    {
        $csp = $this->get('/login')->headers->get('Content-Security-Policy');
        $this->assertNotNull($csp);
        $this->assertMatchesRegularExpression('/form-action [^;]*https:\/\/checkout\.paystack\.com/', $csp, 'pay buttons redirect to Paystack after the form submits');
        $this->assertMatchesRegularExpression('/style-src [^;]*https:\/\/accounts\.google\.com/', $csp);
    }

    public function test_new_errors_alert_admins_once_an_hour(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        \Illuminate\Support\Facades\Cache::forget('site-watch.alerted');
        \Illuminate\Support\Facades\Cache::forget('site-watch.pending');
        \Illuminate\Support\Facades\Cache::forever('site-watch.checked-at', now()->format('Y-m-d H:i:s'));
        $log = storage_path('logs/laravel-' . now()->format('Y-m-d') . '.log');
        $before = is_file($log) ? file_get_contents($log) : null;
        $stamp = now()->addSecond()->format('Y-m-d H:i:s');
        file_put_contents($log, "[{$stamp}] production.ERROR: Test failure for the watcher {\"exception\":\"x\"}\n", FILE_APPEND);

        try {
            $this->artisan('site:watch')->assertExitCode(0);
            $alert = \App\Models\Notification::where('user_id', $admin->id)->latest('id')->first();
            $this->assertNotNull($alert);
            $this->assertStringContainsString('1 new error', $alert->title);
            $this->assertStringContainsString('Test failure for the watcher', $alert->message);

            // A second error within the hour waits instead of sending another alert.
            \Illuminate\Support\Facades\Cache::forever('site-watch.checked-at', now()->subMinute()->format('Y-m-d H:i:s'));
            $this->artisan('site:watch')->assertExitCode(0);
            $this->assertSame(1, \App\Models\Notification::where('user_id', $admin->id)->count());
        } finally {
            $before === null ? @unlink($log) : file_put_contents($log, $before);
            \Illuminate\Support\Facades\Cache::forget('site-watch.alerted');
            \Illuminate\Support\Facades\Cache::forget('site-watch.pending');
        }
    }

    public function test_stuck_queued_jobs_alert_admins_once_a_day(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        \Illuminate\Support\Facades\Cache::forget('site-watch.queue-alerted');
        DB::table(config('queue.connections.database.table'))->insert([
            'queue' => 'default', 'payload' => '{}', 'attempts' => 0,
            'available_at' => now()->subHour()->timestamp, 'created_at' => now()->subHour()->timestamp,
        ]);

        $this->artisan('site:watch')->assertExitCode(0);
        $this->artisan('site:watch')->assertExitCode(0);

        $alerts = \App\Models\Notification::where('user_id', $admin->id)->where('title', 'like', '%queued jobs%')->count();
        $this->assertSame(1, $alerts);
        \Illuminate\Support\Facades\Cache::forget('site-watch.queue-alerted');
    }

    public function test_opening_a_button_only_address_goes_to_the_page_above_it(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->get('/admin/settings/test-gateway/stripe')->assertRedirect('/admin/settings');
        $this->actingAs($admin)->get('/platform-fees/checkout')->assertRedirect('/platform-fees');
        $this->get('/no-such-page/at-all')->assertNotFound();
    }
}
