<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\RunsWebActions;
use App\Http\Controllers\Controller;
use App\Http\Controllers\VerifiedBadgeController;
use App\Services\PlatformFeeCheckout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Verified badge from the app. Submitting and paying run the website's VerifiedBadgeController,
 * so documents are stored the same way and the ₦ fee goes through PlatformFeeCheckout (Paystack).
 */
class VerifiedController extends Controller
{
    use RunsWebActions;

    public function show(Request $request)
    {
        $user = $request->user();
        $latest = DB::table('user_verifications')->where('user_id', $user->id)->where('kind', 'person')->latest('id')->first();

        return response()->json([
            'verified' => $user->isVerified(),
            'price' => PlatformFeeCheckout::verifiedPrice(),
            'id_types' => VerifiedBadgeController::ID_TYPES,
            'business_types' => VerifiedBadgeController::BUSINESS_TYPES,
            'business_price' => \App\Services\EmployerEarnings::employerVerifyPrice(),
            'employer_verified' => (bool) $user->employer_verified_at,
            'business_latest' => ($b = DB::table('user_verifications')->where('user_id', $user->id)->where('kind', 'employer')->latest('id')->first())
                ? ['status' => $b->status, 'business_name' => $b->business_name ?? null, 'note' => $b->rejection_reason ?? null] : null,
            // submitted = documents in, waiting for payment; pending = with our team; approved/rejected = decided
            'latest' => $latest ? ['status' => $latest->status, 'id_type' => $latest->id_type, 'note' => $latest->rejection_reason ?? null, 'created_at' => $latest->created_at] : null,
        ]);
    }

    /** Multipart: id_type, id_last4, id_document, selfie, consent. → { message } or { authorization_url }. */
    public function submit(Request $request)
    {
        $this->asWebMember($request);
        $res = app(VerifiedBadgeController::class)->submit($request);

        return response()->json($this->webResult($request, $res) + ['ok' => true]);
    }

    /** Verified employer (multipart: business_name, business_type, reg_last4, certificate, owner_id, consent). */
    public function submitBusiness(Request $request)
    {
        $this->asWebMember($request);
        $res = app(VerifiedBadgeController::class)->submitBusiness($request);

        return response()->json($this->webResult($request, $res) + ['ok' => true]);
    }

    /** Pay for documents already submitted. → { authorization_url } */
    public function pay(Request $request)
    {
        $this->asWebMember($request);
        $res = app(VerifiedBadgeController::class)->pay($request);
        $out = $this->webResult($request, $res);
        abort_if(isset($out['error']), 503, $out['error'] ?? '');

        return response()->json($out);
    }

    /** After Paystack: settle this member's pending verify fees (same as the website callback). */
    public function verifyPayment(Request $request, \App\Services\PlatformFeeGateway $gateway, \App\Services\PlatformFeePayments $fees)
    {
        DB::table('platform_fee_purchases')->where('user_id', $request->user()->id)->where('fee_key', 'like', 'verify:%')
            ->where('status', 'pending')->where('created_at', '>=', now()->subDay())->pluck('reference')
            ->each(function ($ref) use ($gateway, $fees) {
                try {
                    $fees->settle($ref, $gateway->verify($ref));
                } catch (\Throwable $e) {
                    // Not paid yet; the webhook still settles it.
                }
            });

        return $this->show($request);
    }
}
