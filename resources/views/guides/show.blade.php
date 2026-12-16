@extends('layouts.app')
@php
    $url = route('guides.show', $slug);
    $article = ['@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $guide['title'], 'description' => $guide['summary'],
        'dateModified' => $guide['updated'], 'datePublished' => $guide['updated'], 'mainEntityOfPage' => $url,
        'author' => ['@type' => 'Organization', 'name' => 'SwiftKudi', 'url' => url('/')], 'publisher' => ['@type' => 'Organization', 'name' => 'SwiftKudi', 'url' => url('/')]];
    $faq = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn ($qa) => ['@type' => 'Question', 'name' => $qa[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa[1]]], $guide['faq'])];
@endphp
@section('title', $guide['title'] . ' | SwiftKudi')
@section('meta_description', $guide['summary'])
@section('canonical', $url)
@push('meta')
<script type="application/ld+json">{!! json_encode($article, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) !!}</script>
<script type="application/ld+json">{!! json_encode($faq, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) !!}</script>
@endpush
@section('content')
<article class="marketplace-page">
    <div class="marketplace-container max-w-3xl sk-guide">
        <a href="{{ route('guides.index') }}" class="text-sm font-semibold text-indigo-500">← All guides</a>
        <h1 class="marketplace-title mt-2">{{ $guide['title'] }}</h1>
        <p class="marketplace-subtitle">{{ $guide['summary'] }}</p>
        <p class="mt-1 text-xs text-slate-500">Updated {{ \Illuminate\Support\Carbon::parse($guide['updated'])->format('j F Y') }}</p>
@include('partials.share-buttons', ['shareTitle' => $guide['title']])

        @foreach($guide['sections'] as [$heading, $paragraphs, $list])
            <section class="mt-7">
                <h2>{{ $heading }}</h2>
                @foreach($paragraphs as $p)<p>{{ $p }}</p>@endforeach
                @if($list)<ul>@foreach($list as $item)<li>{{ $item }}</li>@endforeach</ul>@endif
            </section>
            @if($loop->iteration === 1)@include('partials.promo-banner')@endif
        @endforeach

        <section class="mt-8">
            <h2>Common questions</h2>
            @foreach($guide['faq'] as [$q, $a])
                <h3>{{ $q }}</h3>
                <p>{{ $a }}</p>
            @endforeach
        </section>

        <div class="mt-8 flex flex-wrap gap-2">
            @foreach($guide['links'] as [$label, $route, $params])
                <a href="{{ route($route, $params) }}" class="marketplace-btn marketplace-btn-primary">{{ $label }}</a>
            @endforeach
        </div>

        @if($others->isNotEmpty())
            <section class="mt-10">
                <h2>More guides</h2>
                <ul>@foreach($others as $otherSlug => $other)<li><a href="{{ route('guides.show', $otherSlug) }}">{{ $other['title'] }}</a></li>@endforeach</ul>
            </section>
        @endif
    </div>
</article>
@endsection
