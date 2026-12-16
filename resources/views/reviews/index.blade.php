@extends('layouts.app')
@section('title', 'SwiftKudi reviews from members | SwiftKudi')
@section('meta_description', 'What SwiftKudi members say about finding jobs, gigs, funding and people to hire. Every review is written by a signed-in member.')
@section('canonical', route('reviews.index'))
@section('content')
<div class="marketplace-page">
    <div class="marketplace-container skr-page">
        <header class="skr-head">
            <div>
                <span class="marketplace-eyebrow">Reviews</span>
                <h1 class="marketplace-title mt-2">What members say</h1>
                <p class="marketplace-subtitle">Every review is written by a signed-in SwiftKudi member and checked by our team before it appears. We don't edit them or pay for them.</p>
            </div>
            <div class="skr-score">
                @if($summary['count'])
                    <strong>{{ number_format($summary['average'], 1) }}</strong>
                    @include('reviews.stars', ['rating' => $summary['average']])
                    <small>{{ $summary['count'] }} {{ \Illuminate\Support\Str::plural('review', $summary['count']) }}</small>
                @else
                    <small>No reviews yet</small>
                @endif
                <a href="{{ route('reviews.create') }}" class="marketplace-btn-primary">{{ $mine ? 'Edit your review' : 'Write a review' }}</a>
            </div>
        </header>

        @if(session('success'))<p class="skr-flash" role="status"><i class="fas fa-circle-check" aria-hidden="true"></i> {{ session('success') }}</p>@endif
        @if($mine && $mine->status === 'pending')<p class="skr-flash is-muted">Your review is waiting to be checked. It will appear here once approved.</p>@endif

        @if($reviews->count())
            <div class="skr-grid">
                @foreach($reviews as $review)
                    @include('reviews.card')
                @endforeach
            </div>
            <div class="mt-6">{{ $reviews->links() }}</div>
        @else
            <div class="skr-empty">
                <div class="skr-empty-art">@include('illustrations.step-reach')</div>
                <h2>Be the first to review SwiftKudi</h2>
                <p>Found a job, hired someone or applied for funding through SwiftKudi? Tell others how it went.</p>
                <a href="{{ route('reviews.create') }}" class="marketplace-btn-primary">Write a review</a>
            </div>
        @endif
    </div>
</div>
@endsection
