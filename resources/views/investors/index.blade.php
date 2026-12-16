@extends('layouts.app')
@php
    $types = \App\Models\Investor::TYPES;
    $place = $country ? optional($countries->firstWhere('country_code', $country))->country : null;
    $route = $only ? 'vc-firms.index' : 'investors.index';
    $heading = ($only ? 'Venture capital firms' : ($type ? $types[$type].' investors' : 'Investors, VC firms and accelerators')).($place ? ' in '.$place : ($only ? ' for African founders and beyond' : ' worldwide'));
@endphp
@section('title', $heading.' | SwiftKudi')
@section('meta_description', 'Directory of '.number_format($total).' venture capital firms, private equity firms, accelerators, incubators and development banks around the world, with country, website and how to approach them.')
@section('canonical', route($route, array_filter(['type' => $only ? null : $type, 'country' => $country])))
@section('content')
<div class="marketplace-page">
    <div class="marketplace-container sk-fund sk-inv">
        <header class="sk-fund-head">
            <div>
                <span class="marketplace-eyebrow">{{ $only ? 'VC firms' : 'Investors' }}</span>
                <h1 class="marketplace-title mt-2">{{ $heading }}</h1>
                @if($only)
                    <p class="marketplace-subtitle">{{ number_format($total) }} venture capital firms, Nigerian and African investors first. Check what each one funds, then approach them through their own website.</p>
                @else
                    <p class="marketplace-subtitle">{{ number_format($total) }} venture capital and private equity firms, accelerators, incubators, development banks and sovereign funds. Find who invests where you are, then reach them on their own website.</p>
                @endif
                <p class="mt-3"><a href="{{ route('funding.index') }}" class="font-semibold">Prefer grants? See open funding worldwide →</a> · <a href="{{ route($only ? 'investors.index' : 'vc-firms.index') }}" class="font-semibold">{{ $only ? 'All investors' : 'VC firms only' }} →</a></p>
            </div>
        </header>

        <form method="GET" action="{{ route($route) }}" class="sk-inv-search" role="search">
            @if($type && !$only)<input type="hidden" name="type" value="{{ $type }}">@endif
            <input type="search" name="q" value="{{ $q }}" maxlength="80" placeholder="Search by name, city or focus" aria-label="Search investors">
            <select name="country" aria-label="Country" onchange="this.form.submit()">
                <option value="">All countries</option>
                @foreach($countries as $c)
                    <option value="{{ $c->country_code }}" {{ $country === $c->country_code ? 'selected' : '' }}>{{ $c->country }} ({{ $c->n }})</option>
                @endforeach
            </select>
            <button type="submit" class="marketplace-btn-primary">Search</button>
        </form>

        @if(!$only)
        <nav class="sk-fund-filters" aria-label="Kind of investor">
            <a href="{{ route('investors.index', array_filter(['country' => $country, 'q' => $q])) }}" class="sk-chip {{ !$type ? 'is-on' : '' }}">All</a>
            @foreach($types as $key => $label)
                <a href="{{ route('investors.index', array_filter(['type' => $key, 'country' => $country, 'q' => $q])) }}" class="sk-chip {{ $type === $key ? 'is-on' : '' }}">{{ $label }}</a>
            @endforeach
        </nav>
        @endif

        @if($investors->isEmpty())
            <div class="marketplace-card p-6 mt-6">
                <h2 class="font-semibold">No investors match this search.</h2>
                <p class="mt-2 text-sm"><a class="underline" href="{{ route($route) }}">See all {{ number_format($total) }} {{ $only ? 'VC firms' : 'investors' }}</a>.</p>
            </div>
        @else
            <ul class="sk-inv-list">
                @foreach($investors as $investor)
                    <li class="marketplace-card sk-inv-card">
                        <span class="sk-inv-mark" aria-hidden="true">{{ mb_strtoupper(mb_substr($investor->name, 0, 1)) }}</span>
                        <div>
                            <h2><a href="{{ route('investors.show', [$investor->id, $investor->slug]) }}">{{ $investor->name }}</a></h2>
                            <p class="sk-fund-tags"><span class="sk-tag">{{ $investor->type_label }}</span>@if($investor->country)<span class="sk-tag sk-tag-soft"><i class="fas fa-location-dot" aria-hidden="true"></i> {{ $investor->city ? $investor->city.', ' : '' }}{{ $investor->country }}</span>@endif</p>
                            @if($investor->description)<p>{{ $investor->description }}</p>@endif
                            @if($investor->website_host)<p class="sk-fund-meta"><span><i class="fas fa-globe" aria-hidden="true"></i> {{ $investor->website_host }}</span>@if($investor->founded)<span>Since {{ $investor->founded }}</span>@endif</p>@endif
                            @include('partials.share-card', ['shareTitle' => $investor->name, 'shareUrl' => route('investors.show', [$investor->id, $investor->slug])])
                        </div>
                    </li>
                    @if($loop->iteration % 8 === 0 && !$loop->last)@include('partials.promo-banner', ['as' => 'li', 'promoIndex' => intdiv($loop->iteration, 8) - 1])@endif
                @endforeach
            </ul>
            <div class="mt-6">{{ $investors->links() }}</div>
        @endif

        <p class="sk-fund-safety"><i class="fas fa-shield-halved" aria-hidden="true"></i> Real investors never ask founders to pay a fee to be considered. Directory data from <a href="https://www.wikidata.org" rel="nofollow noopener" target="_blank">Wikidata</a> (CC0) and our own list of African firms, refreshed weekly.</p>
    </div>
</div>
@endsection
