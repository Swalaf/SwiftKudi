<?php

namespace Tests\Feature;

use App\Models\EmailDeliveryLog;
use App\Models\EmailSuppression;
use App\Models\Job;
use App\Models\JobBookmark;
use App\Models\Notification as AppNotification;
use App\Models\NotificationPreference;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\EmailCampaigns;
use App\Services\EmailDelivery;
use App\Services\NotificationDispatchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailEngagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        EmailDelivery::resetProviderPause();
        SystemSetting::set('email_engagement_started_at', now()->subDays(30)->toIso8601String(), 'notification');
    }

    protected function member(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email_verified_at' => now(),
            'discovery_country' => 'NG',
            'last_activity_at' => now()->subDay(),
            'account_type' => 'earner',
            'onboarding_completed' => true,
        ], $attributes));
    }

    protected int $jobs = 0;

    protected function job(array $attributes = []): Job
    {
        $n = ++$this->jobs;

        // Each listing has its own suspended owner, so owners are never campaign recipients.
        $owner = User::factory()->create(['is_suspended' => true]);

        return Job::forceCreate(array_merge([
            'user_id' => $owner->id,
            'title' => "Content writer role $n",
            'description' => str_repeat('Write clear articles for a growing Lagos business. ', 4),
            'status' => 'active',
            'country_code' => 'NG',
            'delivery_mode' => 'remote',
            'listing_origin' => 'member',
            'published_at' => now()->subHours(2),
        ], $attributes));
    }

    protected function delivery(): EmailDelivery
    {
        return app(EmailDelivery::class);
    }

    // ------------------------------------------------------------ delivery

    public function test_transactional_notification_email_is_logged_with_an_honest_status()
    {
        $user = $this->member();

        app(NotificationDispatchService::class)->sendToUser($user, 'Withdrawal processed', 'Your withdrawal was processed.', 'system', ['event' => 'withdrawal_status', 'action_url' => url('/wallet')], 'withdrawal_status');

        $log = EmailDeliveryLog::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('logged', $log->status, 'The array mailer must never be reported as delivered');
        $this->assertSame('payments', $log->category);
        $this->assertFalse($log->is_optional);
        $this->assertStringContainsString(url('/wallet'), $log->payload['html']);
    }

    public function test_suppressed_addresses_receive_nothing_even_outside_the_delivery_service()
    {
        $user = $this->member();
        EmailSuppression::suppress($user->email, EmailSuppression::REASON_BOUNCE);

        $this->assertSame(EmailDelivery::SKIP_SUPPRESSED, $this->delivery()->send($user, $user->email, 'Hi', '<p>Hi</p>'));

        Mail::raw('direct', fn ($m) => $m->to($user->email)->subject('Direct'));
        $this->assertDatabaseCount('email_delivery_logs', 0);
    }

    public function test_other_mail_is_logged_by_the_listener()
    {
        $user = $this->member();
        Mail::raw('Reset your password', fn ($m) => $m->to($user->email)->subject('Reset Password Notification'));

        $this->assertDatabaseHas('email_delivery_logs', ['user_id' => $user->id, 'subject' => 'Reset Password Notification', 'status' => 'logged']);
    }

    public function test_optional_email_respects_preferences_verification_and_caps()
    {
        $user = $this->member();
        $opts = ['category' => 'jobs', 'optional' => true];

        $this->assertSame('logged', $this->delivery()->send($user, $user->email, 'One', '<p>1</p>', $opts));
        $this->assertSame(EmailDelivery::SKIP_CAPPED, $this->delivery()->send($user, $user->email, 'Two', '<p>2</p>', $opts));

        $unverified = $this->member(['email_verified_at' => null]);
        $this->assertSame(EmailDelivery::SKIP_UNVERIFIED, $this->delivery()->send($unverified, $unverified->email, 'X', '<p>x</p>', $opts));

        $optedOut = $this->member();
        NotificationPreference::forUser($optedOut)->unsubscribe('jobs');
        $this->assertSame(EmailDelivery::SKIP_PREFERENCE, $this->delivery()->send($optedOut, $optedOut->email, 'X', '<p>x</p>', $opts));

        // Marketing is off until the member opts in.
        $fresh = $this->member();
        $this->assertSame(EmailDelivery::SKIP_PREFERENCE, $this->delivery()->send($fresh, $fresh->email, 'X', '<p>x</p>', ['category' => 'marketing', 'optional' => true]));
    }

    public function test_dedupe_key_sends_once()
    {
        $user = $this->member();
        $opts = ['dedupe_key' => 'welcome:' . $user->id];

        $this->assertSame('logged', $this->delivery()->send($user, $user->email, 'Welcome', '<p>w</p>', $opts));
        $this->assertSame(EmailDelivery::SKIP_DUPLICATE, $this->delivery()->send($user, $user->email, 'Welcome', '<p>w</p>', $opts));
        $this->assertDatabaseCount('email_delivery_logs', 1);
    }

    public function test_optional_email_carries_one_click_unsubscribe_headers()
    {
        $user = $this->member();
        $this->delivery()->send($user, $user->email, 'Alert', '<p>a</p>', ['category' => 'jobs', 'optional' => true]);

        $headers = EmailDeliveryLog::firstOrFail()->payload['headers'];
        $this->assertSame('List-Unsubscribe=One-Click', $headers['List-Unsubscribe-Post']);
        $this->assertStringContainsString('/email/unsubscribe/', $headers['List-Unsubscribe']);
        $this->assertStringContainsString('/jobs>', $headers['List-Unsubscribe']);
    }

    public function test_temporary_failures_are_retried_and_hard_bounces_suppressed()
    {
        $user = $this->member();
        Mail::shouldReceive('send')->once()->andThrow(new \Swift_TransportException('Expected response code 250 but got code "421", with message "421 Service not available"'));
        $this->assertSame('retrying', $this->delivery()->send($user, $user->email, 'Hi', '<p>hi</p>'));
        $log = EmailDeliveryLog::firstOrFail();
        $this->assertNotNull($log->next_attempt_at);

        // The retry succeeds once the back-off has passed.
        Mail::swap(new \Illuminate\Support\Testing\Fakes\MailFake());
        $log->forceFill(['next_attempt_at' => now()->subMinute()])->save();
        $this->assertSame(1, $this->delivery()->retryDue());
        $this->assertSame('logged', $log->fresh()->status);

        $bounced = $this->member();
        Mail::shouldReceive('send')->once()->andThrow(new \Swift_TransportException('Expected response code 250 but got code "550", with message "550 5.1.1 User unknown"'));
        $this->assertSame('failed', $this->delivery()->send($bounced, $bounced->email, 'Hi', '<p>hi</p>'));
        $this->assertTrue(EmailSuppression::isSuppressed($bounced->email));
    }

    public function test_no_provider_means_nothing_is_pretended()
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '']);
        $user = $this->member();

        $this->assertSame(EmailDelivery::SKIP_NO_PROVIDER, $this->delivery()->send($user, $user->email, 'Hi', '<p>hi</p>'));
        $this->assertDatabaseCount('email_delivery_logs', 0);
    }

    // ------------------------------------------------------------ unsubscribe & preferences

    public function test_one_click_unsubscribe_without_session_and_security_stays_on()
    {
        $user = $this->member();
        $token = NotificationPreference::forUser($user)->emailToken();

        $this->get("/email/unsubscribe/$token/jobs")->assertOk()->assertSee('Unsubscribe');
        $this->post("/email/unsubscribe/$token/jobs", ['List-Unsubscribe' => 'One-Click'])->assertNoContent();

        $preference = NotificationPreference::forUser($user)->fresh();
        $this->assertFalse($preference->channelEnabled('jobs', 'email'));

        $this->post("/email/unsubscribe/$token/all")->assertOk();
        $this->assertTrue($preference->fresh()->channelEnabled('security', 'email'));
        $this->assertFalse($preference->fresh()->channelEnabled('messages', 'email'));

        $this->post("/email/unsubscribe/$token/security")->assertNotFound();
        $this->get('/email/unsubscribe/' . str_repeat('x', 48) . '/jobs')->assertNotFound();
    }

    public function test_token_preference_page_updates_frequency_and_records_marketing_consent()
    {
        $user = $this->member();
        $token = NotificationPreference::forUser($user)->emailToken();

        $this->get("/email/preferences/$token")->assertOk()->assertSee('Email preferences');
        $this->post("/email/preferences/$token", [
            'email' => ['jobs' => 1, 'system' => 0, 'marketing' => 1, 'messages' => 1, 'proposals' => 1, 'payments' => 1],
            'email_frequency' => 'weekly',
        ])->assertRedirect();

        $preference = NotificationPreference::forUser($user)->fresh();
        $this->assertSame('weekly', $preference->email_frequency);
        $this->assertNotNull($preference->marketing_opt_in_at);
        $this->assertFalse($preference->channelEnabled('system', 'email'));
    }

    public function test_registration_opt_in_records_consent_and_is_off_by_default()
    {
        $this->post('/register', [
            'name' => 'Ada Obi', 'email' => 'ada@example.com', 'password' => 'Secret-pass-123', 'password_confirmation' => 'Secret-pass-123',
            'terms' => '1', 'marketing_opt_in' => '1',
        ]);
        $this->post('/logout');
        $this->post('/register', [
            'name' => 'Bola Ade', 'email' => 'bola@example.com', 'password' => 'Secret-pass-123', 'password_confirmation' => 'Secret-pass-123',
            'terms' => '1',
        ]);

        $ada = NotificationPreference::forUser(User::where('email', 'ada@example.com')->firstOrFail());
        $bola = NotificationPreference::forUser(User::where('email', 'bola@example.com')->firstOrFail());
        $this->assertNotNull($ada->marketing_opt_in_at);
        $this->assertTrue($ada->channelEnabled('marketing', 'email'));
        $this->assertNull($bola->marketing_opt_in_at);
        $this->assertFalse($bola->channelEnabled('marketing', 'email'));
    }

    // ------------------------------------------------------------ campaigns

    public function test_opportunity_alert_uses_real_eligible_listings_and_never_repeats_the_day()
    {
        $user = $this->member();
        foreach (range(1, 4) as $i) {
            $this->job();
        }
        $this->job(['title' => 'Berlin office cleaner', 'country_code' => 'DE', 'delivery_mode' => 'local']);

        $campaigns = app(EmailCampaigns::class);
        $result = $campaigns->run('opportunity_alert');
        $this->assertSame(1, $result['stats']['opportunity_alert']['sent']);

        $log = EmailDeliveryLog::where('campaign', 'opportunity_alert')->firstOrFail();
        $this->assertTrue($log->is_optional);
        $this->assertStringContainsString('Content writer role', $log->payload['html']);
        $this->assertStringNotContainsString('Berlin office cleaner', $log->payload['html'], 'Listings outside the member country must not be recommended');

        $campaigns->run('opportunity_alert');
        $this->assertSame(1, EmailDeliveryLog::where('campaign', 'opportunity_alert')->count());
    }

    public function test_alert_is_skipped_when_there_is_too_little_new()
    {
        $this->member();
        $this->job();

        $result = app(EmailCampaigns::class)->run('opportunity_alert');
        $this->assertSame(1, $result['stats']['opportunity_alert']['not_enough_new']);
        $this->assertDatabaseCount('email_delivery_logs', 0);
    }

    public function test_welcome_only_for_members_who_joined_after_launch()
    {
        $old = $this->member(['created_at' => now()->subDays(40)]);
        $new = $this->member(['created_at' => now()->subMinutes(5)]);

        app(EmailCampaigns::class)->run('welcome');
        app(EmailCampaigns::class)->run('welcome');

        $this->assertSame(1, EmailDeliveryLog::where('campaign', 'welcome')->where('user_id', $new->id)->count());
        $this->assertSame(0, EmailDeliveryLog::where('campaign', 'welcome')->where('user_id', $old->id)->count());
    }

    public function test_setup_reminder_is_sent_on_day_two_only_while_setup_is_unfinished()
    {
        $unfinished = $this->member(['created_at' => now()->subDays(2)->subHours(3), 'account_type' => null, 'onboarding_completed' => false]);
        $finished = $this->member(['created_at' => now()->subDays(2)->subHours(3)]);

        app(EmailCampaigns::class)->run('setup_reminder');

        $this->assertSame(1, EmailDeliveryLog::where('campaign', 'setup_reminder')->where('user_id', $unfinished->id)->count());
        $this->assertSame(0, EmailDeliveryLog::where('campaign', 'setup_reminder')->where('user_id', $finished->id)->count());
    }

    public function test_inactive_members_are_reengaged_once_per_threshold_and_only_with_news()
    {
        $away = $this->member(['last_activity_at' => now()->subDays(8)]);
        $this->job(['published_at' => now()->subDays(2)]);

        app(EmailCampaigns::class)->run('inactive');
        app(EmailCampaigns::class)->run('inactive');
        $this->assertSame(1, EmailDeliveryLog::where('campaign', 'inactive')->where('user_id', $away->id)->count());

        $longGone = $this->member(['last_activity_at' => now()->subDays(400)]);
        app(EmailCampaigns::class)->run('inactive');
        $this->assertSame(0, EmailDeliveryLog::where('user_id', $longGone->id)->count());
    }

    public function test_saved_job_closing_soon_triggers_one_reminder()
    {
        $user = $this->member();
        $job = $this->job(['expires_at' => now()->addDays(2)]);
        JobBookmark::create(['job_id' => $job->id, 'user_id' => $user->id]);

        app(EmailCampaigns::class)->run('saved_reminder');
        app(EmailCampaigns::class)->run('saved_reminder');

        $this->assertSame(1, EmailDeliveryLog::where('campaign', 'saved_reminder')->count());
        $this->assertStringContainsString('Closes', EmailDeliveryLog::firstOrFail()->payload['html']);
    }

    public function test_monetization_email_requires_opt_in_and_promises_nothing()
    {
        $optedIn = $this->member();
        NotificationPreference::forUser($optedIn)->setMarketingEmail(true);
        $notOptedIn = $this->member();

        app(EmailCampaigns::class)->run('monetization');

        $log = EmailDeliveryLog::where('campaign', 'monetization')->firstOrFail();
        $this->assertSame($optedIn->id, $log->user_id);
        $this->assertStringContainsString('does not guarantee income', $log->payload['html']);
        $this->assertSame(0, EmailDeliveryLog::where('user_id', $notOptedIn->id)->count());
    }

    public function test_daily_digest_members_get_non_critical_updates_in_one_summary()
    {
        $user = $this->member();
        NotificationPreference::forUser($user)->forceFill(['email_frequency' => 'daily'])->save();

        $dispatch = app(NotificationDispatchService::class);
        $dispatch->sendToUser($user, 'New job posted', 'A job you may like was posted.', 'system', ['event' => 'job_created'], 'job_created');
        $dispatch->sendToUser($user, 'New message', 'Tolu sent you a message.', 'system', ['event' => 'chat_message_received'], 'chat_message_received');

        // The message is critical and goes now; the job update waits for the digest.
        $this->assertSame(['New message'], EmailDeliveryLog::pluck('subject')->all());

        app(EmailCampaigns::class)->run('activity_digest');
        $digest = EmailDeliveryLog::where('campaign', 'activity_digest')->firstOrFail();
        $this->assertStringContainsString('New job posted', $digest->payload['html']);
        $this->assertNotNull(NotificationPreference::forUser($user)->fresh()->last_digest_at);
    }

    public function test_dry_run_sends_nothing_and_reports_the_plan()
    {
        $this->member();
        foreach (range(1, 3) as $i) {
            $this->job();
        }

        $this->artisan('email:campaign opportunity_alert --dry-run')->expectsOutput('[dry run] opportunity_alert: would_send=1')->assertExitCode(0);
        $this->assertDatabaseCount('email_delivery_logs', 0);
    }

    public function test_weekly_digest_is_sent_once_per_week()
    {
        $this->member();
        $this->job();

        app(EmailCampaigns::class)->run('weekly_digest');
        app(EmailCampaigns::class)->run('weekly_digest');

        $this->assertSame(1, EmailDeliveryLog::where('campaign', 'weekly_digest')->count());
    }
}
