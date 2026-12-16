@extends('layouts.admin')

@section('title', 'Member reviews')

@section('content')
<div class="py-6">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Member reviews</h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Reviews members wrote about SwiftKudi. Approve honest ones, including critical ones; hide only spam, abuse or personal details. Approved reviews show on the homepage and the reviews page.</p>
            </div>
            <div class="flex gap-2 text-sm">
                @foreach(\App\Models\SiteReview::STATUSES as $s)
                    <a href="{{ route('admin.site-reviews', ['status' => $s]) }}" class="rounded-lg px-3 py-1.5 {{ $status === $s ? 'bg-indigo-600 text-white' : 'border border-gray-300 dark:border-dark-600' }}">{{ ucfirst($s) }} ({{ $counts[$s] ?? 0 }})</a>
                @endforeach
            </div>
        </div>

        @if(session('success'))<div class="mb-4 rounded-lg border border-green-500/30 bg-green-500/10 p-4 text-sm text-green-700 dark:text-green-300">{{ session('success') }}</div>@endif

        <div class="space-y-4">
            @forelse($reviews as $review)
                <article class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-dark-700 dark:bg-dark-900">
                    <div class="flex flex-col gap-3 sm:flex-row sm:justify-between">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }} · {{ optional($review->user)->name }} <span class="font-normal text-gray-500">({{ optional($review->user)->email }})</span></p>
                            <p class="text-xs text-gray-500">{{ $review->role_label ?: 'No role given' }} · shown as “{{ $review->author_name }}” · {{ $review->updated_at->diffForHumans() }}</p>
                            <p class="mt-2 whitespace-pre-line text-sm text-gray-700 dark:text-gray-300">{{ $review->comment }}</p>
                        </div>
                        <div class="flex flex-shrink-0 gap-2">
                            @if($review->status !== 'approved')
                                <form method="POST" action="{{ route('admin.site-reviews.moderate', $review) }}">@csrf<input type="hidden" name="status" value="approved"><button class="rounded-lg bg-indigo-600 px-3 py-1.5 text-sm font-semibold text-white">Approve</button></form>
                            @endif
                            @if($review->status !== 'hidden')
                                <form method="POST" action="{{ route('admin.site-reviews.moderate', $review) }}">@csrf<input type="hidden" name="status" value="hidden"><button class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm dark:border-dark-600">Hide</button></form>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <p class="rounded-2xl border border-dashed border-gray-300 p-8 text-center text-sm text-gray-500 dark:border-dark-700">No {{ $status }} reviews.</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $reviews->links() }}</div>
    </div>
</div>
@endsection
