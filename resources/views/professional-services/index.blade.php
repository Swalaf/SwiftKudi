@extends('layouts.app')

@section('title', ($providerKind === 'artisan' ? 'Artisans' : 'Professional Services').' | SwiftKudi')
@section('meta_description', 'Browse professional services on ' . config('app.name', 'SwiftKudi') . ' and compare scope, delivery time, pricing and provider reputation.')

@section('robots', (auth()->check() || (request()->hasAny(['search', 'category', 'min_price', 'max_price', 'delivery_days']) && $services->total() === 0)) ? 'noindex,follow' : 'index,follow')

@section('content')
<nav class="sf-wrap" style="display:flex;gap:24px;padding:20px 0" aria-label="Provider types"><a href="{{ route('professionals.index') }}">Professionals</a><a href="{{ route('artisans.index') }}">Artisans</a></nav>


<div class="marketplace-page py-8">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <section class="marketplace-panel overflow-hidden p-6 sm:p-8 lg:p-10">
            <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
                <div class="max-w-3xl">
                    <span class="marketplace-eyebrow">{{ $providerKind === 'artisan' ? 'Artisans & hands-on services' : 'Professional services' }}</span>
                    <h1 class="mt-4 text-3xl font-bold tracking-tight text-slate-950 dark:text-white sm:text-5xl">{{ $providerKind === 'artisan' ? 'Find an artisan near you.' : 'Find a professional for your next project.' }}</h1>
                    <p class="mt-4 max-w-2xl text-base leading-7 text-slate-600 dark:text-slate-300">{{ $providerKind === 'artisan' ? 'Plumbers, electricians, tailors, hairdressers, mechanics and more near you. See their work, then message or call them directly.' : 'Designers, developers, writers, accountants and more. Compare their work and rates, then message them directly.' }}</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('freelancers.index') }}" class="marketplace-button-secondary">Find talent</a>
                    @auth
                        <a href="{{ route('professional-services.create') }}" class="marketplace-button-primary"><i class="fas fa-plus"></i> Create service</a>
                    @else
                        <a href="{{ route('login') }}" class="marketplace-button-primary">Sign in to sell</a>
                    @endauth
                </div>
            </div>

            <form action="{{ route($listingRoute) }}" method="GET" class="mt-8 grid gap-3 md:grid-cols-[minmax(0,1fr)_200px_200px_auto]">
                @foreach(['country','delivery','origin'] as $keep)@if(request()->filled($keep))<input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">@endif @endforeach
                <div>
                    <label for="service-search" class="sr-only">{{ $providerKind === 'artisan' ? 'Search artisan services' : 'Search professional services' }}</label>
                    <input id="service-search" class="marketplace-input" type="search" name="search" value="{{ request('search') }}" maxlength="120" placeholder="Search services or skills">
                </div>
                <div>
                    <label for="service-category" class="sr-only">Category</label>
                    <select id="service-category" name="category" class="marketplace-input">
                        <option value="">All categories</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->slug }}" {{ request('category') === $category->slug ? 'selected' : '' }}>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="service-state" class="sr-only">State</label>
                    <select id="service-state" name="state" class="marketplace-input"><option value="">All states</option>@foreach(config('nigeria-states') as $stateName)<option value="{{ $stateName }}" @if(request('state') === $stateName) selected @endif>{{ $stateName }}</option>@endforeach</select>
                </div>
                <button class="marketplace-button-primary justify-center" type="submit"><i class="fas fa-search"></i> Search</button>
            </form>

            @if($providerKind === 'artisan')
                <div class="mt-5 flex gap-2 overflow-x-auto pb-1" aria-label="Popular trades">
                    <a href="{{ route($listingRoute, array_filter(['state' => request('state')])) }}" class="marketplace-chip {{ request('search') ? '' : 'marketplace-chip-active' }}">All</a>
                    @foreach(['Plumber' => 'fa-faucet', 'Electrician' => 'fa-bolt', 'Tailor' => 'fa-scissors', 'Hairdresser' => 'fa-spa', 'Barber' => 'fa-user', 'Mechanic' => 'fa-car', 'Carpenter' => 'fa-hammer', 'Painter' => 'fa-paint-roller', 'AC technician' => 'fa-snowflake', 'Generator repair' => 'fa-plug', 'Makeup artist' => 'fa-wand-magic-sparkles', 'Photographer' => 'fa-camera', 'Caterer' => 'fa-utensils', 'Cleaner' => 'fa-broom'] as $trade => $tradeIcon)
                        <a href="{{ route($listingRoute, array_filter(['search' => $trade, 'state' => request('state')])) }}" class="marketplace-chip whitespace-nowrap {{ strcasecmp((string) request('search'), $trade) === 0 ? 'marketplace-chip-active' : '' }}"><i class="fas {{ $tradeIcon }} mr-1" aria-hidden="true"></i>{{ $trade }}</a>
                    @endforeach
                </div>
                <p class="mt-4 text-sm text-gray-500">Are you an artisan? @auth<a class="sf-text-link" href="{{ route('professional-services.edit-profile', ['provider_kind' => 'artisan']) }}">List your business free →</a>@else<a class="sf-text-link" href="{{ route('register') }}">List your business free →</a>@endauth</p>
            @endif

            @if($categories->isNotEmpty())
                <div class="mt-5 flex flex-wrap gap-2" aria-label="Popular service categories">
                    <a href="{{ route($listingRoute) }}" class="marketplace-chip {{ request('category') ? '' : 'marketplace-chip-active' }}">All</a>
                    @foreach($categories->take(8) as $category)
                        <a href="{{ route($listingRoute, ['category' => $category->slug]) }}" class="marketplace-chip {{ request('category') === $category->slug ? 'marketplace-chip-active' : '' }}">{{ $category->name }}</a>
                    @endforeach
                </div>
            @endif
        </section>
@if($nativeProfiles->isNotEmpty())
        <section class="mt-8" aria-label="SwiftKudi members">
            <div class="flex items-end justify-between gap-3"><div><h2 class="text-xl font-bold">{{ $providerKind === 'artisan' ? 'Artisans on SwiftKudi' : 'Professionals on SwiftKudi' }}</h2><p class="text-sm text-gray-500">Members with a SwiftKudi profile you can message directly.</p></div>@auth<a class="sf-text-link text-sm" href="{{ route('professional-services.edit-profile') }}">List yourself →</a>@endauth</div>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">@foreach($nativeProfiles->take(9) as $profile)@include('professional-services.partials.member-card', ['profile' => $profile])@endforeach</div>
        </section>
@endif
        @include('marketplace.partials.global-filters', ['action' => route($listingRoute)])

        @auth
            <nav class="mt-5 flex gap-2 overflow-x-auto rounded-2xl border border-slate-200 bg-white p-2 dark:border-slate-800 dark:bg-slate-950" aria-label="Services workspace">
                <a href="{{ route($listingRoute) }}" class="marketplace-subnav-active">Browse</a>
                <a href="{{ route('professional-services.orders.index') }}" class="marketplace-subnav">My orders</a>
                <a href="{{ route('professional-services.my-services') }}" class="marketplace-subnav">My services</a>
                <a href="{{ route('professional-services.sales.index') }}" class="marketplace-subnav">Sales</a>
                <a href="{{ route('professional-services.edit-profile') }}" class="marketplace-subnav">Freelancer profile</a>
            </nav>
        @endauth

        <details class="marketplace-mobile-filter mt-6 lg:hidden" {{ request()->hasAny(['category','min_price','max_price','delivery_days']) ? 'open' : '' }}>
            <summary><span><i class="fas fa-sliders mr-2"></i>Filters</span><span class="text-xs text-gray-500">Refine services</span></summary>
            <form action="{{ route($listingRoute) }}" method="GET" class="space-y-4 p-4">
                @if(request('search'))<input type="hidden" name="search" value="{{ request('search') }}">@endif
                @foreach(['country','delivery','origin'] as $keep)@if(request()->filled($keep))<input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">@endif @endforeach
                    @include('professional-services.partials.service-filters', ['categories' => $categories, 'mobile' => true])
            </form>
        </details>

        <div class="mt-8 grid gap-8 lg:grid-cols-[280px_minmax(0,1fr)]">
            <aside class="hidden lg:block lg:sticky lg:top-24 lg:self-start">
                <form action="{{ route($listingRoute) }}" method="GET" class="marketplace-panel space-y-5 p-5">
                    @if(request('search'))<input type="hidden" name="search" value="{{ request('search') }}">@endif
                    @foreach(['country','delivery','origin'] as $keep)@if(request()->filled($keep))<input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">@endif @endforeach
                    @include('professional-services.partials.service-filters', ['categories' => $categories, 'mobile' => false])
                </form>
            </aside>

            <section>
                <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <span class="marketplace-eyebrow">Marketplace</span>
                        <h2 class="mt-2 text-2xl font-bold text-slate-950 dark:text-white">{{ number_format($services->total()) }} service{{ $services->total() === 1 ? '' : 's' }}</h2>
                    </div>
                    @if(request()->hasAny(['search','category','min_price','max_price','delivery_days']))
                        <a href="{{ route($listingRoute) }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-700 dark:text-indigo-400">Clear all filters</a>
                    @endif
                </div>

                @forelse($services as $service)
                    <article class="marketplace-panel mb-4 p-5 sm:p-6">
                        <a href="{{ route('professional-services.show', $service) }}" class="group block">
                            <div class="flex flex-col gap-5 sm:flex-row sm:justify-between">
 <img class="sk-service-cover" src="{{ \App\Support\PublicMedia::url(($service->portfolio_images ?? [])[0] ?? null, 'service') }}" data-fallback-src="{{ asset('images/fallbacks/service.svg') }}" alt="{{ empty($service->portfolio_images) ? 'Service category illustration' : $service->title }}" width="640" height="420" loading="lazy" decoding="async">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                                        <span class="marketplace-chip">{{ $service->category->name ?? 'General' }}</span>
                                        @if($service->is_featured)
                                            <span class="marketplace-chip marketplace-chip-active">Featured placement</span>
                                        @endif
                                        <span class="sk-source-badge">{{ $service->origin_label }}</span><span class="marketplace-chip">{{ $service->location_label }}</span>
                                    </div>
                                    <h3 class="mt-4 text-xl font-bold text-slate-950 transition group-hover:text-indigo-600 dark:text-white dark:group-hover:text-indigo-400">{{ $service->title }}</h3>
                                    <p class="mt-3 line-clamp-3 text-sm leading-6 text-slate-600 dark:text-slate-300">{{ $service->description }}</p>
                                    <div class="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-sm text-slate-500 dark:text-slate-400">
                                        @if($service->is_external)<span><i class="fas fa-arrow-up-right-from-square mr-1.5"></i>Details with provider</span>@else<span><i class="far fa-clock mr-1.5"></i>{{ $service->delivery_days }} day{{ $service->delivery_days == 1 ? '' : 's' }} delivery</span>
                                        <span><i class="fas fa-rotate-left mr-1.5"></i>{{ $service->revisions_included }} revision{{ $service->revisions_included == 1 ? '' : 's' }}</span>@endif
                                    </div>
                                </div>
                                <div class="shrink-0 sm:w-52 sm:text-right">
                                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $service->is_external && (float)$service->price <= 0 ? 'Contact provider' : 'Starting at' }}</p>
                                    <p class="mt-1 text-2xl font-bold text-slate-950 dark:text-white">{{ $service->is_external && (float)$service->price <= 0 ? 'Ask for a quote' : $service->formatMoney($service->price) }}</p>
                                    <div class="mt-4 text-sm text-slate-600 dark:text-slate-300">
                                        <p class="font-semibold text-slate-900 dark:text-white">{{ $service->provider_display_name ?: 'Service provider' }} @if(!$service->is_external && optional($service->seller)->marketplace_seller_verified)<i class="fas fa-circle-check ml-1 text-xs text-indigo-500" title="Verified marketplace seller" aria-label="Verified marketplace seller"></i>@endif</p>
                                        @if($service->is_external)<p class="mt-1 text-slate-400">Source: {{ $service->source_name }}</p>@elseif(($service->seller->seller_rating_count ?? 0) > 0)
                                            <p class="mt-1"><i class="fas fa-star text-amber-500"></i> {{ number_format((float) $service->seller->seller_rating, 1) }} <span class="text-slate-400">({{ $service->seller->seller_rating_count }} reviews)</span></p>
                                        @else
                                            <p class="mt-1 text-slate-400">No reviews yet</p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </a>
                    @include('partials.share-card', ['shareTitle' => $service->title, 'shareUrl' => route('professional-services.show', $service)])
</article>
                @empty
                @include('partials.empty-invite', ['emoji' => '🛠️', 'title' => 'Be the first in your area', 'text' => 'Customers nearby are looking. List your trade or skill free and get booked from SwiftKudi.', 'action' => [route('professional-services.create'), 'List my service free'], 'filtered' => collect(request()->except('page'))->filter()->isNotEmpty(), 'clearUrl' => route('professional-services.index')])
            @endforelse

                @if($services->hasPages())
                    <div class="mt-7">
                        {{ $services->links() }}
                    </div>
                @endif
            </section>
        </div>
    </div>
</div>
@endsection
