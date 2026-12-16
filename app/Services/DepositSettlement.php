<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * The one place a deposit is credited. Browser return, Paystack webhook and the hourly
 * reconciliation all come here, so a payment is credited exactly once, at the amount the
 * member asked to deposit (Paystack's fee, when the customer pays it, is not credited).
 */
class DepositSettlement
{
    public const PENDING = 'pending';
    public const COMPLETED = 'completed';
    public const FAILED = 'failed';
    public const ABANDONED = 'abandoned';

    /** @return bool true when this call credited the wallet */
    public function settle(Transaction $transaction, float $paidAmount, ?string $currency, string $source, array $gatewayData = []): bool
    {
        return DB::transaction(function () use ($transaction, $paidAmount, $currency, $source, $gatewayData) {
            $locked = Transaction::whereKey($transaction->id)->lockForUpdate()->first();
            if (!$locked || $locked->status === self::COMPLETED) {
                return false;
            }

            $requested = (float) $locked->amount;
            $paidNgn = ($currency && strtoupper($currency) !== 'NGN')
                ? (float) app(PaymentGatewayService::class)->convertToNgn($paidAmount, $currency)
                : $paidAmount;

            // Never credit more than was asked for, and never credit a short payment as if it were full.
            if ($paidNgn + 0.01 < $requested) {
                Log::warning('Deposit paid less than requested; not credited', ['transaction_id' => $locked->id, 'requested' => $requested, 'paid' => $paidNgn]);
                $locked->update(['status' => self::FAILED, 'metadata' => $this->meta($locked, ['short_payment' => $paidNgn, 'checked_by' => $source])]);
                return false;
            }

            $wallet = Wallet::firstOrCreate(['user_id' => $locked->user_id], [
                'withdrawable_balance' => 0, 'promo_credit_balance' => 0, 'total_earned' => 0,
                'total_spent' => 0, 'pending_balance' => 0, 'escrow_balance' => 0,
            ]);
            $wallet = Wallet::whereKey($wallet->id)->lockForUpdate()->first();
            $wallet->addWithdrawable($requested, 'deposit', 'Deposit confirmed (' . $source . ')');

            $locked->update([
                'status' => self::COMPLETED,
                'completed_at' => now(),
                'metadata' => $this->meta($locked, [
                    'verified_at' => now()->toIso8601String(),
                    'verified_by' => $source,
                    'paid_amount' => $paidNgn,
                    'gateway_response' => array_intersect_key($gatewayData, array_flip(['status', 'amount', 'currency', 'channel', 'paid_at', 'fees', 'gateway_response'])),
                ]),
            ]);

            Log::info('Deposit credited', ['transaction_id' => $locked->id, 'user_id' => $locked->user_id, 'amount' => $requested, 'source' => $source]);

            return true;
        });
    }

    public function mark(Transaction $transaction, string $status, array $extra = []): void
    {
        $transaction->update(['status' => $status, 'metadata' => $this->meta($transaction, $extra)]);
    }

    /** Merge into the stored details whether they come back as an array or as legacy JSON text. */
    public function meta(Transaction $transaction, array $extra): array
    {
        $current = $transaction->metadata;
        if (is_string($current)) {
            $current = json_decode($current, true);
        }

        return array_merge(is_array($current) ? $current : [], $extra);
    }
}
