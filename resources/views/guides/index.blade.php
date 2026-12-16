@extends('layouts.app')
@section('title', 'Guides: finding work and hiring safely in Nigeria | SwiftKudi')
@section('meta_description', 'Practical guides on finding remote jobs from Nigeria, avoiding job scams, hiring artisans safely and writing proposals that get replies.')
@section('canonical', route('guides.index'))
@section('content')
<div class="marketplace-page">
    <div class="marketplace-container max-w-3xl">
        <p class="marketplace-eyebrow">Guides</p>
        <h1 class="marketplace-title">Find work and hire safely</h1>
        <p class="marketplace-subtitle">Short, practical guides from the SwiftKudi team.</p>
        <div class="mt-6 grid gap-3">
            @foreach($guides as $slug => $guide)
                @if($loop->iteration === 3)@include('partials.promo-banner', ['promoIndex' => 1])@endif
                <div class="marketplace-card p-5">
                    <a href="{{ route('guides.show', $slug) }}" class="block no-underline">
                        <h2 class="text-lg font-semibold text-slate-950 dark:text-white">{{ $guide['title'] }}</h2>
                        <p class="mt-1 text-sm text-slate-500">{{ $guide['summary'] }}</p>
                    </a>
                    @include('partials.share-card', ['shareTitle' => $guide['title'], 'shareUrl' => route('guides.show', $slug)])
                </div>
            @endforeach
            @include('partials.promo-banner', ['promoIndex' => 0])
        </div>
    </div>
</div>
@endsection
