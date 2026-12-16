@extends('layouts.admin')

@section('title', 'Growth & money settings')

@section('content')
<div class="py-6">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Growth &amp; money settings</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">How SwiftKudi charges, rewards and shows listings. Changes apply immediately.</p>
        </div>

        @if(session('success'))
            <div class="mb-4 rounded-lg border border-green-500/30 bg-green-500/10 p-4 text-sm text-green-700 dark:text-green-300 whitespace-pre-line">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="mb-4 rounded-lg border border-red-500/30 bg-red-500/10 p-4 text-sm text-red-700 dark:text-red-300">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('admin.growth-settings.update') }}" class="space-y-4 rounded-2xl border border-gray-200 bg-white p-6 dark:border-dark-700 dark:bg-dark-900">
            @csrf
            @method('PUT')
            @foreach($fields as $key => [$label, $help, $type, $default, $group, $stored, $options])
                <div class="border-b border-gray-100 pb-4 last:border-0 dark:border-dark-700">
                    @if($type === 'boolean')
                        <label class="flex items-start gap-3">
                            <input type="checkbox" name="{{ $key }}" value="1" class="mt-1 h-5 w-5 rounded" {{ filter_var($values[$key], FILTER_VALIDATE_BOOLEAN) ? 'checked' : '' }}>
                            <span><span class="block font-semibold text-gray-900 dark:text-gray-100">{{ $label }}</span>
                            <span class="block text-sm text-gray-500 dark:text-gray-400">{{ $help }}</span></span>
                        </label>
                    @else
                        <label for="{{ $key }}" class="block font-semibold text-gray-900 dark:text-gray-100">{{ $label }}</label>
                        @if($help)<p class="text-sm text-gray-500 dark:text-gray-400">{{ $help }}</p>@endif
                        @if($type === 'select')
                            <select id="{{ $key }}" name="{{ $key }}" class="mt-2 w-full rounded-lg border-gray-300 dark:border-dark-600 dark:bg-dark-800 dark:text-gray-100">
                                @foreach($options as $value => $text)
                                    <option value="{{ $value }}" {{ (string) $values[$key] === (string) $value ? 'selected' : '' }}>{{ $text }}</option>
                                @endforeach
                            </select>
                        @elseif($type === 'text')
                            <input id="{{ $key }}" name="{{ $key }}" type="text" maxlength="300" value="{{ $values[$key] }}" class="mt-2 w-full rounded-lg border-gray-300 dark:border-dark-600 dark:bg-dark-800 dark:text-gray-100">
                        @else
                            <input id="{{ $key }}" name="{{ $key }}" type="number" min="0" step="1" value="{{ $values[$key] }}" class="mt-2 w-full rounded-lg border-gray-300 dark:border-dark-600 dark:bg-dark-800 dark:text-gray-100">
                        @endif
                    @endif
                </div>
            @endforeach
            <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 font-semibold text-white hover:bg-indigo-700">Save settings</button>
        </form>

        <div class="mt-6 rounded-2xl border border-gray-200 bg-white p-6 dark:border-dark-700 dark:bg-dark-900">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Crawled listings</h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">New listings are checked automatically. Use these after changing sources or to clear the review queue.</p>
            <div class="mt-4 flex flex-col gap-3 sm:flex-row">
                <form method="POST" action="{{ route('admin.growth-settings.run') }}">@csrf<input type="hidden" name="action" value="extract">
                    <button class="w-full rounded-lg border border-indigo-500 px-4 py-2 text-sm font-semibold text-indigo-600 dark:text-indigo-300">Find contacts in all listings</button></form>
                <form method="POST" action="{{ route('admin.growth-settings.run') }}" onsubmit="return confirm('Dismiss every queued record that has no email, phone or WhatsApp?')">@csrf<input type="hidden" name="action" value="dismiss">
                    <button class="w-full rounded-lg border border-red-500 px-4 py-2 text-sm font-semibold text-red-600 dark:text-red-300">Clear queue of listings without contact</button></form>
            </div>
        </div>
    </div>
</div>
@endsection
