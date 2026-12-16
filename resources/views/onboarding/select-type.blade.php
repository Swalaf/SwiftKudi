@extends('layouts.app')
@section('title', 'Welcome to SwiftKudi | Let’s set you up')
@section('robots', 'noindex,nofollow')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/onboarding-quest.css') }}?v={{ filemtime(public_path('css/onboarding-quest.css')) }}">
@endpush

@section('content')
@php
    $paths = [
        ['artisan', '🛠️', 'I fix, make or do things', 'Tailor, electrician, mechanic, hairdresser, caterer… get local customers.'],
        ['freelancer', '💻', 'I work online or in tech', 'Software, data, design, writing, marketing, IT support. Pitch for gigs and jobs.'],
        ['earner', '💰', 'I want to earn from small tasks', 'Like, follow, review and share for real businesses. Start in minutes.'],
        ['buyer', '🤝', 'I need to hire someone', 'Post a job free, compare offers and reviews, and pick the right person.'],
        ['task_creator', '📣', 'I want more customers or followers', 'Get real people to engage with your page, posts or business.'],
        ['digital_seller', '📦', 'I sell digital products', 'E-books, templates, courses and software.'],
    ];
    // Pre-funded tasks are closed in profit-only mode, so those paths are not offered.
    if (\App\Services\PlatformFeePayments::only()) {
        $paths = array_values(array_filter($paths, fn ($p) => !in_array($p[0], ['earner', 'task_creator'], true)));
    }
    $old = old('path', auth()->user()->provider_kind === 'artisan' ? 'artisan' : null);
@endphp
<section class="sq-quest" data-quest>
    <header class="sq-top">
        <a class="sq-back" href="{{ route('home') }}">← SwiftKudi</a>
        <div class="sq-progress" aria-label="Setup progress">
            <div class="sq-bar"><span data-quest-bar style="width:33%"></span></div>
            <p><strong data-quest-step>Step 1 of 3</strong> · <span class="sq-xp">🏆 <span data-quest-xp>0</span> / 50 XP</span></p>
        </div>
    </header>

    <form method="POST" action="{{ route('onboarding.select.post') }}" class="sq-card" novalidate>
        @csrf

        @if($errors->any())
            <div class="sq-error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
        @endif

        {{-- Step 1: who are you? --}}
        <fieldset class="sq-step" data-step="1">
            <legend class="sq-title"><span class="sq-hello">👋 Hi {{ \Illuminate\Support\Str::of(auth()->user()->name)->before(' ') }}!</span>What brings you to SwiftKudi?</legend>
            <p class="sq-sub">Pick the one that sounds most like you. You can do more later.</p>
            <div class="sq-tiles">
                @foreach($paths as [$value, $emoji, $label, $hint])
                    <label class="sq-tile">
                        <input type="radio" name="path" value="{{ $value }}" required {{ $old === $value ? 'checked' : '' }}>
                        <span class="sq-emoji" aria-hidden="true">{{ $emoji }}</span>
                        <span class="sq-tile-text"><strong>{{ $label }}</strong><small>{{ $hint }}</small></span>
                        <span class="sq-tick" aria-hidden="true">✓</span>
                    </label>
                @endforeach
            </div>
            <details class="sq-more">
                <summary>I offer marketing or business-growth services</summary>
                <label class="sq-tile sq-tile-small"><input type="radio" name="path" value="growth_seller" {{ $old === 'growth_seller' ? 'checked' : '' }}><span class="sq-emoji" aria-hidden="true">📈</span><span class="sq-tile-text"><strong>Offer growth services</strong><small>SEO, ads, branding and business growth packages.</small></span><span class="sq-tick" aria-hidden="true">✓</span></label>
            </details>
            <button type="button" class="sq-next" data-next>Continue →</button>
        </fieldset>

        {{-- Step 2: trade and location --}}
        <fieldset class="sq-step" data-step="2">
            <legend class="sq-title" data-trade-title>What do you do?</legend>
            <p class="sq-sub" data-trade-sub>Customers search by trade and area, so this helps them find you.</p>

            <div class="sq-field" data-trade-field>
                <label for="trade-search" data-trade-label>Your trade or skill</label>
                <input id="trade-search" type="search" placeholder="Search: developer, tailor, plumber, designer…" autocomplete="off" data-trade-search>
                <div class="sq-chips" data-trade-list role="listbox" aria-label="Trades">
                    @foreach(config('trades') as $group => $trades)
                        @php $audience = in_array($group, ['Tech & IT', 'Online & creative', 'Business & professional'], true) ? 'online' : 'hands'; @endphp
                        <p class="sq-group" data-group data-audience="{{ $audience }}">{{ $group }}</p>
                        @foreach($trades as $trade)
                            <label class="sq-chip" data-trade="{{ strtolower($trade) }}" data-audience="{{ $audience }}"><input type="radio" name="trade" value="{{ $trade }}" {{ old('trade', auth()->user()->primary_trade) === $trade ? 'checked' : '' }}>{{ $trade }}</label>
                        @endforeach
                    @endforeach
                </div>
                <label for="trade-other" class="sq-other-label">Not listed? Type it</label>
                <input id="trade-other" name="trade_other" maxlength="100" value="{{ old('trade_other') }}" placeholder="e.g. Ankara bag maker">
            </div>

            <div class="sq-grid">
                <div class="sq-field">
                    <label for="setup-country">Country</label>
                    <select id="setup-country" name="country" required>
                        @foreach(config('marketplace.discovery_countries') as $code => $name)
                            <option value="{{ $code }}" {{ old('country', session('discovery_country', 'NG')) === $code ? 'selected' : '' }}>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sq-field" data-ng-only>
                    <label for="setup-state">State</label>
                    <select id="setup-state" name="state">
                        <option value="">Choose your state</option>
                        @foreach(config('nigeria-states') as $state)<option {{ old('state', auth()->user()->state) === $state ? 'selected' : '' }}>{{ $state }}</option>@endforeach
                    </select>
                </div>
                <div class="sq-field">
                    <label for="setup-city">City or area</label>
                    <input id="setup-city" name="city" maxlength="80" value="{{ old('city', auth()->user()->city) }}" placeholder="e.g. Ikeja, Wuse, Rumuola">
                </div>
            </div>
            <div class="sq-nav"><button type="button" class="sq-ghost" data-prev>← Back</button><button type="button" class="sq-next" data-next>Continue →</button></div>
        </fieldset>

        {{-- Step 3: celebrate and go --}}
        <fieldset class="sq-step" data-step="3">
            <legend class="sq-title"><span class="sq-celebrate" aria-hidden="true">🎉</span>You’re in! +50 XP</legend>
            <p class="sq-sub" data-finish-text>Next we’ll help you get your first customer.</p>
            <ul class="sq-perks">
                <li>✅ Free to join and browse</li>
                <li>🤝 Deal directly: SwiftKudi takes no cut of your pay</li>
                <li>🏅 Earn XP and badges as you grow</li>
            </ul>
            <div class="sq-nav"><button type="button" class="sq-ghost" data-prev>← Back</button><button type="submit" class="sq-next sq-go">Let’s go 🚀</button></div>
        </fieldset>

        <p class="sq-foot">No payment is taken here. <a href="{{ route('opportunities.index') }}">Just looking? Browse first</a></p>
    </form>
</section>
@endsection

@push('scripts')
<script src="{{ asset('js/onboarding-quest.js') }}?v={{ filemtime(public_path('js/onboarding-quest.js')) }}" defer></script>
@endpush
