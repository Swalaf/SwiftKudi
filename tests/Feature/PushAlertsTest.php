<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\PushSubscription;
use App\Models\PushVisitor;
use App\Models\User;
use App\Services\WebPushSender;
use App\Support\PushEndpoint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PushAlertsTest extends TestCase
{
    use RefreshDatabase;

    private function sub(string $endpoint = 'https://fcm.googleapis.com/fcm/send/abc'): array
    {
        return ['endpoint' => $endpoint, 'keys' => ['p256dh' => 'BKey', 'auth' => 'authkey'], 'contentEncoding' => 'aes128gcm'];
    }

    public function test_only_real_push_services_are_accepted(): void
    {
        $this->assertTrue(PushEndpoint::allowed('https://fcm.googleapis.com/fcm/send/x'));
        $this->assertTrue(PushEndpoint::allowed('https://updates.push.services.mozilla.com/wpush/v2/x'));
        $this->assertTrue(PushEndpoint::allowed('https://web.push.apple.com/x'));
        foreach (['http://fcm.googleapis.com/x', 'https://127.0.0.1/x', 'https://localhost/x', 'https://evil.example/x', 'https://fcm.googleapis.com.evil.example/x', 'https://fcm.googleapis.com:8443/x', 'https://user@fcm.googleapis.com/x'] as $bad) {
            $this->assertFalse(PushEndpoint::allowed($bad), $bad);
        }
    }

    public function test_a_visitor_can_turn_alerts_on_and_off_without_an_account(): void
    {
        $this->postJson('/push/join', $this->sub())->assertOk();
        $this->postJson('/push/join', $this->sub())->assertOk();
        $this->assertSame(1, PushVisitor::count(), 'same browser saved once');

        $this->postJson('/push/join', $this->sub('https://evil.example/x'))->assertStatus(422);
        $this->assertSame(1, PushVisitor::count());

        $this->postJson('/push/leave', ['endpoint' => $this->sub()['endpoint']])->assertOk();
        $this->assertSame(0, PushVisitor::count());
    }

    public function test_a_member_browser_replaces_the_visitor_copy(): void
    {
        $this->postJson('/push/join', $this->sub());
        $user = User::factory()->create(['account_type' => 'buyer', 'onboarding_completed' => true, 'buyer_onboarding_completed' => true, 'email_verified_at' => now()]);
        $this->actingAs($user)->postJson('/push/subscribe', $this->sub())->assertOk();
        $this->assertSame(0, PushVisitor::count());
        $this->assertSame(1, PushSubscription::count());

        $this->actingAs($user)->postJson('/push/subscribe', $this->sub('https://evil.example/x'))->assertStatus(422);
        $this->postJson('/push/join', $this->sub()); // still a member's browser: not saved again as a visitor
        $this->assertSame(0, PushVisitor::count());
    }

    public function test_pages_offer_alerts_to_guests(): void
    {
        config(['services.vapid.public_key' => 'BTestKey']);
        $this->get('/jobs')->assertOk()->assertSee('push\/join', false)->assertSee('data-alerts-open', false)->assertSee('Get job &amp; funding alerts', false);
    }

    public function test_digest_sends_once_a_day_and_skips_quiet_days(): void
    {
        $sent = [];
        $this->app->instance(WebPushSender::class, new class($sent) extends WebPushSender {
            public function __construct(public array &$sent) {}
            public function send(iterable $rows, array $payload): array
            {
                foreach ($rows as $row) { $this->sent[] = [$row->endpoint_hash, $payload]; }
                return [];
            }
        });

        $this->artisan('push:digest')->expectsOutput('Nothing new, no alert sent.')->assertExitCode(0);
        $this->assertSame([], $sent);

        $member = User::factory()->create();
        PushSubscription::create(['user_id' => $member->id, 'endpoint' => 'https://fcm.googleapis.com/m', 'p256dh' => 'k', 'auth_token' => 'a']);
        PushVisitor::create(['endpoint' => 'https://fcm.googleapis.com/v', 'endpoint_hash' => hash('sha256', 'https://fcm.googleapis.com/v'), 'p256dh' => 'k', 'auth_token' => 'a']);
        PushVisitor::create(['endpoint' => 'https://fcm.googleapis.com/m', 'endpoint_hash' => hash('sha256', 'https://fcm.googleapis.com/m'), 'p256dh' => 'k', 'auth_token' => 'a']); // same browser as the member

        foreach (['Shop assistant', 'Driver'] as $title) {
            Job::forceCreate(['user_id' => $member->id, 'title' => $title, 'description' => str_repeat('Needed in Lagos. ', 4), 'status' => 'active', 'listing_origin' => 'native']);
        }
        $this->artisan('push:digest')->assertExitCode(0);
        $this->assertCount(2, $sent, 'member once, visitor once, no duplicate browser');
        $this->assertStringContainsString('2 new jobs', $sent[0][1]['body']);
        $this->assertSame('/jobs', $sent[0][1]['url']);

        $this->artisan('push:digest')->expectsOutput('Already sent today.')->assertExitCode(0);
        $this->assertCount(2, $sent);
    }
}
