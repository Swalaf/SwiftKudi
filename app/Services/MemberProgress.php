<?php

namespace App\Services;

use App\Models\JobApplication;
use App\Models\JobBookmark;
use App\Models\ProfessionalService;
use App\Models\SavedListing;
use App\Models\SystemSetting;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** The few setup steps that make SwiftKudi useful, and the ways to earn with their real terms. */
class MemberProgress
{
    /** @return array<int, array{label:string, hint:string, done:bool, url:string}> */
    public function steps(User $user): array
    {
        $prefsRaw = DB::table('discovery_profiles')->where('user_id', $user->id)->value('preferences');
        $prefs = $prefsRaw ? (json_decode($prefsRaw, true) ?: []) : [];
        $hasSkills = !empty($prefs['skills']) || !empty($user->freelancerProfile?->skills);
        $acted = JobBookmark::where('user_id', $user->id)->exists()
            || SavedListing::where('user_id', $user->id)->exists()
            || JobApplication::where('user_id', $user->id)->exists();

        return [
            ['label' => 'Confirm your email', 'hint' => 'So we can reach you about work and payments.', 'done' => (bool) $user->email_verified_at, 'url' => route('verification.notice')],
            ['label' => 'Choose what you want to do', 'hint' => 'Find work, offer a service or hire.', 'done' => !empty($user->account_type), 'url' => route('onboarding.select')],
            ['label' => 'Set your country and skills', 'hint' => 'Your feed and alerts use them.', 'done' => (bool) ($user->discovery_country || !empty($prefs['country'])) && $hasSkills, 'url' => route('matching.start')],
            ['label' => 'Save or apply to something', 'hint' => 'Saved jobs get a reminder before they close.', 'done' => $acted, 'url' => route('opportunities.index')],
        ];
    }

    /** Earning options with the fees the code actually applies. */
    public function waysToEarn(User $user): array
    {
        $ways = [];
        $commission = app(ProfessionalServiceService::class)->getCommissionRate();

        if (!ProfessionalService::where('user_id', $user->id)->exists()) {
            $ways[] = ['Offer a service', 'Clients pay through SwiftKudi; ' . rtrim(rtrim(number_format($commission, 1), '0'), '.') . '% of each completed order goes to the platform.', route('professional-services.create'), 'fa-hand-holding-heart'];
        }

        $openTasks = PlatformFeePayments::only() ? 0 : Task::openForWorkers()->count(); // paid tasks are paused
        if ($openTasks > 0) {
            // Same per-account-type setting the onboarding gate enforces.
            $fee = !OnboardingSettingsService::isActivationRequired('earner')
                ? 'There is no fee to take part.'
                : (OnboardingSettingsService::activationDeferredToWithdrawal()
                    ? 'Free to start; a one-time ₦' . number_format(OnboardingSettingsService::getActivationFee('earner')) . ' activation comes out of your earnings at your first withdrawal.'
                    : 'Earner accounts pay a one-time activation fee of ₦' . number_format(OnboardingSettingsService::getActivationFee('earner')) . ' before using worker tools.');
            $ways[] = ['Complete paid tasks', "{$openTasks} open now. The reward per task is shown before you start. {$fee}", route('tasks.index'), 'fa-list-check'];
        }

        $ways[] = ['Apply for jobs and gigs', 'Applying on SwiftKudi is free. Never pay anyone to be hired.', route('opportunities.index'), 'fa-briefcase'];

        if (SystemSetting::isReferralEnabled()) {
            $ways[] = ['Invite people', 'Rewards are paid only when invited members meet the published programme rules.', route('referrals.public'), 'fa-people-arrows'];
        }

        return $ways;
    }

    public function minimumWithdrawal(): float
    {
        return (float) User::getMinimumWithdrawal();
    }
}
