<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\PlatformFeeCheckout;
use App\Services\SwiftKudiPass;
use Illuminate\Http\Request;

/**
 * Pass for the app. Checkout reuses PlatformFeeCheckout, so the money goes straight to the
 * Swiftmynd Paystack merchant exactly like POST /pass. The app opens authorization_url in the
 * browser; Paystack returns to /platform-fees/callback, then the app refreshes GET /me.
 */
class PassController extends Controller
{
    public function show(Request $request, SwiftKudiPass $pass)
    {
        return response()->json([
            'enabled' => $pass->enabled(),
            'plans' => array_values(array_filter([
                $pass->weekEnabled() ? ['plan' => 'week', 'naira' => (int) round($pass->weekPrice()), 'days' => $pass->weekDays()] : null,
                $pass->enabled() ? ['plan' => 'month', 'naira' => (int) round($pass->price()), 'days' => $pass->days()] : null,
            ])),
            'user' => AuthController::profile($request->user())['pass'],
        ]);
    }

    public function checkout(Request $request, SwiftKudiPass $pass, PlatformFeeCheckout $checkout)
    {
        abort_unless($pass->enabled() && \App\Services\PlatformFeePayments::only(), 404);
        $v = $request->validate(['plan' => ['required', 'in:week,month']]);
        $key = $v['plan'] === 'week' && $pass->weekEnabled() ? 'pass_week' : 'pass';

        try {
            return response()->json(['authorization_url' => $checkout->start($request->user(), $key)]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'Checkout is not available right now. No payment was taken; please try again shortly.'], 503);
        }
    }

    /**
     * The app's browser has no website session, so /platform-fees/callback can't confirm the
     * payment there. After checkout the app calls this to verify the member's pending Pass
     * payments with Paystack (same settle() as the callback; the webhook remains the backstop).
     */
    public function verify(Request $request, \App\Services\PlatformFeeGateway $gateway, \App\Services\PlatformFeePayments $fees)
    {
        $user = $request->user();
        $pending = \Illuminate\Support\Facades\DB::table('platform_fee_purchases')->where('user_id', $user->id)
            ->whereIn('fee_key', ['pass', 'pass_week'])->where('status', 'pending')
            ->where('created_at', '>=', now()->subDay())->pluck('reference');
        foreach ($pending as $ref) {
            try {
                $fees->settle($ref, $gateway->verify($ref));
            } catch (\Throwable $e) {
                // Not paid yet, or Paystack unreachable: the webhook and the re-check job still settle it.
            }
        }

        return response()->json(['user' => AuthController::profile($user->fresh())]);
    }
}
