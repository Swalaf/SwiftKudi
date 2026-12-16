<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class CrashFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_support_page_renders_for_guests_and_members()
    {
        $this->get('/support')->assertOk()->assertSee(route('opportunities.index'), false);

        $user = User::factory()->create();
        $this->actingAs($user)->get('/support')->assertOk()->assertSee(route('chat.index'), false);
    }

    public function test_rate_limit_page_renders_inside_guest_layout()
    {
        $html = view('errors.429')->render();

        $this->assertStringContainsString('Too many requests', $html);
        $this->assertStringContainsString('<title>', $html);
    }

    public function test_every_scheduled_artisan_command_exists()
    {
        $this->app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        $defined = array_keys(Artisan::all());

        foreach ($this->app->make(Schedule::class)->events() as $event) {
            if (!preg_match("/artisan'?\s+'?([\w:-]+)/", (string) $event->command, $m)) {
                continue;
            }
            $this->assertContains($m[1], $defined, "Scheduled command {$m[1]} is not defined");
        }
    }

    public function test_activation_reminders_skip_when_earner_activation_is_not_required()
    {
        \App\Models\OnboardingAccountConfig::updateOrCreate(['account_type' => 'earner'], ['activation_required' => false, 'activation_fee' => 1000, 'enabled' => true]);
        User::factory()->create(['created_at' => now()->subHours(5)->subMinutes(30), 'account_type' => 'earner']);

        $this->artisan('swiftkudi:send-activation-reminders')->assertExitCode(0);
        $this->assertDatabaseCount('user_notifications', 0);
    }

    public function test_activation_reminders_query_runs_when_earner_activation_is_required()
    {
        \App\Models\OnboardingAccountConfig::updateOrCreate(['account_type' => 'earner'], ['activation_required' => true, 'activation_fee' => 1000, 'enabled' => true]);
        User::factory()->create(['created_at' => now()->subHours(5)->subMinutes(30), 'activation_paid' => false, 'account_type' => 'earner']);

        $this->artisan('swiftkudi:send-activation-reminders')->assertExitCode(0);
    }

    public function test_google_sign_in_only_redirects_to_defined_routes()
    {
        $source = file_get_contents(app_path('Http/Controllers/Auth/GoogleAuthController.php'));
        preg_match_all("/route\('([\w.-]+)'/", $source, $m);

        foreach (array_unique($m[1]) as $name) {
            $this->assertTrue(\Route::has($name), "Route [$name] used by Google sign-in is not defined");
        }
    }
}
