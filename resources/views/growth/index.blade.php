@extends('layouts.app')

@section('title', 'Business Growth Marketplace | SwiftKudi')
@section('meta_description', 'Compare backlink placements, creator promotions, newsletters and lead-generation services from providers worldwide.')
@section('canonical', route('growth.index'))
@section('robots', request()->query() ? 'noindex,follow' : 'index,follow')

@section('content')
<div class="marketplace-page">
    <div class="marketplace-container">
        <section class="marketplace-panel overflow-hidden p-6 sm:p-8 lg:p-10">
            <div class="grid gap-7 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end"><div class="max-w-3xl"><span class="marketplace-eyebrow">Business growth</span><h1 class="mt-3 text-3xl font-bold tracking-tight text-white sm:text-5xl">Find the right channel for your next stage of growth.</h1><p class="mt-4 max-w-2xl text-base leading-7 text-slate-400">Compare backlink placements, creators, newsletter promotions and lead services by source, market, delivery and price.</p></div>@auth<a href="{{ route('growth.create') }}" class="marketplace-btn-primary"><i class="fas fa-plus"></i> Create a listing</a>@else<a href="{{ route('register') }}" class="marketplace-btn-primary">List a growth service <i class="fas fa-arrow-right"></i></a>@endauth</div>
            <form action="{{ route('growth.index') }}" method="GET" class="mt-8 flex flex-col gap-3 sm:flex-row">
                @foreach(['country','delivery','origin'] as $keep)@if(request()->filled($keep))<input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">@endif @endforeach
                @if($type)<input type="hidden" name="type" value="{{ $type }}">@endif<label class="sr-only" for="growth-search">Search growth offers</label><input id="growth-search" class="marketplace-input flex-1" type="search" name="search" value="{{ request('search') }}" maxlength="120" placeholder="Search backlinks, creators, newsletters or leads"><button type="submit" class="marketplace-btn-primary"><i class="fas fa-search"></i> Search</button></form>
        </section>

        @auth<nav class="mt-5 flex gap-2 overflow-x-auto rounded-2xl border border-slate-800 bg-slate-950 p-2" aria-label="Growth workspace"><a href="{{ route('growth.index') }}" class="marketplace-subnav-active">Browse</a><a href="{{ route('growth.my-listings') }}" class="marketplace-subnav">My listings</a><a href="{{ route('growth.orders.index') }}" class="marketplace-subnav">My orders</a><a href="{{ route('growth.sales.index') }}" class="marketplace-subnav">Sales</a></nav>@endauth

        <nav class="mt-5 flex gap-2 overflow-x-auto pb-1" aria-label="Growth offer types"><a href="{{ route('growth.index') }}" class="marketplace-chip whitespace-nowrap {{ !$type ? 'marketplace-chip-active' : '' }}">All offers</a>@foreach($types as $key => $label)<a href="{{ route('growth.type', $key) }}" class="marketplace-chip whitespace-nowrap {{ $type === $key ? 'marketplace-chip-active' : '' }}">{{ $label->name }}</a>@endforeach</nav>
        @include('marketplace.partials.global-filters', ['action' => route('growth.index')])

        <div class="mb-5 mt-8 flex items-end justify-between gap-4"><div><span class="marketplace-eyebrow">Available now</span><h2 class="mt-1 text-2xl font-bold text-white">{{ number_format($listings->total()) }} {{ \Illuminate\Support\Str::plural('growth offer', $listings->total()) }}</h2></div>@if(request()->hasAny(['search','country','delivery','origin']))<a href="{{ $type ? route('growth.type',$type) : route('growth.index') }}" class="text-sm font-semibold text-indigo-300 hover:text-indigo-200">Clear filters</a>@endif</div>

        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @forelse($listings as $listing)
                <div class="flex flex-col"><a href="{{ route('growth.show', $listing->id) }}" class="marketplace-card-hover group p-6">
                    <div class="flex items-start justify-between gap-4"><span class="marketplace-icon-box"><i class="fas fa-{{ $listing->type === 'backlinks' ? 'link' : ($listing->type === 'influencer' ? 'user-star' : ($listing->type === 'newsletter' ? 'envelope' : 'address-card')) }}"></i></span><div class="flex flex-wrap justify-end gap-2"><span class="marketplace-pill uppercase">{{ $listing->type }}</span><span class="sk-source-badge">{{ $listing->source_name ?: $listing->origin_label }}</span></div></div>
                    <h3 class="mt-5 text-xl font-bold leading-7 text-white group-hover:text-indigo-300">{{ $listing->title }}</h3><p class="mt-2 line-clamp-3 text-sm leading-6 text-slate-400">{{ $listing->description }}</p>
                    <div class="mt-4 flex flex-wrap gap-2"><span class="marketplace-pill"><i class="fas fa-location-dot"></i>{{ $listing->location_label }}</span><span class="marketplace-pill"><i class="far fa-clock"></i>{{ $listing->delivery_days }} day{{ $listing->delivery_days == 1 ? '' : 's' }}</span>@if($listing->affiliate_disclosure)<span class="marketplace-status marketplace-status-warning">Affiliate offer</span>@endif</div>
                    <div class="mt-5 flex items-end justify-between border-t border-slate-800 pt-4"><div><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Starting at</p><strong class="mt-1 block text-2xl text-white">{{ $listing->formatMoney($listing->price) }}</strong></div><span class="text-sm font-semibold text-indigo-300">View offer <i class="fas fa-arrow-right ml-1 text-xs"></i></span></div>
                </a>@include('partials.share-card', ['shareTitle' => $listing->title, 'shareUrl' => route('growth.show', $listing->id)])</div>
            @empty
                @include('partials.empty-invite', ['emoji' => '📈', 'title' => 'Be the first growth expert here', 'text' => 'Offer SEO, ads, branding or social media packages to businesses that need customers.', 'action' => [route('growth.create'), 'Offer a growth service'], 'filtered' => collect(request()->except('page'))->filter()->isNotEmpty(), 'clearUrl' => route('growth.index'), 'span' => 'md:col-span-2 xl:col-span-3'])
            @endforelse
        </div>
        @if($listings->hasPages())<div class="mt-8">{{ $listings->withQueryString()->links() }}</div>@endif
    </div>
</div>
@endsection
