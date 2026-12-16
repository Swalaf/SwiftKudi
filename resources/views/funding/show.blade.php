@extends('layouts.app')
@php
    $types = config('funding.types');
    $audiences = config('funding.audiences');
    $deadline = \Illuminate\Support\Carbon::parse($item['deadline']);
    $days = now()->startOfDay()->diffInDays($deadline, false);
    $url = route('funding.show', [$item['id'], $item['slug']]);
    $faq = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => [
        ['@type' => 'Question', 'name' => 'When is the deadline for '.$item['title'].'?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'The deadline is '.$deadline->format('j F Y').'. Apply a few days early.']],
        ['@type' => 'Question', 'name' => 'How do I apply?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => implode(' ', $apply)]],
        ['@type' => 'Question', 'name' => 'How do I get picked?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => implode(' ', $picked)]],
    ]];
    // What the grant is (schema.org MonetaryGrant) and where the page sits (BreadcrumbList).
    $grant = array_filter(['@context' => 'https://schema.org', '@type' => 'MonetaryGrant', 'name' => $item['title'], 'url' => $url,
        'description' => $item['summary'] ?: null, 'identifier' => $item['reference'] ?? null,
        'funder' => in_array($item['region'] ?? null, ['us', 'eu'], true) && !empty($item['source_name']) ? ['@type' => 'Organization', 'name' => $item['source_name']] : null,
        'amount' => $item['amount'] ? ['@type' => 'MonetaryAmount', 'name' => $item['amount']] : null,
        'validThrough' => $deadline->toIso8601String()]);
    $crumbs = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'SwiftKudi', 'item' => route('home')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Funding', 'item' => route('funding.index')],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $item['title'], 'item' => $url],
    ]];
@endphp
@section('title', \Illuminate\Support\Str::limit($item['title'], 60).' – deadline '.$deadline->format('j M Y').' | SwiftKudi')
@section('meta_description', \Illuminate\Support\Str::limit('Deadline '.$deadline->format('j F Y').'. '.$item['summary'].' How to apply and how to get picked.', 158))
@section('canonical', $url)
@push('meta')
<script type="application/ld+json">{!! json_encode($faq, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG) !!}</script>
<script type="application/ld+json">{!! json_encode($grant, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG) !!}</script>
<script type="application/ld+json">{!! json_encode($crumbs, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG) !!}</script>
@endpush
@section('content')
<article class="marketplace-page">
    <div class="marketplace-container max-w-3xl sk-guide sk-fund">
        <a href="{{ route('funding.index', ['for' => $item['audience']]) }}" class="text-sm font-semibold">← Funding for {{ \Illuminate\Support\Str::lower($audiences[$item['audience']]['label']) }}</a>
        <div class="sk-fund-tags mt-3">
            <span class="sk-tag">{{ $types[$item['type']]['label'] }}</span>
            <span class="sk-tag sk-tag-soft">{{ $audiences[$item['audience']]['label'] }}</span>
            @if($item['fully_funded'])<span class="sk-tag sk-tag-good">Fully funded</span>@endif
            @if(!empty($item['region']))<span class="sk-tag sk-tag-soft"><i class="fas fa-earth-africa" aria-hidden="true"></i> {{ config('funding.regions.'.$item['region']) }}</span>@endif
        </div>
        <h1 class="marketplace-title mt-2">{{ $item['title'] }}</h1>
@include('partials.share-buttons', ['shareTitle' => $item['title']])

        <dl class="sk-fund-facts marketplace-card">
            <div><dt>Deadline</dt><dd class="{{ $days <= 7 ? 'sk-soon' : '' }}">{{ $deadline->format('j F Y') }}<small>{{ $days === 0 ? 'Today' : ($days === 1 ? 'Tomorrow' : $days.' days left') }}</small></dd></div>
            <div><dt>Amount</dt><dd>{{ $item['amount'] ?: ($item['fully_funded'] ? 'Fully funded' : 'See programme rules') }}</dd></div>
            <div><dt>Who can apply</dt><dd>{{ $audiences[$item['audience']]['label'] }}@if(!empty($item['region']))<small>{{ config('funding.regions.'.$item['region']) }}</small>@endif</dd></div>
        </dl>

        <section class="mt-6">
            <h2>About this opportunity</h2>
            <p>{{ $item['summary'] }}</p>
            @if(!empty($item['eligibility']))<p><strong>Eligible applicants:</strong> {{ $item['eligibility'] }}</p>@endif
        </section>

        @include('partials.promo-banner')

        <section class="mt-7">
            <h2>How to apply</h2>
            <ol class="sk-fund-steps">@foreach($apply as $step)<li>{{ $step }}</li>@endforeach</ol>
            <div class="marketplace-card sk-fund-where">
                <h3>Where to apply</h3>
                @if(!empty($item['apply_url']))
                    <p>{{ $item['apply_official'] ? "Applications are made on the organiser's own website." : "The full call, with the organiser's application link, is on the original notice." }}@if(!empty($item['reference'])) Reference: <strong>{{ $item['reference'] }}</strong>.@endif</p>
                    @auth
                        <a href="{{ route('opportunities.go', ['funding', $item['id']]) }}" target="_blank" rel="noopener nofollow" class="marketplace-btn marketplace-btn-primary">{{ $item['apply_official'] ? 'Apply on the official website' : 'Open the full call and apply' }} <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i></a>
                    @else
                        <a href="{{ \App\Support\SignupIntent::url('register') }}" class="marketplace-btn marketplace-btn-primary">Sign up free to get the apply link</a>
                    @endauth
                    <p class="mt-3 text-sm">Applying is free. Never pay anyone to apply for funding.</p>
                @else
                    <p>Search for <strong>“{{ !empty($item['reference']) ? $item['reference'] : $item['title'] }}”</strong> and apply on the organiser's own official website. Make sure the address belongs to the organiser before you enter any details.</p>
                @endif
                @if($item['contact_email'])
                    @auth
                        <p>Questions? The organiser lists this contact: <a href="mailto:{{ $item['contact_email'] }}?subject={{ rawurlencode('Question: '.$item['title']) }}">{{ $item['contact_email'] }}</a></p>
                    @else
                        <p><a href="{{ \App\Support\SignupIntent::url('register') }}" class="marketplace-btn marketplace-btn-primary">Sign up free to see the organiser's contact</a></p>
                    @endauth
                @endif
            </div>
        </section>

        <section class="mt-7">
            <h2>How to get picked</h2>
            <ul>@foreach($picked as $tip)<li>{{ $tip }}</li>@endforeach</ul>
        </section>

        <p class="sk-fund-safety"><i class="fas fa-shield-halved" aria-hidden="true"></i> {{ config('funding.safety') }}</p>

        @guest
            <div class="marketplace-card sk-fund-alert">
                <h3>Get new funding before the deadline</h3>
                <p>Create a free SwiftKudi account and we'll email you new funding that fits you.</p>
                <a href="{{ \App\Support\SignupIntent::url('register') }}" class="marketplace-btn marketplace-btn-primary">Create free account</a>
            </div>
        @endguest

        @if($related->isNotEmpty())
            <section class="mt-10">
                <h2>Similar funding</h2>
                <ul>@foreach($related as $other)<li><a href="{{ route('funding.show', [$other['id'], $other['slug']]) }}">{{ $other['title'] }}</a> <small>· deadline {{ \Illuminate\Support\Carbon::parse($other['deadline'])->format('j M') }}</small></li>@endforeach</ul>
            </section>
        @endif
        <p class="mt-6 text-xs text-slate-500">Summary prepared by SwiftKudi from public programme notices. Always confirm the rules on the organiser's official page.</p>
    </div>
</article>
@endsection
