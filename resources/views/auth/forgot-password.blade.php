<x-guest-layout>
    <x-auth-card>
        <x-slot name="logo">
            <a href="/">
                <x-application-logo class="w-20 h-20 fill-current text-gray-500" />
            </a>
        </x-slot>

        <div class="mb-4 text-sm text-gray-600">
            {{ __('Forgot your password? No problem. Just let us know your email address and we will email you a password reset link that will allow you to choose a new one.') }}
        </div>

        <!-- Session Status -->
        <x-auth-session-status class="mb-4" :status="session('status')" />
        @if(session('status'))
            {{-- Reset emails sometimes land in Spam or Promotions; say so right where people look. --}}
            <div class="mb-4 rounded-xl border border-amber-400/40 bg-amber-400/10 p-4 text-sm text-gray-700 dark:text-gray-200">
                <p class="font-semibold">Can't see the email?</p>
                <p class="mt-1">Check your <strong>Spam</strong> or <strong>Promotions</strong> folder. It comes from <strong>info@swiftkudi.com</strong>. If it's there, tap <strong>"Not spam"</strong> so our next emails reach your inbox. The link works for 60 minutes.</p>
            </div>
        @endif

        <!-- Validation Errors -->
        <x-auth-validation-errors class="mb-4" :errors="$errors" />

        <form method="POST" action="{{ route('password.email') }}">
            @csrf

            <!-- Email Address -->
            <div>
                <x-label for="email" :value="__('Email')" />

                <x-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus />
            </div>

            <div class="flex items-center justify-end mt-4">
                <x-button>
                    {{ __('Email Password Reset Link') }}
                </x-button>
            </div>
        </form>
    </x-auth-card>
</x-guest-layout>
