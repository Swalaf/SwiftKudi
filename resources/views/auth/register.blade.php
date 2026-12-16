<x-guest-layout>
    <x-slot name="title">Create account - SwiftKudi</x-slot>

    @if(config('services.google.enabled') && !\App\Support\AdSource::isInAppBrowser(request()->userAgent()))
    <script src="https://accounts.google.com/gsi/client" async defer></script>
    <script>
        function handleCredentialResponse(response) {
            const form = document.getElementById('register-form');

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
                    data = { success: false, message: 'Google sign-up failed. Please try again.' };
                }
                return { ok: res.ok, status: res.status, data };
            })
            .then(data => {
                if (data.data.success && data.data.redirect) {
                    window.location.href = data.data.redirect;
                    return;
                }

                const payload = data.data || { message: 'Google sign-up failed. Please try again.' };
                if (window.SwiftkudiFormFeedback && form) {
                    window.SwiftkudiFormFeedback.showValidationErrors(form, {
                        message: payload.message || payload.error || 'Google sign-up failed. Please try again.',
                        errors: payload.errors || null,
                        error_list: payload.error_list || null,
                    }, {
                        boxId: 'register-google-error-box',
                    });
                }
            })
            .catch(error => {
                if (window.SwiftkudiFormFeedback && form) {
                    window.SwiftkudiFormFeedback.showValidationErrors(form, {
                        message: 'Network error during Google sign-up. Please try again.',
                    }, {
                        boxId: 'register-google-error-box',
                    });
                }
            });
        }

        window.onload = function () {
            google.accounts.id.initialize({
                client_id: '{{ config("services.google.client_id") }}',
                callback: handleCredentialResponse
            });
            // Draw the Google button only where the page has a place for it.
            var googleSlot = document.getElementById("google-btn-register");
            if (googleSlot) {
                google.accounts.id.renderButton(googleSlot, { theme: "outline", size: "large", width: googleSlot.offsetWidth || 320 });
            }
        }
    </script>
    @endif

    <h1>Create your account</h1>
    <p class="ska-intro">Free to join. Your first application each month is free.</p>

    <form id="register-form" method="POST" action="{{ route('register') }}" class="ska-form">
        @csrf

        @if(config('services.google.enabled') && !\App\Support\AdSource::isInAppBrowser(request()->userAgent()))
        <a href="{{ route('auth.google') }}" class="ska-google">
            <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
            Continue with Google
        </a>
        <p class="ska-or"><span>or use your email</span></p>
        @endif

        <div class="ska-field">
            <label for="name">Full name</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
            <x-input-error :messages="$errors->get('name')" class="ska-error" />
        </div>

        <div class="ska-field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="name@example.com">
            <x-input-error :messages="$errors->get('email')" class="ska-error" />
        </div>

        <div class="ska-pair">
            <div class="ska-field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required autocomplete="new-password">
                <x-input-error :messages="$errors->get('password')" class="ska-error" />
            </div>
            <div class="ska-field">
                <label for="password_confirmation">Confirm password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
                <x-input-error :messages="$errors->get('password_confirmation')" class="ska-error" />
            </div>
        </div>

        <div class="ska-field">
            <label for="referral_code">Referral code <small>(optional)</small></label>
            <input id="referral_code" type="text" name="referral_code" value="{{ old('referral_code', $referralCode ?? '') }}" autocomplete="off">
            <x-input-error :messages="$errors->get('referral_code')" class="ska-error" />
        </div>

        <label for="terms" class="ska-check">
            <input id="terms" type="checkbox" name="terms" required>
            <span>I agree to the <a href="{{ route('legal.terms') }}">Terms of Service</a> and <a href="{{ route('legal.privacy') }}">Privacy Policy</a></span>
        </label>

        <label for="marketing_opt_in" class="ska-check">
            <input id="marketing_opt_in" type="checkbox" name="marketing_opt_in" value="1" {{ old('marketing_opt_in') ? 'checked' : '' }}>
            <span>Email me a monthly note on ways to earn on SwiftKudi (optional, unsubscribe anytime)</span>
        </label>

        <button type="submit" class="ska-submit">Create account</button>
    </form>

    <script>
        (function () {
            const form = document.getElementById('register-form');
            if (!form) return;

            form.addEventListener('submit', async function (e) {
                e.preventDefault();

                const submitBtn = form.querySelector('button[type="submit"]');
                const originalText = submitBtn ? submitBtn.innerHTML : '';

                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>Creating account...';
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
                            boxId: 'register-error-box',
                        });
                    } else {
                        alert(data.message || 'We could not create your account. Please check the form and try again.');
                    }
                } catch (error) {
                    if (window.SwiftkudiFormFeedback) {
                        window.SwiftkudiFormFeedback.showValidationErrors(form, {
                            message: 'Network error. Please check your internet connection and try again.',
                        }, {
                            boxId: 'register-error-box',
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
