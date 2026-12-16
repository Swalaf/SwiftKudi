<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\PlatformFeeCheckout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Verified badge: a member sends an ID and a selfie, pays a small review fee, and SwiftKudi
 * checks it by hand. Documents are deleted as soon as a decision is made.
 */
class VerifiedBadgeController extends Controller
{
    public const ID_TYPES = ['nin' => 'NIN slip or card', 'voters_card' => "Voter's card", 'drivers_licence' => "Driver's licence", 'passport' => 'International passport'];
    public const BUSINESS_TYPES = ['cac_rc' => 'CAC certificate (RC, limited company)', 'cac_bn' => 'CAC business name (BN)', 'other' => 'Other registration'];

    /** The member's latest check of one kind: 'person' (Verified badge) or 'employer' (Verified employer). */
    private function latest(int $userId, string $kind = 'person'): ?object
    {
        return DB::table('user_verifications')->where('user_id', $userId)->where('kind', $kind)->latest('id')->first();
    }

    /** A member rejected after paying may try once more without paying again. */
    private function hasFreeRetry(int $userId): bool
    {
        $paidRejected = DB::table('user_verifications')->where('user_id', $userId)->where('kind', 'person')->where('status', 'rejected')->count();
        $paidAttempts = DB::table('platform_fee_purchases')->where('user_id', $userId)->where('fee_key', 'like', 'verify:%')->where('status', 'paid')->count();

        return $paidRejected > 0 && $paidAttempts >= $paidRejected && $paidRejected < 2;
    }

    public function show(Request $request)
    {
        $user = $request->user();

        return view('verified.show', [
            'user' => $user,
            'latest' => $this->latest($user->id),
            'price' => PlatformFeeCheckout::verifiedPrice(),
            'business' => $this->latest($user->id, 'employer'),
            'businessPrice' => \App\Services\EmployerEarnings::employerVerifyPrice(),
            'businessTypes' => self::BUSINESS_TYPES,
            'freeRetry' => $this->hasFreeRetry($user->id),
            'idTypes' => self::ID_TYPES,
        ]);
    }

    public function submit(Request $request)
    {
        $user = $request->user();
        abort_if($user->isVerified(), 409, 'You are already verified.');
        $latest = $this->latest($user->id);
        if ($latest && $latest->status === 'pending') {
            return back()->with('info', 'Your documents are already with us for review.');
        }

        $data = $request->validate([
            'id_type' => 'required|in:' . implode(',', array_keys(self::ID_TYPES)),
            'id_last4' => ['required', 'regex:/^[A-Za-z0-9]{4}$/'],
            'id_document' => 'required|image|max:6144',
            'selfie' => 'required|image|max:6144',
            'consent' => 'accepted',
        ], [
            'id_last4.regex' => 'Enter the last 4 characters of your ID number.',
            'consent.accepted' => 'Please confirm the ID is yours and you agree to the check.',
        ]);

        $folder = 'verifications/' . $user->id;
        $free = PlatformFeeCheckout::verifiedPrice() <= 0 || $this->hasFreeRetry($user->id);

        // Replace any unpaid earlier attempt so old documents don't pile up.
        DB::table('user_verifications')->where('user_id', $user->id)->where('kind', 'person')->where('status', 'submitted')->get()
            ->each(fn ($old) => $this->forget($old));
        DB::table('user_verifications')->where('user_id', $user->id)->where('kind', 'person')->where('status', 'submitted')->delete();

        $id = DB::table('user_verifications')->insertGetId([
            'user_id' => $user->id,
            'id_type' => $data['id_type'],
            'id_number' => '••••' . strtoupper($data['id_last4']), // only the last 4 are kept
            'id_document_path' => $request->file('id_document')->store($folder, 'local'),
            'selfie_path' => $request->file('selfie')->store($folder, 'local'),
            'status' => $free ? 'pending' : 'submitted',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        if ($free) {
            return redirect()->route('verified.show')->with('success', 'Thanks! We\'ll review your documents, usually within 2 working days.');
        }

        try {
            return redirect()->away(app(PlatformFeeCheckout::class)->start($user, 'verify:' . $id));
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('verified.show')->with('error', 'Checkout is not available right now. Your documents are saved; please try paying again shortly.');
        }
    }

    public function pay(Request $request)
    {
        $latest = $this->latest($request->user()->id);
        abort_unless($latest && $latest->status === 'submitted', 404);

        try {
            return redirect()->away(app(PlatformFeeCheckout::class)->start($request->user(), 'verify:' . $latest->id));
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Checkout is not available right now. Please try again shortly.');
        }
    }

    /**
     * Verified employer: a business sends its registration certificate and the owner's ID, pays a
     * review fee, and SwiftKudi checks it by hand. Documents are deleted once a decision is made.
     */
    public function submitBusiness(Request $request)
    {
        $user = $request->user();
        abort_if($user->employer_verified_at, 409, 'Your business is already verified.');
        $latest = $this->latest($user->id, 'employer');
        if ($latest && $latest->status === 'pending') {
            return back()->with('info', 'Your business documents are already with us for review.');
        }
        $data = $request->validate([
            'business_name' => 'required|string|min:2|max:150',
            'business_type' => 'required|in:' . implode(',', array_keys(self::BUSINESS_TYPES)),
            'reg_last4' => ['required', 'regex:/^[A-Za-z0-9]{4}$/'],
            'certificate' => 'required|image|max:6144',
            'owner_id' => 'required|image|max:6144',
            'consent' => 'accepted',
        ], [
            'reg_last4.regex' => 'Enter the last 4 characters of the registration number.',
            'consent.accepted' => 'Please confirm the business is yours and you agree to the check.',
        ]);

        $folder = 'verifications/' . $user->id;
        $free = \App\Services\EmployerEarnings::employerVerifyPrice() <= 0;
        $old = DB::table('user_verifications')->where('user_id', $user->id)->where('kind', 'employer')->where('status', 'submitted');
        (clone $old)->get()->each(fn ($row) => $this->forget($row));
        (clone $old)->delete();

        $id = DB::table('user_verifications')->insertGetId([
            'user_id' => $user->id, 'kind' => 'employer', 'business_name' => $data['business_name'],
            'id_type' => $data['business_type'], 'id_number' => '••••' . strtoupper($data['reg_last4']),
            'id_document_path' => $request->file('certificate')->store($folder, 'local'),
            'selfie_path' => $request->file('owner_id')->store($folder, 'local'),
            'status' => $free ? 'pending' : 'submitted', 'created_at' => now(), 'updated_at' => now(),
        ]);
        if ($free) {
            return redirect()->route('verified.show')->with('success', 'Thanks! We\'ll review your business documents, usually within 2 working days.');
        }

        return $this->checkoutBusiness($user, $id);
    }

    public function payBusiness(Request $request)
    {
        $latest = $this->latest($request->user()->id, 'employer');
        abort_unless($latest && $latest->status === 'submitted', 404);

        return $this->checkoutBusiness($request->user(), $latest->id);
    }

    private function checkoutBusiness(User $user, int $id)
    {
        try {
            return redirect()->away(app(PlatformFeeCheckout::class)->start($user, 'verify_employer:' . $id));
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('verified.show')->with('error', 'Checkout is not available right now. Your documents are saved; please try paying again shortly.');
        }
    }

    // ---- Admin ----

    public function adminIndex(Request $request)
    {
        $status = $request->query('status', 'pending');
        $items = DB::table('user_verifications as v')->join('users as u', 'u.id', '=', 'v.user_id')
            ->where('v.status', $status)
            ->select('v.*', 'u.name', 'u.email', 'u.primary_trade', 'u.city', 'u.state')
            ->orderBy('v.updated_at')->paginate(20)->withQueryString();

        return view('admin.verifications', ['items' => $items, 'status' => $status, 'idTypes' => self::ID_TYPES, 'businessTypes' => self::BUSINESS_TYPES]);
    }

    public function adminDocument(int $id, string $which)
    {
        abort_unless(in_array($which, ['id', 'selfie'], true), 404);
        $row = DB::table('user_verifications')->find($id);
        $path = $row ? ($which === 'id' ? $row->id_document_path : $row->selfie_path) : null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function adminDecide(Request $request, int $id)
    {
        $data = $request->validate(['decision' => 'required|in:approve,reject', 'reason' => 'required_if:decision,reject|nullable|string|max:500']);
        $row = DB::table('user_verifications')->where('id', $id)->where('status', 'pending')->first();
        abort_unless($row, 404);
        $user = User::findOrFail($row->user_id);
        $approve = $data['decision'] === 'approve';

        DB::transaction(function () use ($row, $user, $approve, $data, $request) {
            DB::table('user_verifications')->where('id', $row->id)->update([
                'status' => $approve ? 'verified' : 'rejected',
                'id_verified_at' => $approve ? now() : null,
                'rejection_reason' => $approve ? null : $data['reason'],
                'verified_by' => $request->user()->id,
                'id_document_path' => null, 'selfie_path' => null,
                'updated_at' => now(),
            ]);
            if ($approve) {
                $user->forceFill([($row->kind ?? 'person') === 'employer' ? 'employer_verified_at' : 'verified_at' => now()])->save();
            }
            DB::table('admin_operation_events')->insert(['user_id' => $request->user()->id, 'action' => 'verification.' . $data['decision'],
                'subject' => 'user:' . $user->id, 'note' => $data['reason'] ?? 'Approved', 'created_at' => now()]);
        });
        $this->forget($row); // ID images are not kept after a decision

        $employer = ($row->kind ?? 'person') === 'employer';
        app(\App\Services\NotificationDispatchService::class)->sendToUser($user,
            $approve ? ($employer ? 'Your business is Verified ✓' : 'You\'re Verified ✓') : ($employer ? 'We couldn\'t verify your business' : 'We couldn\'t verify your ID'),
            $approve ? ($employer ? 'The Verified employer badge now shows on your job posts.' : 'Your Verified badge now shows on your profile, services and proposals.')
                : 'Reason: ' . $data['reason'] . ($employer ? ' You can send new documents.' : ' You can send new photos once at no extra cost.'),
            \App\Models\Notification::TYPE_SYSTEM, ['action_url' => route('verified.show')]);

        return back()->with('success', $approve ? 'Approved. The member now has the Verified badge.' : 'Rejected. The member has been told why.');
    }

    private function forget(object $row): void
    {
        foreach (['id_document_path', 'selfie_path'] as $column) {
            if (!empty($row->{$column})) {
                Storage::disk('local')->delete($row->{$column});
            }
        }
    }
}
