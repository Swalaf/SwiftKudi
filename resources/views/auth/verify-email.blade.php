<x-guest-layout>
    <x-auth-card>
        <x-slot name="logo">
            <a href="/">
                <x-application-logo class="w-20 h-20 fill-current text-gray-500" />
            </a>
        </x-slot>

        {{-- New members often find this email in Spam or Promotions: say so plainly, and ask them to
             mark it "Not spam", which also helps the next member's email reach the inbox. --}}
        <h1 class="text-xl font-bold text-gray-900 dark:text-gray-100">Confirm your email</h1>
        <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
            We sent a link to <strong class="text-gray-900 dark:text-gray-100">{{ auth()->user()->email }}</strong>. Tap it to finish signing up.
        </p>

        <div class="mt-4 rounded-xl border border-amber-400/40 bg-amber-400/10 p-4 text-sm text-gray-700 dark:text-gray-200">
            <p class="font-semibold">Can't see it?</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                <li>Check your <strong>Spam</strong> or <strong>Promotions</strong> folder. It comes from <strong>info@swiftkudi.com</strong>.</li>
                <li>If it's there, tap <strong>"Not spam"</strong> or <strong>"Report not spam"</strong>, so our next emails reach your inbox.</li>
                <li>It can take a few minutes. Still nothing? Send it again below.</li>
            </ul>
        </div>

        @if (session('status') == 'verification-link-sent')
            <div class="mt-4 text-sm font-medium text-green-600 dark:text-green-400">
                A new link is on its way to {{ auth()->user()->email }}. Remember to check Spam too.
            </div>
        @endif

        <form method="POST" action="{{ route('verification.send') }}" class="mt-5">
            @csrf
            <x-button class="w-full justify-center">Send the email again</x-button>
        </form>

        <a href="{{ route('opportunities.index') }}" class="mt-3 block text-center text-sm font-semibold text-indigo-600 hover:underline dark:text-indigo-400">Browse jobs while you wait →</a>

        <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
            @csrf
            <button type="submit" class="text-xs text-gray-500 underline hover:text-gray-700">Wrong email? Log out and sign up again</button>
        </form>
    </x-auth-card>
</x-guest-layout>
