<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\ContractMilestone;
use App\Models\FinancialTransaction;
use App\Models\SystemSetting;
use App\Models\Wallet;
use App\Models\WalletLedger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Moves escrowed milestone money: release to the freelancer (less SwiftKudi's commission)
 * or refund to the client. Used by client approval, auto-release and admin dispute decisions.
 */
class ContractPayouts
{
    public static function commissionRate(): float
    {
        return max(0, min(50, (float) SystemSetting::getNumber('gig_commission_rate', 10)));
    }

    /** @return float the amount the freelancer received */
    public function release(Contract $contract, ContractMilestone $milestone, array $allowedStatuses, string $source): float
    {
        [$net, $fee] = DB::transaction(function () use ($contract, $milestone, $allowedStatuses, $source) {
            $locked = ContractMilestone::whereKey($milestone->id)->lockForUpdate()->firstOrFail();
            if (!in_array($locked->status, $allowedStatuses, true)) {
                throw ValidationException::withMessages(['milestone' => 'This milestone was already processed.']);
            }

            $amount = (float) $locked->amount;
            $fee = round($amount * self::commissionRate() / 100, 2);
            $net = round($amount - $fee, 2);

            $client = Wallet::where('user_id', $contract->client_id)->lockForUpdate()->firstOrFail();
            $freelancer = Wallet::firstOrCreate(['user_id' => $contract->freelancer_id], [
                'withdrawable_balance' => 0, 'promo_credit_balance' => 0, 'total_earned' => 0,
                'total_spent' => 0, 'pending_balance' => 0, 'escrow_balance' => 0,
            ]);
            $freelancer = Wallet::whereKey($freelancer->id)->lockForUpdate()->firstOrFail();

            if ((float) $client->escrow_balance < $amount) {
                throw ValidationException::withMessages(['milestone' => 'Escrow balance is lower than this milestone. Please contact support.']);
            }

            $client->escrow_balance = (float) $client->escrow_balance - $amount;
            $client->total_spent = (float) $client->total_spent + $amount;
            $client->save();
            WalletLedger::createEntry($client, WalletLedger::TYPE_ESCROW_RELEASE, $amount,
                (float) $client->withdrawable_balance, (float) $client->withdrawable_balance,
                (float) $client->promo_credit_balance, (float) $client->promo_credit_balance,
                'Milestone paid: ' . $locked->title, 'contract_milestone', $locked->id);

            // Gig pay is cash: all of it is withdrawable, none is converted to promo credit.
            $freelancer->addWithdrawable($net, 'contract_payment', 'Payment for ' . $locked->title . ' (' . $contract->contract_no . ')');

            if ($fee > 0) {
                FinancialTransaction::create([
                    'transaction_type' => 'revenue', 'category' => 'gig_commission', 'amount' => $fee, 'currency' => 'NGN',
                    'reference' => 'gig_commission_' . $locked->id, 'user_id' => $contract->freelancer_id,
                    'description' => self::commissionRate() . '% commission on milestone ' . $locked->id . ' (' . $contract->contract_no . ')',
                ]);
            }

            if ($locked->escrow) {
                $locked->escrow->forceFill(['platform_fee' => $fee])->save();
                $locked->escrow->release();
            }

            $locked->update([
                'status' => ContractMilestone::STATUS_RELEASED,
                'approved_at' => $locked->approved_at ?? now(),
                'released_at' => now(),
                'platform_fee' => $fee,
                'resolution_note' => $source === 'client' ? $locked->resolution_note : trim(($locked->resolution_note ?? '') . "\nReleased by " . $source . '.'),
            ]);

            $this->completeIfDone($contract);

            return [$net, $fee];
        });

        if ($fee > 0) {
            app(ReferralRewards::class)->rewardForFee($contract->freelancer, $fee, 'gig_commission');
        }

        return $net;
    }

    public function refund(Contract $contract, ContractMilestone $milestone, string $note): void
    {
        DB::transaction(function () use ($contract, $milestone, $note) {
            $locked = ContractMilestone::whereKey($milestone->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== ContractMilestone::STATUS_DISPUTED) {
                throw ValidationException::withMessages(['milestone' => 'Only disputed milestones can be refunded.']);
            }
            $amount = (float) $locked->amount;
            $client = Wallet::where('user_id', $contract->client_id)->lockForUpdate()->firstOrFail();
            if ((float) $client->escrow_balance < $amount) {
                throw ValidationException::withMessages(['milestone' => 'Escrow balance is lower than this milestone.']);
            }

            $before = (float) $client->withdrawable_balance;
            $client->escrow_balance = (float) $client->escrow_balance - $amount;
            $client->withdrawable_balance = $before + $amount;
            $client->save();
            WalletLedger::createEntry($client, WalletLedger::TYPE_ESCROW_REFUND, $amount, $before, (float) $client->withdrawable_balance,
                (float) $client->promo_credit_balance, (float) $client->promo_credit_balance,
                'Refund for milestone: ' . $locked->title, 'contract_milestone', $locked->id);

            if ($locked->escrow) {
                $locked->escrow->forceFill(['status' => 'cancelled'])->save();
            }
            $locked->update(['status' => ContractMilestone::STATUS_CANCELLED, 'resolution_note' => $note]);
            $this->completeIfDone($contract);
        });
    }

    private function completeIfDone(Contract $contract): void
    {
        $open = ContractMilestone::where('contract_id', $contract->id)
            ->whereNotIn('status', [ContractMilestone::STATUS_RELEASED, ContractMilestone::STATUS_CANCELLED])
            ->exists();
        $anyPaid = ContractMilestone::where('contract_id', $contract->id)->where('status', ContractMilestone::STATUS_RELEASED)->exists();

        if (!$open) {
            $contract->update(['status' => $anyPaid ? Contract::STATUS_COMPLETED : Contract::STATUS_CANCELLED, 'completed_at' => now()]);
        } elseif (!ContractMilestone::where('contract_id', $contract->id)->where('status', ContractMilestone::STATUS_DISPUTED)->exists()
            && $contract->status === Contract::STATUS_DISPUTED) {
            $contract->update(['status' => Contract::STATUS_ACTIVE]);
        }
    }
}
