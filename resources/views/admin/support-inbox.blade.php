@extends('layouts.admin')
@section('title', 'Support inbox')
@section('content')
<div class="py-6">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Support inbox</h1>
        <p class="mt-1 mb-6 text-sm text-gray-500 dark:text-gray-400">Chats started from the "Chat with us" button. Unread threads are first.</p>
        <div class="divide-y divide-gray-100 overflow-hidden rounded-2xl border border-gray-200 bg-white dark:divide-dark-700 dark:border-dark-700 dark:bg-dark-900">
            @forelse($threads->sortByDesc('unread_count') as $thread)
                <a href="{{ route('chat.show', $thread) }}" class="flex items-center gap-3 p-4 hover:bg-gray-50 dark:hover:bg-dark-800">
                    @include('partials.avatar', ['user' => $thread->buyer, 'class' => 'h-10 w-10 rounded-full'])
                    <span class="min-w-0 flex-1">
                        <strong class="block truncate text-gray-900 dark:text-gray-100">{{ optional($thread->buyer)->name ?: 'Member' }}</strong>
                        <small class="block truncate text-gray-500">{{ \Illuminate\Support\Str::limit(optional($thread->latestMessage)->message ?: 'No messages yet', 90) }}</small>
                    </span>
                    <span class="text-right text-xs text-gray-500">{{ optional($thread->last_message_at ?: $thread->updated_at)->diffForHumans() }}@if($thread->unread_count)<span class="mt-1 block rounded-full bg-indigo-600 px-2 py-0.5 text-center font-bold text-white">{{ $thread->unread_count }}</span>@endif</span>
                </a>
            @empty
                <p class="p-6 text-center text-gray-500">No support chats yet.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $threads->links() }}</div>
    </div>
</div>
@endsection
