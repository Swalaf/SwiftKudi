<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\Wallet;
use App\Services\PaymentGatewayService;
use App\Services\RevenueAggregator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    protected $paymentGatewayService;
    protected $revenueAggregator;

    public function __construct(PaymentGatewayService $paymentGatewayService, RevenueAggregator $revenueAggregator)
    {
        $this->paymentGatewayService = $paymentGatewayService;
        $this->revenueAggregator = $revenueAggregator;
    }

    /**
     * Initialize payment and redirect to gateway
     */
    public function initialize(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'currency' => 'nullable|string|in:NGN,USD,GBP,EUR',
        ]);

        $user = Auth::user();
        $amount = $request->input('amount');
        $currency = $request->input('currency', 'NGN');
        $wallet = $user->wallet ?? Wallet::create([
            'user_id' => $user->id,
            'withdrawable_balance' => 0,
            'promo_credit_balance' => 0,
            'total_earned' => 0,
            'total_spent' => 0,
            'pending_balance' => 0,
            'escrow_balance' => 0,
        ]);

        // Generate idempotency key for deposit
        $idempotencyKey = 'deposit_' . $user->id . '_' . $amount . '_' . md5($request->header('X-Request-Id', uniqid()));
        
        // Check for existing processed request
        $existingRecord = \App\Models\IdempotencyKey::where('key', $idempotencyKey)
            ->where('user_id', $user->id)
            ->first();
        
        if ($existingRecord && $existingRecord->response_status === 'success') {
            // Return existing successful response data
            return redirect()->route('wallet.index')
                ->with('info', 'This deposit has already been initiated.');
        }
        
        if ($existingRecord && isset($existingRecord->response_body['authorization_url'])) {
            // Return existing pending response
            return redirect()->away($existingRecord->response_body['authorization_url']);
        }

        // Generate unique reference
        $reference = 'DEP_' . strtoupper(uniqid());

        // Create pending transaction
        $transaction = Transaction::create([
            'wallet_id' => $wallet->id,
            'user_id' => $user->id,
            'type' => 'deposit',
            'amount' => $amount,
            'currency' => $currency,
            'payment_method' => 'gateway',
            'status' => 'pending',
            'reference' => $reference,
            'description' => 'Wallet deposit via payment gateway',
            'metadata' => json_encode([
                'payment_method' => 'gateway',
                'initiated_at' => now()->toIso8601String(),
            ]),
        ]);

        try {
            // Initialize payment through gateway service (old signature: User, amount, currency, description)
            $result = $this->paymentGatewayService->initializePayment(
                $user,
                $amount,
                $currency,
                'Wallet deposit via payment gateway'
            );

            if (!$result['success']) {
                throw new \Exception($result['message'] ?? 'Payment initialization failed');
            }

            // Update transaction with gateway reference
            $transaction->update([
                'reference' => $result['reference'],
                'metadata' => json_encode(array_merge(
                    json_decode($transaction->metadata, true) ?? [],
                    ['gateway_reference' => $result['reference']]
                )),
            ]);

            // Store idempotency record
            \App\Models\IdempotencyKey::updateOrCreate(
                ['key' => $idempotencyKey],
                [
                    'user_id' => $user->id,
                    'entity_type' => 'deposit',
                    'entity_id' => $transaction->id,
                    'method' => 'POST',
                    'request_hash' => [
                        'amount' => $amount,
                        'currency' => $currency,
                        'reference' => $result['reference'],
                    ],
                    'response_status' => 'success',
                    'response_body' => [
                        'success' => true,
                        'authorization_url' => $result['authorization_url'],
                        'reference' => $result['reference'],
                    ],
                    'expires_at' => now()->addHours(24),
                ]
            );

            // Redirect to payment authorization URL
            return redirect()->away($result['authorization_url']);

        } catch (\Exception $e) {
            Log::error('Payment initialization failed', [
                'user_id' => $user->id,
                'reference' => $reference,
                'error' => $e->getMessage(),
            ]);

            $transaction->update(['status' => 'failed']);

            return back()->with('error', 'Payment initialization failed: ' . $e->getMessage());
        }
    }

    /**
     * Handle payment callback from gateway
     */
    public function callback(Request $request)
    {
        $reference = $request->query('reference')
            ?? $request->input('reference')
            ?? $request->query('tx_ref')
            ?? $request->input('tx_ref')
            ?? $request->query('transaction_reference')
            ?? $request->input('transaction_reference');

        if (!$reference) {
            Log::warning('Payment callback received without reference', ['query' => $request->all()]);
            return redirect()->route('wallet.index')->with('error', 'Invalid payment reference.');
        }

        try {
            // Find transaction by reference
            $transaction = Transaction::where('reference', $reference)
                ->where('type', 'deposit')
                ->first();

            if (!$transaction) {
                Log::warning('Transaction not found for reference', ['reference' => $reference]);
                return redirect()->route('wallet.index')->with('error', 'Transaction not found.');
            }

            // Check if already processed (idempotency)
            if ($transaction->status === 'completed') {
                $redirectRoute = session('payment_success_redirect');
                if (!$redirectRoute && session()->has('task_creation_data')) {
                    $redirectRoute = route('tasks.create.resume');
                }

                if ($redirectRoute) {
                    session()->forget('payment_success_redirect');
                    return redirect($redirectRoute)->with('success', 'Payment already processed. Returning to your saved task form.');
                }

                return redirect()->route('wallet.index')->with('info', 'Payment already processed.');
            }

            // Check if this is a mock payment
            $isMockPayment = $request->query('mock') === 'true' || 
                            $request->input('mock') === 'true' ||
                            $this->paymentGatewayService->isMockMode();

            // Verify payment with gateway
            if ($isMockPayment) {
                // For mock payments, simulate successful verification
                $verificationData = $this->paymentGatewayService->verifyPayment($reference);
                $verificationData['mock_verified'] = true;
                Log::info('Mock payment callback processed', ['reference' => $reference]);
            } else {
                $verificationData = $this->paymentGatewayService->verifyPayment($reference);
            }

            if (!empty($verificationData['success'])) {
                app(\App\Services\DepositSettlement::class)->settle(
                    $transaction,
                    (float) ($verificationData['amount'] ?? $transaction->amount),
                    $verificationData['currency'] ?? $transaction->currency,
                    'callback',
                    (array) $verificationData
                );

                // Check for redirect after payment (e.g., task creation flow)
                $redirectRoute = session('payment_success_redirect');
                if (!$redirectRoute && session()->has('task_creation_data')) {
                    $redirectRoute = route('tasks.create.resume');
                }
                if ($redirectRoute) {
                    session()->forget('payment_success_redirect');
                    return redirect($redirectRoute)->with('success', '💰 Payment successful! Your wallet has been credited.');
                }

                return redirect()->route('wallet.index')->with('success', 'Payment successful! Your wallet has been credited.');

            } else {
                // Not paid (yet): leave it pending so the hourly Paystack check can settle or close it.
                app(\App\Services\DepositSettlement::class)->mark($transaction, 'pending', ['last_callback_check' => now()->toIso8601String()]);

                Log::warning('Payment verification failed', [
                    'reference' => $reference,
                    'response' => $verificationData,
                ]);

                return redirect()->route('wallet.index')->with('info', 'Your payment was not completed. If you were charged, your wallet will be credited automatically within the hour.');
            }

        } catch (\Exception $e) {
            Log::error('Payment callback processing failed', [
                'reference' => $reference,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Keep it pending: the hourly Paystack check confirms the payment and credits the wallet.
            return redirect()->route('wallet.index')->with('info', 'We are confirming your payment with Paystack. If you were charged, your wallet will be credited shortly.');
        }
    }

    /**
     * Handle Paystack webhook
     */
    public function paystackWebhook(Request $request)
    {
        // Verify webhook signature
        $signature = $request->header('x-paystack-signature');
        $body = $request->getContent();
        $secretKey = (new \App\Services\PaymentGatewayService('paystack'))->secretKey() ?: config('services.paystack.secret_key');

        if (!$signature || hash_hmac('sha512', $body, $secretKey) !== $signature) {
            Log::warning('Invalid Paystack webhook signature', ['ip' => $request->ip()]);
            return response()->json(['error' => 'Invalid signature'], 401);
        }

        $event = $request->input('event');
        $data = $request->input('data');

        Log::info('Paystack webhook received', ['event' => $event, 'reference' => $data['reference'] ?? null]);

        if ($event === 'charge.success') {
            try {
                $reference = $data['reference'];
                $transaction = Transaction::where('reference', $reference)->first();

                if ($transaction && $transaction->status === 'pending') {
                    $this->processWebhookPayment($transaction, $data, isset($data['amount']) ? $data['amount'] / 100 : null);
                }
            } catch (\Exception $e) {
                Log::error('Paystack webhook processing failed', ['error' => $e->getMessage()]);
            }
        }

        return response()->json(['status' => 'success']);
    }

    /**
     * Handle Kora webhook
     */
    public function koraWebhook(Request $request)
    {
        // Verify webhook signature
        $signature = $request->header('x-kora-signature');
        $body = $request->getContent();
        $secretKey = config('services.kora.secret_key');

        if (!$signature || hash_hmac('sha256', $body, $secretKey) !== $signature) {
            Log::warning('Invalid Kora webhook signature', ['ip' => $request->ip()]);
            return response()->json(['error' => 'Invalid signature'], 401);
        }

        $event = $request->input('event');
        $data = $request->input('data');

        Log::info('Kora webhook received', ['event' => $event, 'reference' => $data['reference'] ?? null]);

        if ($event === 'charge.success') {
            try {
                $reference = $data['reference'];
                $transaction = Transaction::where('reference', $reference)->first();

                if ($transaction && $transaction->status === 'pending') {
                    $this->processWebhookPayment($transaction, $data);
                }
            } catch (\Exception $e) {
                Log::error('Kora webhook processing failed', ['error' => $e->getMessage()]);
            }
        }

        return response()->json(['status' => 'success']);
    }

    /**
     * Handle Stripe webhook
     */
    public function stripeWebhook(Request $request)
    {
        $signature = $request->header('stripe-signature');
        $body = $request->getContent();
        $webhookSecret = config('services.stripe.webhook_secret');

        // If Stripe SDK is available, use it for signature verification
        $stripeWebhookClass = '\\Stripe\\Webhook';
        if (class_exists($stripeWebhookClass)) {
            try {
                $event = call_user_func([$stripeWebhookClass, 'constructEvent'], $body, $signature, $webhookSecret);
            } catch (\Exception $e) {
                Log::warning('Invalid Stripe webhook signature', ['error' => $e->getMessage()]);
                return response()->json(['error' => 'Invalid signature'], 401);
            }

            Log::info('Stripe webhook received', ['type' => $event->type]);

            if ($event->type === 'payment_intent.succeeded') {
                try {
                    $paymentIntent = $event->data->object;
                    $reference = $paymentIntent->metadata->reference ?? null;

                    if ($reference) {
                        $transaction = Transaction::where('reference', $reference)->first();

                        if ($transaction && $transaction->status === 'pending') {
                            $this->processWebhookPayment($transaction, [
                                'amount' => $paymentIntent->amount / 100,
                                'currency' => strtoupper($paymentIntent->currency),
                                'status' => 'success',
                            ]);
                        }
                    }
                } catch (\Exception $e) {
                    Log::error('Stripe webhook processing failed', ['error' => $e->getMessage()]);
                }
            }
        } else {
            // Fallback: basic signature verification without SDK
            Log::info('Stripe webhook received (SDK not installed)', ['has_signature' => !empty($signature)]);
            
            // Manual HMAC verification
            if ($signature && $webhookSecret) {
                $signatureParts = [];
                foreach (explode(',', $signature) as $part) {
                    list($key, $value) = explode('=', $part, 2);
                    $signatureParts[$key] = $value;
                }
                
                $timestamp = $signatureParts['t'] ?? '';
                $expectedSignature = $signatureParts['v1'] ?? '';
                $signedPayload = $timestamp . '.' . $body;
                $computedSignature = hash_hmac('sha256', $signedPayload, $webhookSecret);
                
                if (!hash_equals($computedSignature, $expectedSignature)) {
                    Log::warning('Invalid Stripe webhook signature (manual verification)');
                    return response()->json(['error' => 'Invalid signature'], 401);
                }
            }

            // Parse event manually
            $event = json_decode($body, true);
            Log::info('Stripe webhook event parsed', ['type' => $event['type'] ?? 'unknown']);

            if (($event['type'] ?? '') === 'payment_intent.succeeded') {
                try {
                    $paymentIntent = $event['data']['object'] ?? [];
                    $reference = $paymentIntent['metadata']['reference'] ?? null;

                    if ($reference) {
                        $transaction = Transaction::where('reference', $reference)->first();

                        if ($transaction && $transaction->status === 'pending') {
                            $this->processWebhookPayment($transaction, [
                                'amount' => ($paymentIntent['amount'] ?? 0) / 100,
                                'currency' => strtoupper($paymentIntent['currency'] ?? 'USD'),
                                'status' => 'success',
                            ]);
                        }
                    }
                } catch (\Exception $e) {
                    Log::error('Stripe webhook processing failed (manual)', ['error' => $e->getMessage()]);
                }
            }
        }

        return response()->json(['status' => 'success']);
    }

    /**
     * Process payment from webhook (idempotent)
     */
    /** $paidAmount is in major units (naira, dollars); when unknown the requested amount is assumed. */
    protected function processWebhookPayment(Transaction $transaction, array $data, ?float $paidAmount = null)
    {
        app(\App\Services\DepositSettlement::class)->settle(
            $transaction,
            $paidAmount ?? (float) $transaction->amount,
            $data['currency'] ?? $transaction->currency,
            'webhook',
            $data
        );
    }
}
