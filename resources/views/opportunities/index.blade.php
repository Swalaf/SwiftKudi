@extends('layouts.app')
@section('robots', request()->has('shuffle') ? 'noindex,follow' : (auth()->check() ? 'noindex,nofollow' : 'index,follow'))
@php
    $titles = ['ai-task' => 'AI work & tasks', 'customer-service' => 'Customer service work', 'funding' => 'Funding opportunities', 'paid-task' => 'Paid tasks', 'gig' => 'Freelance gigs', 'job' => 'Jobs', 'hire' => 'Professionals and artisans'];
    $countryName = $country ? (config('marketplace.discovery_countries')[$country] ?? $country) : null;
    $kindLabels = ['gig' => 'Freelance gig', 'job' => 'Job', 'paid-task' => 'Paid task', 'ai-task' => 'AI work', 'funding' => 'Funding', 'customer-service' => 'Customer service', 'service' => 'Professional', 'artisan' => 'Artisan'];
    $hiring = $type === 'hire';
    $keep = fn (array $extra = []) => array_filter(array_merge(['type' => $type !== 'all' ? $type : null, 'q' => $q ?: null], $extra), fn ($v) => $v !== null && $v !== '');
@endphp
@section('title', ($titles[$type] ?? 'Find work').' | SwiftKudi')
@section('meta_description', 'Jobs, freelance gigs, paid tasks and funding you are eligible for, with sources credited and new listings first.')
@section('content')
<div class="skx-page">
    <header class="skx-heading">
        <div>
            <p class="skx-eyebrow">{{ $hiring ? 'Hire help' : 'Find work' }}</p>
            <h1>{{ $titles[$type] ?? 'Opportunities you can act on' }}</h1>
            @if($hiring)
                <p>Professionals, freelancers and local artisans{{ $countryName ? ' available in '.$countryName : '' }}. Compare, save and contact them directly.</p>
            @else
                <p>Jobs, freelance gigs and paid tasks{{ $countryName ? ' open to people in '.$countryName : ' open worldwide' }}. Newest first, sources credited, nothing made up.</p>
            @endif
        </div>
        <a class="skx-link" href="{{ route('matching.start') }}">Get a personal shortlist <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
    </header>

    <form class="skx-filters" method="GET" action="{{ url()->current() }}" role="search">
        @if($type !== 'all')<input type="hidden" name="type" value="{{ $type }}">@endif
        <label class="skx-search">
            <span class="sr-only">Search</span>
            <i class="fas fa-search" aria-hidden="true"></i>
            <input name="q" value="{{ $q }}" maxlength="120" placeholder="Skill, role or keyword">
        </label>
        <label class="skx-country">
            <span>Country</span>
            <select name="country" onchange="this.form.submit()">
                <option value="" {{ $country ? '' : 'selected' }}>Worldwide only</option>
                @foreach(config('marketplace.discovery_countries') as $code => $label)
                    <option value="{{ $code }}" {{ $country === $code ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button class="skx-button" type="submit">Search</button>
    </form>
    @if($countryInferred && $countryName)
        <p class="skx-hint">Showing {{ $countryName }} based on your browser. Change it any time above.</p>
    @endif

    <nav class="skx-chips" aria-label="Where you want to work">
        @foreach(\App\Services\DiscoveryFeed::SCOPES as $value => $label)
            <a href="{{ route('opportunities.index', $keep(['scope' => $value])) }}" class="{{ $scope === $value ? 'is-active' : '' }}" @if($scope === $value) aria-current="true" @endif>
                {{ $value === 'national' && $countryName ? 'In '.$countryName : $label }}
            </a>
        @endforeach
    </nav>
    @if($scope === 'local' && !$locality)
        <p class="skx-hint">Add your city on <a href="{{ route('matching.start') }}">your preferences</a> to see work nearest to you. Showing in-person work across {{ $countryName ?: 'your country' }} for now.</p>
    @endif

    <nav class="skx-tabs" aria-label="Type of opportunity">
        @foreach(\App\Services\OpportunityFeed::TYPES as $value => $label)
            <a href="{{ route('opportunities.index', array_filter(['type' => $value !== 'all' ? $value : null, 'q' => $q ?: null])) }}" class="{{ $type === $value ? 'is-active' : '' }}" @if($type === $value) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    <div class="skx-results-bar">
        <p><strong>{{ number_format($opportunities->total()) }}</strong> {{ \Illuminate\Support\Str::plural('listing', $opportunities->total()) }}@if($newCount) · <span class="skx-new">{{ $newCount }} new in the last 3 days</span>@endif</p>
        <a class="skx-link" rel="nofollow" href="{{ route('opportunities.index', $keep(['shuffle' => \Illuminate\Support\Str::random(6)])) }}"><i class="fas fa-shuffle" aria-hidden="true"></i> Show me different ones</a>
    </div>

    @include('partials.promotions', ['placement' => 'find_work', 'limit' => 1])
    <section class="skx-list" aria-label="Opportunities">
        @forelse($opportunities as $item)
            <article class="skx-card">
                <div class="skx-card-meta">
                    <span class="skx-badge">{{ $kindLabels[$item['kind']] ?? ucfirst($item['kind']) }}</span>
                    @if($item['featured'])<span class="skx-badge skx-badge-featured">Featured</span>@endif
                    @if(!empty($item['verified']))<span class="sk-verified"><i class="fas fa-circle-check" aria-hidden="true"></i> Verified</span>@endif
                    @if($item['is_new'])<span class="skx-badge skx-badge-new">New</span>@elseif($item['is_older'])<span class="skx-badge skx-badge-old">Older listing</span>@endif
                    @if(!empty($item['source']))<span>{{ $item['source'] }}</span>@endif
                </div>
                <h2><a href="{{ $item['url'] }}" @if($item['external']) target="_blank" rel="noopener noreferrer" @endif>{{ $item['title'] }}@if($item['external']) <i class="fas fa-arrow-up-right-from-square" aria-label="(external site)"></i>@endif</a></h2>
                @if($item['pay'])<p class="skx-pay">{{ $item['pay'] }}</p>@endif
                @if($item['summary'])<p class="skx-summary">{{ $item['summary'] }}</p>@endif
                <p class="skx-facts">
                    <span><i class="fas fa-location-dot" aria-hidden="true"></i> {{ $item['location'] ?: 'Location not stated' }}</span>
                    @unless(in_array($item['kind'], ['service', 'artisan'], true))<span>{{ $item['date'] ? 'Posted '.$item['date']->diffForHumans() : 'Date not supplied' }}</span>@endunless
                    @if($item['deadline'])<span>Closes {{ $item['deadline']->format('j M Y') }}</span>@endif
                </p>
                <div class="skx-actions">
                    <a class="skx-button skx-button-small" href="{{ $item['url'] }}" @if($item['external']) target="_blank" rel="noopener noreferrer" @endif>{{ $item['external'] ? 'Read the original' : (in_array($item['kind'], ['service', 'artisan'], true) ? 'View and contact' : 'View details') }}</a>
                    @auth
                        <form method="POST" action="{{ route('saved.toggle', [$item['listing_type'], $item['id']]) }}">
                            @csrf
                            @php $isSaved = in_array($item['key'], $saved, true); @endphp
                            <button type="submit" class="skx-save {{ $isSaved ? 'is-saved' : '' }}" aria-pressed="{{ $isSaved ? 'true' : 'false' }}">
                                <i class="{{ $isSaved ? 'fas' : 'far' }} fa-bookmark" aria-hidden="true"></i> {{ $isSaved ? 'Saved' : 'Save' }}
                            </button>
                        </form>
                    @else
                        <a class="skx-save" href="{{ route('login') }}"><i class="far fa-bookmark" aria-hidden="true"></i> Save</a>
                    @endauth
                </div>
            </article>
        @empty
            <div class="skx-empty">
                <h2>Nothing matches right now.</h2>
                <p>We only show listings with confirmed eligibility and a real source, so this can be quiet. Try a wider area or another type, or use one of the options below.</p>
            </div>
        @endforelse
    </section>

    <div class="skx-pagination">{{ $opportunities->links() }}</div>

    @if($alternatives)
        <section class="skx-alternatives" aria-labelledby="alternatives-heading">
            <h2 id="alternatives-heading">Other ways to move forward</h2>
            <div class="skx-alt-grid">
                @foreach($alternatives as [$title, $text, $url, $icon])
                    <a href="{{ $url }}" class="skx-alt">
                        <i class="fas {{ $icon }}" aria-hidden="true"></i>
                        <strong>{{ $title }}</strong>
                        <span>{{ $text }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <p class="skx-note">Always read the full requirements before applying. Never pay a fee to be hired; listings that ask for one are removed when found.</p>
</div>
@endsection
