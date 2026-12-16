<x-guest-layout>
    <x-slot name="title">Sign in - SwiftKudi</x-slot>

    <x-auth-session-status class="ska-status" :status="session('status')" />

    <!-- Google One Tap -->
    @if(config('services.google.enabled') && !\App\Support\AdSource::isInAppBrowser(request()->userAgent()))
    <script src="https://accounts.google.com/gsi/client" async defer></script>
    <script>
        function handleCredentialResponse(response) {
            const form = document.getElementById('login-form');

            fetch('{{ route("auth.google.one-tap") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ credential: response.credential })
            })
            .then(async (res) => {
                let data = {};
                try {
                    data = await res.json();
                } catch (e) {
                    data = { success: false, message: 'Google sign-in failed. Please try again.' };
                }
                return { ok: res.ok, status: res.status, data };
            })
            .then(data => {
                if (data.data.success && data.data.redirect) {
                    window.location.href = data.data.redirect;
                    return;
                }

                const payload = data.data || { message: 'Google sign-in failed. Please try again.' };
                if (window.SwiftkudiFormFeedback && form) {
                    window.SwiftkudiFormFeedback.showValidationErrors(form, {
                        message: payload.message || payload.error || 'Google sign-in failed. Please try again.',
                        errors: payload.errors || null,
                        error_list: payload.error_list || null,
                    }, {
                        boxId: 'login-google-error-box',
                    });
                }
            })
            .catch(error => {
                if (window.SwiftkudiFormFeedback && form) {
                    window.SwiftkudiFormFeedback.showValidationErrors(form, {
                        message: 'Network error during Google sign-in. Please try again.',
                    }, {
                        boxId: 'login-google-error-box',
                    });
                }
            });
        }

        window.onload = function () {
            google.accounts.id.initialize({
                client_id: '{{ config("services.google.client_id") }}',
                callback: handleCredentialResponse,
                auto_select: true
            });
            // Draw the Google button only where the page has a place for it.
            var googleSlot = document.getElementById("google-btn");
            if (googleSlot) {
                google.accounts.id.renderButton(googleSlot, { theme: "outline", size: "large", width: googleSlot.offsetWidth || 320 });
            }
            google.accounts.id.prompt(); // Show One Tap dialog
        }
    </script>
    @endif

    <h1>Welcome back</h1>
    <p class="ska-intro">Sign in to your jobs, messages and saved funding.</p>

    <form id="login-form" method="POST" action="{{ route('login') }}" class="ska-form">
        @csrf

        @if(config('services.google.enabled') && !\App\Support\AdSource::isInAppBrowser(request()->userAgent()))
        <a href="{{ route('auth.google') }}" class="ska-google">
            <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
            Continue with Google
        </a>
        <p class="ska-or"><span>or use your email</span></p>
        @endif

        <div class="ska-field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="name@example.com">
            <x-input-error :messages="$errors->get('email')" class="ska-error" />
        </div>

        <div class="ska-field">
            <span class="ska-label-row">
                <label for="password">Password</label>
                @if (Route::has('password.request'))<a href="{{ route('password.request') }}">Forgot?</a>@endif
            </span>
            <input id="password" type="password" name="password" required autocomplete="current-password">
            <x-input-error :messages="$errors->get('password')" class="ska-error" />
        </div>

        <label for="remember" class="ska-check">
            <input id="remember" type="checkbox" name="remember">
            <span>Keep me signed in on this device</span>
        </label>

        <button type="submit" class="ska-submit">Sign in</button>
    </form>

    <script>
        (function () {
            const form = document.getElementById('login-form');
            if (!form) return;

            form.addEventListener('submit', async function (e) {
                e.preventDefault();

                const submitBtn = form.querySelector('button[type="submit"]');
                const originalText = submitBtn ? submitBtn.innerHTML : '';

                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>Signing in...';
                }

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        credentials: 'same-origin',
                    });

                    const data = await response.json();

                    if (data.success && data.redirect) {
                        window.location.href = data.redirect;
                        return;
                    }

                    if ((response.status === 422 || data.errors || data.error_list) && window.SwiftkudiFormFeedback) {
                        window.SwiftkudiFormFeedback.showValidationErrors(form, data, {
                            boxId: 'login-error-box',
                        });
                    } else {
                        alert(data.message || 'We could not sign you in. Please check your credentials and try again.');
                    }
                } catch (error) {
                    if (window.SwiftkudiFormFeedback) {
                        window.SwiftkudiFormFeedback.showValidationErrors(form, {
                            message: 'Network error. Please check your internet connection and try again.',
                        }, {
                            boxId: 'login-error-box',
                        });
                    } else {
                        alert('Network error. Please try again.');
                    }
                } finally {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalText;
                    }
                }
            });
        })();
    </script>
</x-guest-layout>
