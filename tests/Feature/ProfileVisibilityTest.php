<?php

namespace Tests\Feature;

use App\Models\ServiceProviderProfile;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Profiles stay private until they have the basics, so visitors only meet finished profiles. */
class ProfileVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_incomplete_profiles_are_private_until_finished()
    {
        $owner = User::factory()->create(['name' => 'Musa Bello', 'account_type' => 'freelancer', 'onboarding_completed' => true, 'freelancer_profile_completed' => true]);
        Wallet::updateOrCreate(['user_id' => $owner->id], ['withdrawable_balance' => 0, 'promo_credit_balance' => 0, 'total_earned' => 0, 'total_spent' => 0, 'pending_balance' => 0, 'escrow_balance' => 0, 'is_activated' => true]);
        $profile = ServiceProviderProfile::forceCreate(['user_id' => $owner->id, 'slug' => 'musa-bello', 'is_available' => true, 'provider_kind' => 'professional', 'country_code' => 'NG']);

        $this->assertFalse($profile->isPublic());
        $this->assertCount(4, $profile->missingForPublic());
        $this->get(route('freelancers.show', 'musa-bello'))->assertNotFound();
        $this->get(route('professionals.index', ['country' => 'NG']))->assertDontSee('Musa Bello');
        $this->get(route('freelancers.index'))->assertDontSee('Musa Bello');

        $this->actingAs($owner)->get(route('freelancers.show', 'musa-bello'))->assertOk()
            ->assertSee('Only you can see this page')->assertSee('at least one skill');
        $this->actingAs($owner)->get(route('professional-services.edit-profile'))->assertOk()->assertSee('Not public yet');

        $profile->forceFill(['professional_title' => 'Accountant', 'bio' => 'Bookkeeping, payroll and tax filing for small businesses.', 'skills' => ['Bookkeeping'], 'region' => 'Kano'])->save();
        $this->app['auth']->forgetGuards();

        $this->assertTrue($profile->fresh()->isPublic());
        $this->get(route('freelancers.show', 'musa-bello'))->assertOk()->assertDontSee('Only you can see this page');
        $this->get(route('professionals.index', ['country' => 'NG']))->assertSee('Musa Bello');
    }

    public function test_members_with_unfinished_profiles_get_one_finish_your_profile_email()
    {
        config(['email-engagement.enabled' => true]);
        $make = function (string $name, array $profile, array $user = []) {
            $u = User::factory()->create(array_merge(['name' => $name, 'account_type' => 'freelancer'], $user));
            ServiceProviderProfile::forceCreate(array_merge(['user_id' => $u->id, 'slug' => \Illuminate\Support\Str::slug($name), 'is_available' => true], $profile));

            return $u;
        };
        $empty = $make('Ngozi Eze', []);
        $done = $make('Kunle Ade', ['professional_title' => 'Plumber', 'bio' => 'Pipes, leaks and bathroom fittings across Lagos.', 'skills' => ['Plumbing'], 'region' => 'Lagos']);
        $admin = $make('Site Admin', [], ['is_admin' => true]);

        $this->artisan('email:campaign profile_finish')->assertExitCode(0);
        $this->artisan('email:campaign profile_finish')->assertExitCode(0);

        $logs = \Illuminate\Support\Facades\DB::table('email_delivery_logs')->where('campaign', 'profile_finish')->get();
        $this->assertCount(1, $logs, 'only the unfinished, non-admin profile is emailed, and only once');
        $this->assertSame($empty->id, (int) $logs->first()->user_id);
        $this->assertStringContainsString('Your SwiftKudi profile is almost ready, Ngozi', $logs->first()->subject);
    }
}
