@extends('layouts.guest')

@section('title', 'Unsubscribe | SwiftKudi')

@section('content')
<div class="space-y-5 text-center">
    @if($done)
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">You're unsubscribed</h1>
        <p class="text-sm text-gray-600 dark:text-gray-400">You will no longer receive {{ $label }}. Security and account emails are still sent.</p>
    @else
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Unsubscribe?</h1>
        <p class="text-sm text-gray-600 dark:text-gray-400">Stop receiving {{ $label }}.</p>
        <form method="POST" action="{{ route('email.unsubscribe.post', [$token, $category]) }}">
            @csrf
            <button type="submit" class="w-full py-3.5 px-4 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-semibold rounded-xl">Unsubscribe</button>
        </form>
    @endif
    <a href="{{ route('email.preferences', $token) }}" class="inline-block text-sm font-medium text-indigo-600 dark:text-indigo-400 hover:text-indigo-700">Manage all email preferences</a>
</div>
@endsection
