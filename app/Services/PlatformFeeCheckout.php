<?php

namespace App\Services;

use App\Models\BoostPackage;
use App\Models\JobApplication;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Prices and starts every SwiftKudi fee checkout. Fees go straight to SwiftKudi's own Paystack
 * merchant; nothing is credited to a wallet and no customer money is held.
 *
 * Fee keys: activation | pass | pass_week | verify:{id} | verify_employer:{id} | boost:{package}:{type}:{target}
 * | hire:{application} | post_credit | business | urgent:{job} | applicants:{job} | feature_state:{profile}
 */
class PlatformFeeCheckout
{
    public static function hireFee(float $agreedAmount): int
    {
        $percent = max(0, (float) SystemSetting::getNumber('hire_fee_percent', 5));
        if ($percent <= 0) {
            return 0;
        }
        $fee = $agreedAmount * $percent / 100;
        $fee = max($fee, (float) SystemSetting::getNumber('hire_fee_min', 500));
        $max = (float) SystemSetting::getNumber('hire_fee_max', 20000);

        return (int) round($max > 0 ? min($fee, $max) : $fee);
    }

    /** @return array{label: string, naira: int} or null when the fee is not available */
    public function price(User $user, string $feeKey): ?array
    {
        $parts = explode(':', $feeKey);

        return match ($parts[0]) {
            'activation' => ($naira = (int) round(SystemSetting::getActivationFee())) > 0 ? ['label' => 'Account activation', 'naira' => $naira] : null,
            'pass' => app(SwiftKudiPass::class)->enabled()
                ? ['label' => 'SwiftKudi Pass (' . app(SwiftKudiPass::class)->days() . ' days)', 'naira' => (int) round(app(SwiftKudiPass::class)->price())] : null,
            'pass_week' => app(SwiftKudiPass::class)->weekEnabled()
                ? ['label' => 'SwiftKudi Pass (' . app(SwiftKudiPass::class)->weekDays() . ' days)', 'naira' => (int) round(app(SwiftKudiPass::class)->weekPrice())] : null,
            'verify' => $this->verifyPrice($user, (int) ($parts[1] ?? 0)),
            'verify_employer' => $this->verifyEmployerPrice($user, (int) ($parts[1] ?? 0)),
            'post_credit', 'business', 'urgent', 'applicants', 'feature_state' => EmployerEarnings::price($user, $parts),
            'boost' => $this->boostPrice($parts),
            'hire' => $this->hirePrice($user, (int) ($parts[1] ?? 0)),
            default => null,
        };
    }

    public static function verifiedPrice(): int
    {
        return (int) round(max(0, (float) SystemSetting::getNumber('verified_badge_price', 1000)));
    }

    private function verifyPrice(User $user, int $verificationId): ?array
    {
        $owned = DB::table('user_verifications')->where('id', $verificationId)->where('user_id', $user->id)->where('kind', 'person')->where('status', 'submitted')->exists();

        return $owned && self::verifiedPrice() > 0 ? ['label' => 'Verified badge review', 'naira' => self::verifiedPrice()] : null;
    }

    private function verifyEmployerPrice(User $user, int $verificationId): ?array
    {
        $owned = DB::table('user_verifications')->where('id', $verificationId)->where('user_id', $user->id)
            ->where('kind', 'employer')->where('status', 'submitted')->exists();

        return $owned && EmployerEarnings::employerVerifyPrice() > 0 ? ['label' => 'Verified employer review', 'naira' => EmployerEarnings::employerVerifyPrice()] : null;
    }

    private function boostPrice(array $parts): ?array
    {
        $package = BoostPackage::where('is_active', true)->find((int) ($parts[1] ?? 0));

        return $package && count($parts) === 4 ? ['label' => $package->name . ' (' . $package->duration_days . ' days)', 'naira' => (int) round($package->price)] : null;
    }

    private function hirePrice(User $user, int $applicationId): ?array
    {
        $application = JobApplication::with('job')->find($applicationId);
        if (!$application || !$application->job || (int) $application->job->user_id !== (int) $user->id) {
            return null;
        }
        $agreed = (float) ($application->proposal_amount ?: $application->job->budget_max ?: $application->job->budget_min ?: 0);
        $fee = self::hireFee($agreed);

        return $fee > 0 ? ['label' => 'Hiring fee for "' . \Illuminate\Support\Str::limit($application->job->title, 60) . '"', 'naira' => $fee] : null;
    }

    /** Create (or reuse) a pending purchase and return the Paystack checkout URL. */
    public function start(User $user, string $feeKey): string
    {
        $price = $this->price($user, $feeKey);
        abort_unless($price && $price['naira'] > 0, 422, 'This fee is not available right now.');

        $purchase = DB::transaction(function () use ($user, $feeKey, $price) {
            User::whereKey($user->id)->lockForUpdate()->first();
            $existing = DB::table('platform_fee_purchases')->where('user_id', $user->id)->where('fee_key', $feeKey)
                ->where('status', 'pending')->where('amount_minor', $price['naira'] * 100)->first();
            if ($existing) {
                return $existing;
            }
            $id = DB::table('platform_fee_purchases')->insertGetId([
                'user_id' => $user->id, 'fee_key' => $feeKey, 'amount_minor' => $price['naira'] * 100, 'currency' => 'NGN',
                'reference' => 'SKF_' . Str::uuid(), 'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
            ]);

            return DB::table('platform_fee_purchases')->find($id);
        });

        $url = $purchase->authorization_url ?: app(PlatformFeeGateway::class)->initialize($purchase, $user);
        DB::table('platform_fee_purchases')->where('id', $purchase->id)->update(['authorization_url' => $url, 'updated_at' => now()]);

        return $url;
    }

    public static function label(string $feeKey): string
    {
        return match (explode(':', $feeKey)[0]) {
            'activation' => 'Account activation',
            'pass', 'pass_week' => 'SwiftKudi Pass',
            'verify' => 'Verified badge',
            'verify_employer' => 'Verified employer',
            'post_credit' => 'Extra job post',
            'business' => 'Business plan',
            'urgent' => 'Urgent tag',
            'applicants' => 'Applicant contacts',
            'feature_state' => 'Featured in your state',
            'boost' => 'Listing boost',
            'hire' => 'Hiring fee',
            default => 'SwiftKudi fee',
        };
    }
}
