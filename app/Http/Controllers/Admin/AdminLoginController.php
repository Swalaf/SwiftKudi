<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The admin panel's own sign-in at /admin/login: email and password only, admin accounts only.
 * Admin accounts cannot sign in anywhere else (member sign-in, Google, the app).
 */
class AdminLoginController extends Controller
{
    public function show(Request $request)
    {
        if ($request->user()?->is_admin) {
            return redirect()->route('admin.index');
        }

        return view('admin.auth.login');
    }

    public function store(Request $request)
    {
        $data = $request->validate(['email' => 'required|string|email|max:255', 'password' => 'required|string|max:255']);
        $key = 'admin-login:'.Str::lower($data['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.']);
        }
        // Only admin accounts can sign in here; a member's details fail like a wrong password.
        if (!Auth::attempt(['email' => $data['email'], 'password' => $data['password'], 'is_admin' => true], $request->boolean('remember'))) {
            RateLimiter::hit($key, 300);
            throw ValidationException::withMessages(['email' => 'That admin email or password is not right.']);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
        if ($request->user()->isSuspended()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages(['email' => 'This account is suspended.']);
        }

        return redirect()->intended(route('admin.index'));
    }
}
