<?php

namespace App\Http\Controllers;

use App\Services\SwiftKudiPass;
use Illuminate\Http\Request;

class PassController extends Controller
{
    public function show(Request $request, SwiftKudiPass $pass)
    {
        if (!$pass->enabled()) {
            return redirect()->route('opportunities.index')->with('success', 'SwiftKudi is free: apply, message and post as much as you like.');
        }
        $user = $request->user();
        $usage = collect(SwiftKudiPass::ACTIONS)->map(fn ($config, $action) => [
            'label' => $config[2],
            'used' => $pass->used($user, $action),
            'allowance' => $pass->allowance($action),
        ]);

        return view('pass.show', [
            'pass' => $pass,
            'active' => $pass->isActive($user),
            'expires' => $user->pass_expires_at,
            'usage' => $usage,
            'reason' => $request->query('for'),
            // Where to come back to after paying: the page that sent the member here.
            'return' => str_starts_with((string) $request->query('return'), url('/') . '/') ? (string) $request->query('return') : url()->previous(),
            'balance' => (float) optional($user->wallet)->withdrawable_balance + (float) optional($user->wallet)->promo_credit_balance,
        ]);
    }

    public function purchase(Request $request, SwiftKudiPass $pass)
    {
        if (!$pass->enabled()) {
            return redirect()->route('opportunities.index')->with('success', 'SwiftKudi is free: no Pass needed.');
        }
        // Profit-only mode: the Pass is paid straight to SwiftKudi via Paystack and starts once payment is verified.
        if (\App\Services\PlatformFeePayments::only()) {
            abort_unless($pass->enabled(), 404);
            try {
                $plan = $request->input('plan') === 'week' && $pass->weekEnabled() ? 'pass_week' : 'pass';
                // After Paystack, bring the member back to the job, service or form they were on.
                $return = (string) $request->input('return');
                if ($return !== '' && str_starts_with($return, url('/') . '/') && !str_contains($return, '/pass')) {
                    $request->session()->put('pass_return', $return);
                }
                return redirect()->away(app(\App\Services\PlatformFeeCheckout::class)->start($request->user(), $plan));
            } catch (\Throwable $e) {
                report($e);
                return back()->with('error', 'Checkout is not available right now. No payment was taken; please try again shortly.');
            }
        }

        $result = $pass->purchase($request->user());

        if (!$result['success'] && !empty($result['needs_deposit'])) {
            return redirect()->route('wallet.deposit')->with('info', $result['message']);
        }

        return redirect()->to($request->input('return') && str_starts_with($request->input('return'), url('/')) ? $request->input('return') : route('pass.show'))
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }
}
