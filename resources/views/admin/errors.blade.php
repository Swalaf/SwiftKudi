@extends('layouts.admin')
@section('title', 'Recent errors')
@section('content')
<div class="py-6">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Recent errors</h1>
        <p class="mt-1 mb-6 text-sm text-gray-500 dark:text-gray-400">Grouped from the application log, newest first ({{ number_format($total) }} error lines in the recent log). Share the message with your developer if one keeps repeating.</p>
        <div class="space-y-3">
            @forelse($grouped as $group)
                <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-dark-700 dark:bg-dark-900">
                    <div class="flex flex-wrap items-center gap-2 text-xs"><span class="rounded-full bg-red-500/15 px-2 py-0.5 font-semibold text-red-600 dark:text-red-300">{{ $group['last']['level'] }}</span><span class="text-gray-500">Last {{ \Illuminate\Support\Carbon::parse($group['last']['at'])->diffForHumans() }} · {{ $group['count'] }}× </span></div>
                    <p class="mt-2 break-words font-mono text-xs text-gray-700 dark:text-gray-300">{{ $group['last']['message'] }}</p>
                </div>
            @empty
                <p class="rounded-2xl border border-gray-200 p-6 text-center text-gray-500 dark:border-dark-700">No errors in the recent log. 🎉</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
