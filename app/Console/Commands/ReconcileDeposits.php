<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use App\Services\DepositSettlement;
use App\Services\NotificationDispatchService;
use App\Services\PaymentGatewayService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Hourly safety net for deposits: asks Paystack about every pending deposit, credits any that
 * were paid but missed, closes abandoned ones and sends one friendly reminder.
 */
class ReconcileDeposits extends Command
{
    protected $signature = 'payments:reconcile {--dry-run : Report only} {--no-reminders : Do not message members}';
    protected $description = 'Confirm pending Paystack deposits, credit missed payments and remind people who abandoned';

    public function handle(DepositSettlement $settlement): int
    {
        $gateway = new PaymentGatewayService('paystack');
        if (!$gateway->secretKey()) {
            $this->warn('Paystack is not configured; nothing checked.');
            return 0;
        }

        $dry = (bool) $this->option('dry-run');
        $counts = ['credited' => 0, 'abandoned' => 0, 'failed' => 0, 'still_open' => 0, 'reminded' => 0];

        // Give people 30 minutes to finish paying before we look.
        Transaction::where('type', 'deposit')->where('status', DepositSettlement::PENDING)
            ->where('created_at', '<=', now()->subMinutes(30))
            ->orderBy('id')
            ->each(function (Transaction $deposit) use ($gateway, $settlement, $dry, &$counts) {
                try {
                    $result = $gateway->lookupPaystack((string) $deposit->reference);
                } catch (\Throwable $e) {
                    Log::warning('Deposit reconciliation lookup failed', ['transaction_id' => $deposit->id, 'error' => $e->getMessage()]);
                    $counts['still_open']++;
                    return;
                }

                if ($result['found'] && $result['status'] === 'success') {
                    $counts['credited']++;
                    if (!$dry) {
                        $settlement->settle($deposit, (float) $result['amount'], $result['currency'], 'hourly-check', $result['data']);
                    }
                    return;
                }

                $closed = !$result['found']
                    ? ($deposit->created_at->lt(now()->subDay()) ? DepositSettlement::FAILED : null)
                    : (in_array($result['status'], ['abandoned', 'failed', 'reversed'], true) && $deposit->created_at->lt(now()->subHour())
                        ? ($result['status'] === 'abandoned' ? DepositSettlement::ABANDONED : DepositSettlement::FAILED) : null);

                if (!$closed) {
                    $counts['still_open']++;
                    return;
                }

                $counts[$closed]++;
                if ($dry) {
                    return;
                }
                $settlement->mark($deposit, $closed, ['closed_by' => 'hourly-check', 'paystack_status' => $result['status'] ?? 'not_found']);

                // Wallet top-ups are closed in profit-only mode, so there is nothing to remind people to finish.
                if ($closed === DepositSettlement::ABANDONED && !$this->option('no-reminders') && !\App\Services\PlatformFeePayments::only() && $this->shouldRemind($deposit)) {
                    $this->remind($deposit, $settlement);
                    $counts['reminded']++;
                }
            });

        foreach ($counts as $label => $n) {
            $this->line(str_pad(str_replace('_', ' ', $label), 12) . $n);
        }

        return 0;
    }

    /** One reminder per person per week, only for recent attempts and only if they haven't paid since. */
    private function shouldRemind(Transaction $deposit): bool
    {
        if ($deposit->created_at->lt(now()->subDays(3)) || !$deposit->user) {
            return false;
        }
        $paidSince = Transaction::where('user_id', $deposit->user_id)->where('type', 'deposit')
            ->where('status', DepositSettlement::COMPLETED)->where('created_at', '>', $deposit->created_at)->exists();
        $remindedRecently = Transaction::where('user_id', $deposit->user_id)->where('type', 'deposit')
            ->where('created_at', '>=', now()->subDays(7))->get()
            ->contains(fn ($t) => !empty($t->metadata['reminder_sent_at'] ?? null));

        return !$paidSince && !$remindedRecently;
    }

    private function remind(Transaction $deposit, DepositSettlement $settlement): void
    {
        $amount = '₦' . number_format((float) $deposit->amount);
        app(NotificationDispatchService::class)->sendToUser(
            $deposit->user,
            'Your ' . $amount . ' top-up didn’t go through',
            'No money was taken. If something interrupted you, you can finish in a minute. Your wallet keeps every naira you add, '
                . 'and you can use it for the Pass, Boost or hiring with payment protection.',
            \App\Models\Notification::TYPE_SYSTEM,
            ['action_url' => route('wallet.deposit', ['amount' => (int) $deposit->amount])],
            'notify_payment_reminders'
        );
        $settlement->mark($deposit, DepositSettlement::ABANDONED, ['reminder_sent_at' => now()->toIso8601String()]);
    }
}
