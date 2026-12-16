<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Str;
use Illuminate\Http\Request;

class GoogleAuthController extends Controller
{
    /**
     * Redirect to Google OAuth
     */
    public function redirect()
    {
        if (!$this->enabled()) {
            return redirect()->route('login')
                ->with('error', 'Google login is not available at this time.');
        }

        return Socialite::driver('google')->redirect();
    }

    /**
     * Handle Google OAuth callback
     */
    public function callback(Request $request)
    {
        if (!$this->enabled()) {
            return redirect()->route('login')
                ->with('error', 'Google login is not available at this time.');
        }

        if ($request->filled('error')) {
            // The person cancelled or Google refused the request.
            return redirect()->route('login')->with('error', 'Google sign-in was cancelled.');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            Log::warning('Google OAuth error', ['type' => get_class($e), 'message' => $e->getMessage()]);
            return redirect()->route('login')
                ->with('error', 'Unable to login with Google. Please try again.');
        }

        // Google only vouches for an email address it has verified.
        if (($googleUser->user['email_verified'] ?? $googleUser->user['verified_email'] ?? false) !== true) {
            return redirect()->route('login')
                ->with('error', 'Please verify your email address with Google first, or sign in with your password.');
        }

        $user = $this->findOrCreateUser($googleUser->getEmail(), $googleUser->getName(), $googleUser->getId(), $googleUser->getAvatar());

        if ($user->is_admin) {
            return redirect()->route('admin.login')->with('info', 'Admin accounts sign in with email and password here.');
        }

        if ($user->isSuspended()) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Your account has been suspended. Please contact support.']);
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        \App\Support\SignupIntent::apply($user);

        return redirect()->intended($user->isAdmin() ? route('admin.index') : route('dashboard'));
    }

    /**
     * Handle Google One Tap login
     */
    public function oneTap(Request $request)
    {
        if (!$this->enabled()) {
            return response()->json([
                'success' => false,
                'message' => 'Google login is not available at the moment.',
            ], 400);
        }

        $request->validate([
            'credential' => 'required|string|max:4096',
        ]);

        $payload = $this->verifiedIdToken($request->credential);
        if (!$payload) {
            return response()->json([
                'success' => false,
                'message' => 'Google sign-in failed. Please try again.',
            ], 400);
        }

        try {
            $user = $this->findOrCreateUser($payload['email'], $payload['name'] ?? null, $payload['sub'], $payload['picture'] ?? null);
        } catch (\Exception $e) {
            Log::error('Google One Tap error', ['type' => get_class($e), 'message' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Unable to login with Google. Please try again.',
            ], 500);
        }

        if ($user->is_admin) {
            return response()->json(['success' => false, 'message' => 'Admin accounts sign in on the admin login page.', 'redirect' => route('admin.login')], 403);
        }

        if ($user->isSuspended()) {
            return response()->json([
                'success' => false,
                'message' => 'Your account has been suspended. Please contact support.',
            ], 403);
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        \App\Support\SignupIntent::apply($user);

        return response()->json([
            'success' => true,
            'redirect' => session()->pull('url.intended', $user->isAdmin() ? route('admin.index') : route('dashboard')),
        ]);
    }

    protected function enabled(): bool
    {
        return (bool) config('services.google.enabled', false)
            && config('services.google.client_id')
            && config('services.google.client_secret');
    }

    /**
     * Ask Google to validate the ID token (signature and expiry), then check it was issued
     * for this app to a verified address. Returns the claims, or null when anything is off.
     */
    protected function verifiedIdToken(string $token): ?array
    {
        try {
            $response = Http::timeout(10)->get('https://oauth2.googleapis.com/tokeninfo', ['id_token' => $token]);
        } catch (\Exception $e) {
            Log::warning('Google One Tap verification unavailable', ['type' => get_class($e)]);
            return null;
        }

        $claims = $response->successful() ? $response->json() : null;
        if (!is_array($claims)) {
            return null;
        }

        $valid = ($claims['aud'] ?? null) === config('services.google.client_id')
            && in_array($claims['iss'] ?? null, ['accounts.google.com', 'https://accounts.google.com'], true)
            && (int) ($claims['exp'] ?? 0) > time()
            && in_array($claims['email_verified'] ?? null, [true, 'true'], true)
            && !empty($claims['email'])
            && !empty($claims['sub']);

        return $valid ? $claims : null;
    }

    protected function findOrCreateUser(string $email, ?string $name, string $googleId, ?string $avatar): User
    {
        $user = User::where('email', $email)->first();

        if ($user) {
            if (!$user->google_id) {
                $user->update([
                    'google_id' => $googleId,
                    'avatar' => $avatar,
                    'provider' => 'google',
                    'provider_id' => $googleId,
                ]);
            }

            if (empty($user->email_verified_at)) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            return $user;
        }

        $user = User::create([
            'name' => $name ?: Str::before($email, '@'),
            'email' => $email,
            'google_id' => $googleId,
            'avatar' => $avatar,
            'provider' => 'google',
            'provider_id' => $googleId,
            'password' => bcrypt(Str::random(24)), // Random password for Google users
            'email_verified_at' => now(), // Google verified this address
        ]);
        if ($source = session()->pull('signup_source')) {
            $user->forceFill(['signup_source' => $source])->save(); // which ad or site sent them
        }
        session()->flash('ga_sign_up', ['method' => 'google', 'source' => $source ?: 'direct']); // GA4 sign_up event

        Wallet::firstOrCreate(
            ['user_id' => $user->id],
            [
                'withdrawable_balance' => 0,
                'promo_credit_balance' => 0,
                'total_earned' => 0,
                'total_spent' => 0,
                'pending_balance' => 0,
                'escrow_balance' => 0,
            ]
        );

        return $user;
    }
}
