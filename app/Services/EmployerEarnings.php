<?php

namespace App\Services;

use App\Models\Job;
use App\Models\ServiceProviderProfile;
use App\Models\SystemSetting;
use App\Models\User;

/**
 * Fees businesses and providers pay SwiftKudi (never customer money). Prices are admin settings
 * (Admin → Growth & money); 0 switches a fee off.
 *
 * - Extra job post: after the free one each month, ₦1,000 buys one more post (a post credit).
 * - Business plan: ₦10,000 for 30 days = 10 post credits and every applicant's contact details.
 * - Urgent tag: ₦500 marks a job "Urgent hiring" for 7 days and lists it first.
 * - Applicant contacts: the first 3 applicants' contacts are free; ₦1,000 unlocks the rest for one job.
 * - Featured in your state: ₦1,000 puts a provider profile first in its state for 30 days.
 * - Verified employer: ₦2,000 one-off review of business documents.
 */
class EmployerEarnings
{
    private static function number(string $key, float $default): int
    {
        return (int) round(max(0, (float) SystemSetting::getNumber($key, $default)));
    }

    public static function postPrice(): int { return self::number('employer_post_price', 1000); }
    public static function urgentPrice(): int { return self::number('urgent_tag_price', 500); }
    public static function urgentDays(): int { return max(1, self::number('urgent_tag_days', 7)); }
    public static function applicantFreeContacts(): int { return self::number('applicant_free_contacts', 3); }
    public static function applicantUnlockPrice(): int { return self::number('applicant_unlock_price', 1000); }
    public static function stateFeaturePrice(): int { return self::number('state_feature_price', 1000); }
    public static function stateFeatureDays(): int { return max(1, self::number('state_feature_days', 30)); }
    public static function employerVerifyPrice(): int { return self::number('employer_verify_price', 2000); }
    public static function businessPrice(): int { return self::number('business_plan_price', 10000); }
    public static function businessDays(): int { return max(1, self::number('business_plan_days', 30)); }
    public static function businessPosts(): int { return self::number('business_plan_posts', 10); }

    public static function isBusiness(?User $user): bool
    {
        return $user && $user->business_until && $user->business_until->isFuture();
    }

    public static function isUrgent(Job $job): bool
    {
        return $job->urgent_until && $job->urgent_until->isFuture();
    }

    public static function isFeatured(?ServiceProviderProfile $profile): bool
    {
        return $profile && $profile->featured_until && $profile->featured_until->isFuture();
    }

    /** Can the job's owner see this applicant's contact details? $position is 0-based in the list order. */
    public static function canSeeApplicant(Job $job, int $position): bool
    {
        return $position < self::applicantFreeContacts() || self::applicantUnlockPrice() <= 0
            || $job->applicants_unlocked_at !== null || self::isBusiness($job->user);
    }

    /** Extend a "valid until" date: from today, or from when the current period ends. */
    public static function extend($until, int $days): \Illuminate\Support\Carbon
    {
        $start = $until && $until->isFuture() ? $until : now();

        return $start->copy()->addDays($days);
    }

    /** Give the member what a paid employer/provider fee bought. Returns false if the fee key does not fit. */
    public static function grant(User $user, array $parts): bool
    {
        switch ($parts[0]) {
            case 'post_credit':
                $user->increment('post_credits');
                return true;
            case 'business':
                $user->forceFill(['business_until' => self::extend($user->business_until, self::businessDays()),
                    'post_credits' => (int) $user->post_credits + self::businessPosts()])->save();
                return true;
            case 'urgent':
                $job = Job::where('id', (int) ($parts[1] ?? 0))->where('user_id', $user->id)->first();
                if (!$job) return false;
                $job->forceFill(['urgent_until' => self::extend($job->urgent_until, self::urgentDays())])->save();
                return true;
            case 'applicants':
                $job = Job::where('id', (int) ($parts[1] ?? 0))->where('user_id', $user->id)->first();
                if (!$job) return false;
                $job->forceFill(['applicants_unlocked_at' => now()])->save();
                return true;
            case 'feature_state':
                $profile = ServiceProviderProfile::where('id', (int) ($parts[1] ?? 0))->where('user_id', $user->id)->first();
                if (!$profile) return false;
                $profile->forceFill(['featured_until' => self::extend($profile->featured_until, self::stateFeatureDays())])->save();
                return true;
        }

        return false;
    }

    /** Price and label for a fee key, or null when it is off or does not belong to this member. */
    public static function price(User $user, array $parts): ?array
    {
        $owned = fn ($model) => $model::where('id', (int) ($parts[1] ?? 0))->where('user_id', $user->id)->first();
        [$naira, $label] = match ($parts[0]) {
            'post_credit' => [self::postPrice(), 'One extra job post'],
            'business' => [self::businessPrice(), 'Business plan (' . self::businessDays() . ' days)'],
            'urgent' => ($job = $owned(Job::class)) ? [self::urgentPrice(), 'Urgent tag for "' . \Illuminate\Support\Str::limit($job->title, 50) . '"'] : [0, ''],
            'applicants' => ($job = $owned(Job::class)) && !$job->applicants_unlocked_at ? [self::applicantUnlockPrice(), 'All applicant contacts for "' . \Illuminate\Support\Str::limit($job->title, 50) . '"'] : [0, ''],
            'feature_state' => ($profile = $owned(ServiceProviderProfile::class)) && $profile->region ? [self::stateFeaturePrice(), 'Featured in ' . $profile->region . ' (' . self::stateFeatureDays() . ' days)'] : [0, ''],
            default => [0, ''],
        };

        return $naira > 0 ? ['label' => $label, 'naira' => $naira] : null;
    }

    /** Where to send the member after paying, and what to tell them. */
    public static function destination(User $user, array $parts): ?array
    {
        return match ($parts[0]) {
            'post_credit' => [route('jobs.create'), 'Paid. You can post one more job now.'],
            'business' => [route('jobs.create'), 'Business plan active until ' . optional($user->fresh()->business_until)->format('j M') . '. You have ' . (int) $user->fresh()->post_credits . ' job posts ready, and every applicant\'s contacts are visible.'],
            'urgent' => [route('jobs.show', (int) ($parts[1] ?? 0)), 'Your job is now marked Urgent and shown first.'],
            'applicants' => [route('jobs.show', (int) ($parts[1] ?? 0)) . '#proposals', 'Unlocked. Every applicant\'s contact details are now visible.'],
            'feature_state' => [route('professional-services.edit-profile'), 'You\'re now featured first in your state.'],
            default => null,
        };
    }
}
