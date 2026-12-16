<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\RunsWebActions;
use App\Http\Controllers\BoostController;
use App\Http\Controllers\Controller;
use App\Models\BoostPackage;
use App\Models\Job;
use App\Models\ProfessionalService;
use App\Models\ServiceProviderProfile;
use App\Services\EmployerEarnings;
use App\Services\PlatformFeeCheckout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * SwiftKudi's own fees from the app, all through PlatformFeeCheckout (Swiftmynd Paystack merchant):
 * the same keys and prices as POST /fees/start and the Boost page. The app shows the returned
 * authorization_url inside its own checkout screen, then calls /fees/verify.
 */
class FeeController extends Controller
{
    use RunsWebActions;

    /** Employer fees, same whitelist as the website's /fees/start. */
    public function checkout(Request $request, PlatformFeeCheckout $checkout)
    {
        $data = $request->validate(['fee_key' => ['required', 'regex:/^(post_credit|business|urgent:\d+|applicants:\d+|feature_state:\d+)$/']]);
        $price = $checkout->price($request->user(), $data['fee_key']);
        abort_unless($price, 404, 'This is not available right now.');

        try {
            return response()->json(['authorization_url' => $checkout->start($request->user(), $data['fee_key']), 'label' => $price['label'], 'naira' => $price['naira']]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'Checkout is not available right now. No payment was taken; please try again shortly.'], 503);
        }
    }

    /**
     * After the checkout screen closes: settle this member's pending fees of the last day with
     * Paystack (same settle() as the website callback; the webhook remains the backstop).
     */
    public function verify(Request $request, \App\Services\PlatformFeeGateway $gateway, \App\Services\PlatformFeePayments $fees)
    {
        $user = $request->user();
        $paid = [];
        DB::table('platform_fee_purchases')->where('user_id', $user->id)->where('status', 'pending')
            ->where('created_at', '>=', now()->subDay())->get(['reference', 'fee_key'])
            ->each(function ($p) use ($gateway, $fees, &$paid) {
                try {
                    if ($fees->settle($p->reference, $gateway->verify($p->reference))) {
                        $paid[] = $p->fee_key;
                    }
                } catch (\Throwable $e) {
                    // Not paid yet, or Paystack unreachable.
                }
            });

        return response()->json(['paid' => $paid, 'user' => AuthController::profile($user->fresh())]);
    }

    /** Boost: active packages and the member's own listings that can be boosted. */
    public function boostOptions(Request $request)
    {
        $uid = $request->user()->id;
        $free = BoostController::freeFirstBoostPackage($request->user());

        return response()->json([
            'packages' => BoostPackage::where('is_active', true)->orderBy('price')->get()->map(fn ($p) => [
                'id' => $p->id, 'name' => $p->name, 'naira' => (int) round($p->price), 'days' => (int) $p->duration_days,
                'description' => $p->description ?? null, 'free_for_you' => $free && (int) $free->id === (int) $p->id,
            ]),
            'listings' => collect()
                ->merge(Job::where('user_id', $uid)->where('status', 'active')->latest()->limit(30)->get()->map(fn ($j) => ['type' => 'job', 'id' => $j->id, 'title' => $j->title]))
                ->merge(ProfessionalService::where('user_id', $uid)->where('status', ProfessionalService::STATUS_ACTIVE)->latest()->limit(30)->get()->map(fn ($s) => ['type' => 'service', 'id' => $s->id, 'title' => $s->title]))
                ->values(),
        ]);
    }

    /** Runs the website's BoostController@activate: free first Boost, or Paystack authorization_url. */
    public function boost(Request $request)
    {
        $request->validate(['package_id' => 'required|integer', 'target_type' => 'required|in:job,service', 'target_id' => 'required|integer']);
        $this->asWebMember($request);
        $out = $this->webResult($request, app(BoostController::class)->activate($request));
        abort_if(isset($out['error']) && !isset($out['authorization_url']), 422, $out['error'] ?? '');

        return response()->json($out);
    }

    /** Featured in your state: needs a provider profile with a state. */
    public function featureOptions(Request $request)
    {
        $p = ServiceProviderProfile::where('user_id', $request->user()->id)->first();

        return response()->json([
            'profile_id' => $p?->id,
            'state' => $p?->region,
            'featured_until' => optional($p?->featured_until)->toIso8601String(),
            'naira' => EmployerEarnings::stateFeaturePrice(),
            'days' => EmployerEarnings::stateFeatureDays(),
        ]);
    }
}
