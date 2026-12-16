@extends('layouts.app')

@section('title', ($physical ? 'Physical Products' : 'Digital Products').' | SwiftKudi')
@section('meta_description', 'Browse digital products, templates, software and resources from SwiftKudi sellers and clearly labelled partners worldwide.')
@section('canonical', route($listingRoute))
@section('robots', request()->query() ? 'noindex,follow' : 'index,follow')

@section('content')
<div class="marketplace-page">
    <div class="marketplace-container">
        <nav class="mb-5 flex gap-4" aria-label="Product markets"><a href="{{ route('digital-products.index') }}">Digital products</a><a href="{{ route('physical-products.index') }}">Physical products</a></nav>
        <section class="marketplace-panel overflow-hidden p-6 sm:p-8 lg:p-10">
            <div class="grid gap-7 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
                <div class="max-w-3xl"><span class="marketplace-eyebrow">{{ $physical ? 'Physical marketplace' : 'Digital marketplace' }}</span><h1 class="mt-3 text-3xl font-bold tracking-tight text-white sm:text-5xl">{{ $physical ? 'Physical goods. Clear delivery details.' : 'Digital products for work, creation and growth.' }}</h1><p class="mt-4 max-w-2xl text-base leading-7 text-slate-400">{{ $physical ? 'Explore real goods from listed sellers. Confirm stock, delivery coverage and total cost with the merchant before ordering.' : 'Compare templates, software, guides and digital resources from SwiftKudi sellers and clearly labelled sources.' }}</p></div>
                @auth<a href="{{ route('digital-products.create') }}" class="marketplace-btn-primary"><i class="fas fa-plus"></i> Sell a product</a>@else<a href="{{ route('register') }}" class="marketplace-btn-primary">Start selling <i class="fas fa-arrow-right"></i></a>@endauth
            </div>
            <form method="GET" action="{{ route($listingRoute) }}" class="mt-8 grid gap-3 md:grid-cols-[minmax(0,1fr)_220px_190px_auto]">
                @foreach(['country','delivery','origin'] as $keep)@if(request()->filled($keep))<input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">@endif @endforeach
                <div><label class="sr-only" for="product-search">Search products</label><input id="product-search" class="marketplace-input" type="search" name="search" value="{{ request('search') }}" maxlength="120" placeholder="{{ $physical ? 'Search physical products' : 'Search templates, tools, guides or software' }}"></div>
                <div><label class="sr-only" for="product-category">Category</label><select id="product-category" name="category" class="marketplace-input"><option value="">All categories</option>@foreach($categories as $category)<option value="{{ $category->id }}" {{ (string)request('category') === (string)$category->id ? 'selected' : '' }}>{{ $category->name }}</option>@endforeach</select></div>
                <div><label class="sr-only" for="product-sort">Sort products</label><select id="product-sort" name="sort" class="marketplace-input"><option value="latest">Newest</option><option value="popular" {{ request('sort') === 'popular' ? 'selected' : '' }}>Most popular</option><option value="price_low" {{ request('sort') === 'price_low' ? 'selected' : '' }}>Lowest price</option><option value="price_high" {{ request('sort') === 'price_high' ? 'selected' : '' }}>Highest price</option></select></div>
                <button type="submit" class="marketplace-btn-primary"><i class="fas fa-search"></i> Search</button>
            </form>
        </section>

        @include('marketplace.partials.global-filters', ['action' => route($listingRoute), 'showDelivery' => false])

        @auth<nav class="mt-5 flex gap-2 overflow-x-auto rounded-2xl border border-slate-800 bg-slate-950 p-2" aria-label="Product workspace"><a href="{{ route($listingRoute) }}" class="marketplace-subnav-active">Browse</a><a href="{{ route('digital-products.featured') }}" class="marketplace-subnav">Featured</a><a href="{{ route('digital-products.my-products') }}" class="marketplace-subnav">My products</a><a href="{{ route('digital-products.my-purchases') }}" class="marketplace-subnav">My purchases</a></nav>@endauth

        <div class="mb-5 mt-8 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between"><div><span class="marketplace-eyebrow">Available now</span><h2 class="mt-1 text-2xl font-bold text-white">{{ number_format($products->total()) }} {{ \Illuminate\Support\Str::plural('product', $products->total()) }}</h2></div>@if(request()->hasAny(['search','category','sort','country','origin']))<a href="{{ route($listingRoute) }}" class="text-sm font-semibold text-indigo-300 hover:text-indigo-200">Clear all filters</a>@endif</div>

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @forelse($products as $product)
                <article class="marketplace-card-hover sk-product-card group overflow-hidden">
                    <a href="{{ route('digital-products.show', $product) }}" class="block">
                        <div class="relative aspect-[16/10] overflow-hidden bg-slate-900">
                            <img src="{{ $product->thumbnail_url }}" data-fallback-src="{{ \App\Support\PublicMedia::url(null, $product->product_kind === 'physical' ? 'physical' : 'digital') }}" alt="{{ $product->thumbnail ? $product->title : 'Category illustration' }}" width="640" height="420" loading="lazy" decoding="async" class="h-full w-full object-cover">
                            <div class="absolute inset-x-3 top-3 flex items-start justify-between gap-2"><span class="sk-source-badge backdrop-blur">{{ $product->source_name ?: $product->origin_label }}</span><div class="flex gap-2">@if($product->is_featured)<span class="marketplace-status marketplace-status-warning"><i class="fas fa-star"></i> Featured</span>@endif @if($product->discount_percentage > 0)<span class="marketplace-status marketplace-status-danger">-{{ $product->discount_percentage }}%</span>@endif</div></div>
                        </div>
                        <div class="p-5">
                            <div class="flex items-center justify-between gap-3 text-xs text-slate-500"><span>{{ optional($product->category)->name ?: ($physical ? 'Physical product' : 'Digital product') }}</span><span>{{ $product->location_label }}</span></div>
                            <h3 class="mt-2 line-clamp-2 text-lg font-bold leading-6 text-white group-hover:text-indigo-300">{{ $product->title }}</h3>
                            <p class="mt-2 line-clamp-2 text-sm leading-6 text-slate-400">{{ $product->description }}</p>
                            <div class="mt-4 flex items-center gap-2 text-xs text-slate-500"><span class="text-amber-400"><i class="fas fa-star"></i> {{ number_format((float)$product->rating, 1) }}</span><span>({{ number_format($product->rating_count) }})</span><span>•</span><span>{{ number_format($product->total_sales) }} sold</span></div>
                            <div class="mt-4 flex items-end justify-between gap-3 border-t border-slate-800 pt-4"><div>@if($product->discount_percentage > 0)<span class="block text-xs text-slate-500 line-through">{{ $product->formatMoney($product->price, 2) }}</span>@endif<strong class="text-xl text-white">{{ $product->is_free ? 'Free' : $product->formatMoney($product->current_price, 2) }}</strong></div><span class="text-sm font-semibold text-indigo-300">View product <i class="fas fa-arrow-right ml-1 text-xs"></i></span></div>
                        </div>
                    </a>
                <div class="px-5 pb-4">@include('partials.share-card', ['shareTitle' => $product->title, 'shareUrl' => route('digital-products.show', $product)])</div>
</article>
            @empty
                @include('partials.empty-invite', ['emoji' => '📦', 'title' => 'Be the first to sell here', 'text' => 'E-books, templates, courses and software. Listing is free, and you keep most of every sale.', 'action' => [route('digital-products.create'), 'Sell a product'], 'filtered' => collect(request()->except('page'))->filter()->isNotEmpty(), 'clearUrl' => url()->current(), 'span' => 'sm:col-span-2 lg:col-span-3 xl:col-span-4'])
            @endforelse
        </div>
        @if($products->hasPages())<div class="mt-8">{{ $products->withQueryString()->links() }}</div>@endif
    </div>
</div>
@endsection
