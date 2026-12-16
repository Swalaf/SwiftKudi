<?php

namespace App\Services;

use App\Models\Referral;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * A referrer is paid once, only after the member they referred pays SwiftKudi a fee,
 * and never more than that fee (the reward comes out of it).
 */
class ReferralRewards
{
    public static function amount(): float
    {
        return SystemSetting::getReferralBonusAmount();
    }

    public function referrerFor(User $member): ?User
    {
        if ($member->referredBy) {
            return $member->referredBy;
        }

        return Referral::where('referred_user_id', $member->id)->first()?->user;
    }

    /**
     * Call after a fee has been taken from $payer. Returns the reward paid (0 if none).
     */
    public function rewardForFee(User $payer, float $fee, string $source, ?User $referrer = null, bool $activation = false): float
    {
        $referrer = $referrer ?? $this->referrerFor($payer);
        if (!$referrer || $referrer->id === $payer->id) {
            return 0.0;
        }

        return DB::transaction(function () use ($payer, $fee, $source, $referrer, $activation) {
            $referral = Referral::where('user_id', $referrer->id)->where('referred_user_id', $payer->id)->lockForUpdate()->first()
                ?? new Referral(['user_id' => $referrer->id, 'referred_user_id' => $payer->id]);

            if (!$referral->exists) {
                $referral->referral_code = $referrer->referral_code ?: Referral::generateReferralCode($referrer->id);
                $referral->referred_email = $payer->email;
            }
            $referral->is_registered = true;
            if ($activation) {
                $referral->is_activated = true;
            }

            $bonus = 0.0;
            if ($fee > 0 && (float) $referral->reward_earned <= 0 && $referrer->wallet) {
                $bonus = round(min(self::amount(), $fee), 2);
                if ($bonus > 0) {
                    $referrer->wallet->addWithdrawable($bonus, 'referral_bonus', 'Referral reward: ' . $payer->name . ' paid their first SwiftKudi fee');
                    $referral->reward_earned = $bonus;
                    Log::info('Referral reward paid', ['referrer_id' => $referrer->id, 'referred_id' => $payer->id, 'fee' => $fee, 'source' => $source, 'bonus' => $bonus]);
                }
            }

            $referral->save();

            return $bonus;
        });
    }
}
