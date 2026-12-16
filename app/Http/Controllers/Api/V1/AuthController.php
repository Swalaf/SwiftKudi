<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Models\User;
use App\Services\SwiftKudiPass;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;

/**
 * Token sign-in for the mobile app. Each device gets its own Sanctum token named after it,
 * so signing out on one phone never signs the member out elsewhere.
 */
class AuthController extends GoogleAuthController
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:100'],
        ]);

        $user = User::where('email', $data['email'])->first();
        if (!$user || !Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }
        if ($user->is_admin) {
            throw ValidationException::withMessages(['email' => 'Admin accounts use the admin panel on the website only.']);
        }

        return $this->issue($user, $data['device_name']);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255', 'not_regex:/[<>]/'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'phone' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'terms' => ['accepted'],
            'device_name' => ['required', 'string', 'max:100'],
        ]);

        $user = User::create([
            'name' => trim($data['name']),
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
        ]);
        if (empty($user->referral_code)) {
            $user->referral_code = User::generateReferralCode($user->name ?? $user->email);
            $user->save();
        }

        event(new Registered($user));

        return $this->issue($user, $data['device_name'], 201);
    }

    /** Google ID token from the app's Google Sign-In (serverClientId = the website's client ID). */
    public function google(Request $request)
    {
        $data = $request->validate([
            'id_token' => ['required', 'string', 'max:4096'],
            'device_name' => ['required', 'string', 'max:100'],
        ]);

        abort_unless($this->enabled(), 400, 'Google sign-in is not available at the moment.');
        $claims = $this->verifiedIdToken($data['id_token']);
        abort_unless($claims, 401, 'Google sign-in failed. Please try again.');

        $user = $this->findOrCreateUser($claims['email'], $claims['name'] ?? null, $claims['sub'], $claims['picture'] ?? null);

        return $this->issue($user, $data['device_name']);
    }

    /** Same reset email as the website; the answer never says whether the address exists. */
    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        \Illuminate\Support\Facades\Password::sendResetLink($request->only('email'));

        return response()->json(['message' => 'If that email has an account, a reset link is on its way. Check your inbox and spam folder.']);
    }

    /**
     * Delete my account from the app (required by Apple and Google), same effect as the
     * website's DashboardController@deleteAccount. Password accounts confirm with the
     * password; Google-only accounts (no password) confirm by typing DELETE.
     */
    public function destroy(Request $request)
    {
        $user = $request->user();
        $data = $request->validate(['password' => ['nullable', 'string'], 'confirm' => ['nullable', 'string']]);
        $ok = $user->google_id && strtoupper(trim((string) ($data['confirm'] ?? ''))) === 'DELETE'
            || (!empty($data['password']) && Hash::check($data['password'], $user->password));
        if (!$ok) {
            throw ValidationException::withMessages(['password' => $user->google_id ? 'Type DELETE to confirm.' : 'That password is not right.']);
        }
        $user->tokens()->delete();
        $user->delete();

        return response()->json(['success' => true, 'message' => 'Your account has been deleted.']);
    }

    public function me(Request $request)
    {
        return response()->json(['user' => self::profile($request->user())]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['success' => true]);
    }

    private function issue(User $user, string $device, int $status = 200)
    {
        if ($user->is_admin) {
            // Admin accounts are not members: no app sign-in (email or Google).
            return response()->json(['message' => 'Admin accounts use the admin panel on the website only.'], 403);
        }
        if ($user->isSuspended()) {
            return response()->json(['message' => 'Your account has been suspended. Please contact support.'], 403);
        }

        return response()->json([
            'token' => $user->createToken($device)->plainTextToken,
            'user' => self::profile($user),
        ], $status);
    }

    public static function profile(User $user): array
    {
        $pass = app(SwiftKudiPass::class);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => $user->avatar,
            'account_type' => $user->account_type,
            // The website sends members without these to its onboarding; the app runs its own.
            'onboarding_completed' => (bool) $user->onboarding_completed,
            'provider_kind' => $user->provider_kind,
            'primary_trade' => $user->primary_trade,
            'state' => $user->state,
            'has_password_login' => !$user->google_id,
            'post_credits' => (int) $user->post_credits,
            'business_until' => optional($user->business_until)->toIso8601String(),
            'email_verified' => (bool) $user->email_verified_at,
            'pass' => [
                'active' => $pass->isActive($user),
                'until' => optional($user->pass_expires_at)->toIso8601String(),
                'remaining' => [
                    'apply' => $pass->remaining($user, 'apply'),
                    'contact' => $pass->remaining($user, 'contact'),
                    'post_job' => $pass->remaining($user, 'post_job'),
                ],
            ],
        ];
    }
}
