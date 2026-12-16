@extends('layouts.guest')

@section('title', 'Email preferences | SwiftKudi')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Email preferences</h1>
        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Choose which emails SwiftKudi sends you. Security and account-protection emails are always sent.</p>
    </div>

    @if(session('status'))
        <div class="rounded-xl border border-emerald-300 bg-emerald-50 dark:bg-emerald-500/10 dark:border-emerald-500/40 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-300" role="status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('email.preferences.update', $token) }}" class="space-y-5">
        @csrf

        <fieldset class="space-y-4">
            <legend class="sr-only">Email categories</legend>
            @foreach($categories as $key => [$label, $hint])
                <label for="email-{{ $key }}" class="flex items-start gap-3 cursor-pointer">
                    <input type="hidden" name="email[{{ $key }}]" value="0">
                    <input id="email-{{ $key }}" type="checkbox" name="email[{{ $key }}]" value="1"
                           class="w-5 h-5 rounded border-gray-300 dark:border-dark-600 text-indigo-600 focus:ring-indigo-500 bg-gray-50 dark:bg-dark-800 mt-0.5"
                           {{ ($preferences[$key]['email'] ?? false) ? 'checked' : '' }}>
                    <span>
                        <span class="block text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $label }}</span>
                        <span class="block text-xs text-gray-500 dark:text-gray-400">{{ $hint }}</span>
                    </span>
                </label>
            @endforeach
        </fieldset>

        <div>
            <label for="email_frequency" class="block text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2">How often</label>
            <select id="email_frequency" name="email_frequency" class="w-full rounded-xl border border-gray-300 dark:border-dark-600 bg-gray-50 dark:bg-dark-800 px-4 py-3 text-sm text-gray-900 dark:text-gray-100">
                <option value="instant" {{ $preference->email_frequency === 'instant' ? 'selected' : '' }}>As it happens (alerts at most once a day)</option>
                <option value="daily" {{ $preference->email_frequency === 'daily' ? 'selected' : '' }}>One daily summary</option>
                <option value="weekly" {{ $preference->email_frequency === 'weekly' ? 'selected' : '' }}>One weekly summary</option>
            </select>
            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Messages, payments and applications are always sent as they happen.</p>
        </div>

        <button type="submit" class="w-full py-3.5 px-4 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-semibold rounded-xl">Save preferences</button>
    </form>

    <form method="POST" action="{{ route('email.unsubscribe.post', [$token, 'all']) }}">
        @csrf
        <button type="submit" class="w-full py-3 px-4 rounded-xl border border-gray-300 dark:border-dark-600 text-sm font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-dark-800">Unsubscribe from all optional emails</button>
    </form>
</div>
@endsection
