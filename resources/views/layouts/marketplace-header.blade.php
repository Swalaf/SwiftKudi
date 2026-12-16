@php
    $navUser = auth()->user();
    $navWallet = $navUser->wallet ?? null;
    $navBalance = $navWallet ? ($navWallet->withdrawable_balance + $navWallet->promo_credit_balance) : 0;
@endphp

<!-- Mobile marketplace navigation -->
<div id="mobile-menu-overlay" class="fixed inset-0 z-40 hidden bg-black/60 lg:hidden" onclick="closeMobileMenu()"></div>
<aside id="mobile-menu" class="fixed inset-y-0 left-0 z-50 flex w-80 max-w-[88vw] -translate-x-full flex-col border-r border-dark-700 bg-dark-950 transition-transform duration-200 lg:hidden" aria-label="Mobile navigation" aria-hidden="true">
    <div class="flex h-16 items-center justify-between border-b border-dark-700 px-5">
        <a href="{{ auth()->check() ? route('dashboard') : url('/') }}" class="flex items-center gap-2.5" aria-label="SwiftKudi home">
            <span class="skt-mark" aria-hidden="true"><i class="fas fa-coins"></i></span>
            <span class="skt-word">Swift<b>Kudi</b></span>
        </a>
        <button type="button" onclick="closeMobileMenu()" class="rounded-lg p-2 text-gray-400 hover:bg-dark-800 hover:text-white" aria-label="Close menu"><i class="fas fa-times"></i></button>
    </div>

    <div class="px-4 pt-4">
        <form method="GET" action="{{ route('opportunities.index') }}" class="marketplace-mobile-search">
            <i class="fas fa-search text-gray-500"></i>
            <input type="search" name="q" maxlength="120" placeholder="Search jobs, gigs, people" aria-label="Search SwiftKudi">
        </form>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto p-4 pb-8" aria-label="Menu">
        <a href="{{ auth()->check() ? route('dashboard') : url('/') }}" class="marketplace-nav-mobile {{ request()->routeIs('dashboard', 'home') ? 'marketplace-nav-mobile-active' : '' }}"><i class="fas fa-house w-5" aria-hidden="true"></i><span>Home</span></a>
        @foreach(config('site-navigation') as $navGroup)
            <details class="skx-mobile-group" {{ request()->routeIs(...$navGroup['active']) ? 'open' : '' }}>
                <summary class="marketplace-nav-mobile"><i class="fas {{ $navGroup['icon'] }} w-5" aria-hidden="true"></i><span>{{ $navGroup['label'] }}</span><i class="fas fa-chevron-down ml-auto text-xs" aria-hidden="true"></i></summary>
                <div class="skx-mobile-items">
                    @foreach($navGroup['items'] as [$navRoute, $navLabel, $navHint, $navIcon])
                        <a href="{{ route(...(array) $navRoute) }}" class="marketplace-nav-mobile {{ request()->fullUrlIs(route(...(array) $navRoute)) ? 'marketplace-nav-mobile-active' : '' }}"><span>{{ $navLabel }}</span></a>
                    @endforeach
                </div>
            </details>
        @endforeach
        @auth
            <div class="my-3 border-t border-dark-700"></div>
            <a href="{{ route('my-work.index') }}" class="marketplace-nav-mobile {{ request()->routeIs('my-work.*', 'contracts.*', 'jobs.applications', 'jobs.my-jobs') ? 'marketplace-nav-mobile-active' : '' }}"><i class="fas fa-list-check w-5" aria-hidden="true"></i><span>My work</span></a>
            <a href="{{ route('chat.index') }}" class="marketplace-nav-mobile {{ request()->routeIs('chat.*') ? 'marketplace-nav-mobile-active' : '' }}"><i class="fas fa-comments w-5" aria-hidden="true"></i><span>Messages</span></a>
            <a href="{{ route('saved.index') }}" class="marketplace-nav-mobile {{ request()->routeIs('saved.*') ? 'marketplace-nav-mobile-active' : '' }}"><i class="fas fa-bookmark w-5" aria-hidden="true"></i><span>Saved</span></a>
            @if($navBalance > 0)
            <a href="{{ route('wallet.index') }}" class="marketplace-nav-mobile {{ request()->routeIs('wallet.*') ? 'marketplace-nav-mobile-active' : '' }}"><i class="fas fa-wallet w-5" aria-hidden="true"></i><span>Wallet</span></a>
            @endif
            <details class="skx-mobile-group">
                <summary class="marketplace-nav-mobile"><i class="fas fa-user w-5" aria-hidden="true"></i><span>Account</span><i class="fas fa-chevron-down ml-auto text-xs" aria-hidden="true"></i></summary>
                <div class="skx-mobile-items">
                    <a href="{{ route('dashboard.profile') }}" class="marketplace-nav-mobile"><span>Profile</span></a>
                    @if(Route::has('notification-settings.edit'))<a href="{{ route('notification-settings.edit') }}" class="marketplace-nav-mobile"><span>Settings</span></a>@endif
                    @if($navUser && $navUser->is_admin)<a href="{{ route('admin.index') }}" class="marketplace-nav-mobile"><span>Admin</span></a>@endif
                </div>
            </details>
        @endauth
    </nav>

    <div class="skt-drawer-theme"><span>Dark mode</span><button type="button" class="skt-icon skt-theme" data-theme-toggle aria-label="Switch light or dark mode"><i class="fas fa-moon sk-moon" aria-hidden="true"></i><i class="fas fa-sun sk-sun" aria-hidden="true"></i></button></div>
    @auth
        <div class="mt-auto border-t border-dark-700 bg-dark-950 p-4">
            <div class="mb-3 flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-indigo-600 text-sm font-bold text-white">{{ strtoupper(substr($navUser->name, 0, 2)) }}</span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-white">{{ $navUser->name }}</p>
                    <p class="text-xs text-gray-400">₦{{ number_format($navBalance, 2) }} available</p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="w-full rounded-lg border border-dark-700 px-4 py-2 text-sm font-medium text-gray-300 hover:border-red-500/50 hover:bg-red-500/10 hover:text-red-300">Sign out</button></form>
        </div>
    @endauth
</aside>

<header class="skt" id="skt">
    <div class="skt-in">
        <a href="{{ auth()->check() ? route('dashboard') : url('/') }}" class="skt-brand" aria-label="SwiftKudi home">
            <span class="skt-mark" aria-hidden="true"><i class="fas fa-coins"></i></span>
            <span class="skt-word">Swift<b>Kudi</b></span>
        </a>

        <nav class="skt-nav" aria-label="Main navigation">
            <div class="skt-dd">
                <a href="{{ route('jobs.index') }}" @class(['is-on' => request()->routeIs('jobs.*', 'opportunities.*', 'ai-work.*', 'matching.*') && request('type') !== 'hire'])>Jobs <i class="fas fa-chevron-down skt-caret" aria-hidden="true"></i></a>
                @include('layouts.partials.header-menu', ['menu' => 'find-work'])
            </div>
            <a href="{{ route('gigs.index') }}" @class(['is-on' => request()->routeIs('gigs.*')])>Gigs</a>
            <div class="skt-dd">
                <a href="{{ route('opportunities.index', ['type' => 'hire']) }}" @class(['is-on' => request()->routeIs(...config('site-navigation.hire.active')) || request('type') === 'hire'])>Hire people <i class="fas fa-chevron-down skt-caret" aria-hidden="true"></i></a>
                @include('layouts.partials.header-menu', ['menu' => 'hire'])
            </div>
            <div class="skt-dd">
                <a href="{{ route('funding.index') }}" @class(['is-on' => request()->routeIs('funding.*')])>Funding <i class="fas fa-chevron-down skt-caret" aria-hidden="true"></i></a>
                @include('layouts.partials.header-menu', ['menu' => 'funding'])
            </div>
            @auth
                <a href="{{ route('my-work.index') }}" @class(['is-on' => request()->routeIs('my-work.*', 'contracts.*', 'jobs.applications', 'jobs.my-jobs')])>My work</a>
            @else
                <div class="skt-dd">
                    <a href="{{ route('guides.index') }}" @class(['is-on' => request()->routeIs('guides.*')])>Guides <i class="fas fa-chevron-down skt-caret" aria-hidden="true"></i></a>
                    @include('layouts.partials.header-menu', ['menu' => 'earn'])
                </div>
            @endauth
        </nav>

        <form method="GET" action="{{ route('opportunities.index') }}" class="skt-search" role="search">
            <i class="fas fa-search" aria-hidden="true"></i>
            <input type="search" name="q" value="{{ request()->routeIs('opportunities.index') ? request('q') : '' }}" maxlength="120" placeholder="Search jobs, gigs, people" aria-label="Search SwiftKudi">
        </form>

        <div class="skt-actions">
            <a href="{{ route('opportunities.index') }}" class="skt-icon skt-search-link" aria-label="Search"><i class="fas fa-search" aria-hidden="true"></i></a>
            <button type="button" class="skt-icon skt-theme" data-theme-toggle aria-label="Switch light or dark mode" title="Light or dark mode"><i class="fas fa-moon sk-moon" aria-hidden="true"></i><i class="fas fa-sun sk-sun" aria-hidden="true"></i></button>
            @auth
                <a href="{{ route('chat.index') }}" class="skt-icon skt-wide-only" aria-label="Messages"><i class="far fa-comments" aria-hidden="true"></i></a>
                <div class="relative" id="notif-bell-wrapper">
                    <button id="notif-bell-btn" type="button" class="skt-icon relative" aria-label="Notifications" onclick="toggleNotifDropdown(event)">
                        <i class="far fa-bell"></i>
                        <span id="notif-badge" class="absolute -right-0.5 -top-0.5 hidden min-w-[18px] h-[18px] items-center justify-center rounded-full bg-indigo-500 px-1 text-[10px] font-bold leading-none text-white">0</span>
                    </button>
                    <div id="notif-dropdown" class="skt-pop absolute right-0 z-[200] mt-2 hidden w-[min(24rem,calc(100vw-2rem))] overflow-hidden" onclick="event.stopPropagation()">
                        <div class="skt-pop-head">
                            <h3>Notifications</h3>
                            <div class="flex items-center gap-3"><button type="button" onclick="markAllNotifRead()" class="skt-pop-link">Mark all read</button><a href="{{ route('notifications.index') }}" class="skt-pop-link">View all</a></div>
                        </div>
                        <div id="notif-list" class="max-h-[420px] overflow-y-auto">
                            <div id="notif-empty" class="hidden px-4 py-10 text-center"><i class="far fa-bell-slash mb-2 block text-2xl opacity-50"></i><p class="text-sm opacity-70">No notifications yet</p></div>
                            <div id="notif-loading" class="px-4 py-7 text-center"><i class="fas fa-spinner fa-spin opacity-60"></i></div>
                        </div>
                    </div>
                </div>
                <details class="skt-account">
                    <summary class="skt-avatar" aria-label="Account menu">{{ strtoupper(substr($navUser->name, 0, 2)) }}</summary>
                    <div class="skt-pop skt-menu-pop">
                        <div class="skt-pop-who"><strong>{{ $navUser->name }}</strong><small>{{ $navUser->email }}</small></div>
                        <a href="{{ route('dashboard.profile') }}"><i class="far fa-user" aria-hidden="true"></i>Profile</a>
                        <a href="{{ route('my-work.index') }}"><i class="fas fa-list-check" aria-hidden="true"></i>My work</a>
                        <a href="{{ route('chat.index') }}"><i class="far fa-comments" aria-hidden="true"></i>Messages</a>
                        <a href="{{ route('saved.index') }}"><i class="far fa-bookmark" aria-hidden="true"></i>Saved</a>
                        <a href="{{ route('reviews.create') }}"><i class="far fa-star" aria-hidden="true"></i>Review SwiftKudi</a>
                        @if($navBalance > 0)<a href="{{ route('wallet.index') }}"><i class="fas fa-wallet" aria-hidden="true"></i>Wallet · ₦{{ number_format($navBalance) }}</a>@endif
                        @if(Route::has('notification-settings.edit'))<a href="{{ route('notification-settings.edit') }}"><i class="fas fa-gear" aria-hidden="true"></i>Settings</a>@endif
                        @if($navUser->is_admin)<a href="{{ route('admin.index') }}"><i class="fas fa-shield-halved" aria-hidden="true"></i>Admin</a>@endif
                        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit"><i class="fas fa-arrow-right-from-bracket" aria-hidden="true"></i>Sign out</button></form>
                    </div>
                </details>
            @else
                <a href="{{ route('login') }}" class="skt-login">Log in</a>
                <a href="{{ route('register') }}" class="skt-cta">Sign up<span class="skt-wide-only">&nbsp;free</span></a>
            @endauth
            <button id="mobile-menu-btn" type="button" onclick="openMobileMenu()" class="skt-icon skt-burger" aria-label="Open menu" aria-controls="mobile-menu" aria-expanded="false"><i class="fas fa-bars" aria-hidden="true"></i></button>
        </div>
    </div>
</header>

{{-- Phone tab bar: the same few destinations on every page and every visit. --}}
<nav class="skx-tabbar lg:hidden" aria-label="Quick navigation">
    <a href="{{ auth()->check() ? route('dashboard') : url('/') }}" class="{{ request()->routeIs('dashboard', 'home') ? 'is-active' : '' }}"><i class="fas fa-house" aria-hidden="true"></i><span>Home</span></a>
    <a href="{{ route('opportunities.index') }}" class="{{ request()->routeIs(...config('site-navigation.find-work.active')) && request('type') !== 'hire' ? 'is-active' : '' }}"><i class="fas fa-briefcase" aria-hidden="true"></i><span>Find work</span></a>
    <a href="{{ route('opportunities.index', ['type' => 'hire']) }}" class="{{ request()->routeIs(...config('site-navigation.hire.active')) || request('type') === 'hire' ? 'is-active' : '' }}"><i class="fas fa-user-tie" aria-hidden="true"></i><span>Hire</span></a>
    @auth
        <a href="{{ route('chat.index') }}" class="{{ request()->routeIs('chat.*') ? 'is-active' : '' }}"><i class="fas fa-comments" aria-hidden="true"></i><span>Messages</span></a>
        <a href="{{ route('dashboard.profile') }}" class="{{ request()->routeIs('dashboard.profile', 'my-work.*', 'saved.*') ? 'is-active' : '' }}"><i class="fas fa-circle-user" aria-hidden="true"></i><span>Me</span></a>
    @else
        <a href="{{ route('funding.index') }}" class="{{ request()->routeIs('funding.*') ? 'is-active' : '' }}"><i class="fas fa-seedling" aria-hidden="true"></i><span>Funding</span></a>
        <a href="{{ route('login') }}" class="{{ request()->routeIs('login') ? 'is-active' : '' }}"><i class="fas fa-right-to-bracket" aria-hidden="true"></i><span>Sign in</span></a>
    @endauth
</nav>
