<!DOCTYPE html>
<html lang="en" data-theme="dark" class="dark">
<head>
    <script>
    // Theme: light by default (it reads as calm and official); a member's own choice wins.
    (function () {
        var root = document.documentElement, saved = null;
        try { saved = localStorage.getItem('sk-theme'); } catch (e) {}
        var theme = root.dataset.forceTheme || saved || 'dark';
        root.dataset.theme = theme;
        root.classList.toggle('dark', theme === 'dark');
    })();
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'SwiftKudi'))</title>
    <meta name="description" content="@yield('meta_description', 'SwiftKudi connects clients with skilled professionals for jobs, services and secure project collaboration.')">
    <meta name="robots" content="@yield('robots', auth()->check() ? 'noindex,nofollow' : 'index,follow')">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <meta property="og:title" content="{{ html_entity_decode(trim($__env->hasSection('og_title') ? $__env->yieldContent('og_title') : ($__env->hasSection('title') ? $__env->yieldContent('title') : config('app.name', 'SwiftKudi'))), ENT_QUOTES | ENT_HTML5) }}">
    <meta property="og:description" content="@yield('og_description', trim($__env->yieldContent('meta_description', 'Hire skilled professionals and find meaningful work on SwiftKudi.')))">
    <meta property="og:url" content="@yield('canonical', url()->current())">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta name="twitter:card" content="summary_large_image">
    <meta property="og:image" content="@yield('og_image', asset('og-share.jpg').'?v='.filemtime(public_path('og-share.jpg')))">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:site_name" content="SwiftKudi">
    <meta property="og:locale" content="en_NG">
    @if(request()->routeIs('home'))
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org',
        '@graph' => [
            ['@type' => 'Organization', 'name' => 'SwiftKudi', 'url' => url('/'), 'logo' => asset('favicon.svg'), 'areaServed' => 'NG',
             'description' => 'Nigerian marketplace for jobs, freelance gigs, paid tasks, professionals and artisans.'],
            ['@type' => 'WebSite', 'name' => 'SwiftKudi', 'url' => url('/'),
             'potentialAction' => ['@type' => 'SearchAction', 'target' => route('opportunities.index') . '?q={search_term_string}', 'query-input' => 'required name=search_term_string']],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endif
    @include('layouts.partials.google-measurement')
    @stack('meta')
    
    {{-- Favicon --}}
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v={{ filemtime(public_path('favicon.svg')) }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}?v={{ filemtime(public_path('manifest.json')) }}">
    <meta name="theme-color" content="#111a2e">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-180.png') }}?v={{ filemtime(public_path('icons/icon-180.png')) }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="SwiftKudi">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v={{ filemtime(public_path('favicon.ico')) }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=optional" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/marketplace.css') }}?v={{ filemtime(public_path('css/marketplace.css')) }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>:root{--font-heading-name:'Plus Jakarta Sans';--font-body-name:'Inter'}body{margin:0;background:#020617;color:#cbd5e1;font-family:Inter,system-ui,sans-serif}main.marketplace-main{padding-top:72px}#flash-messages:empty{display:none}</style>
    @stack('styles')


    <link rel="stylesheet" href="{{ asset('css/discovery.css') }}?v={{ filemtime(public_path('css/discovery.css')) }}">
    <script src="{{ asset('js/discovery-theme.js') }}?v={{ filemtime(public_path('js/discovery-theme.js')) }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/brand-system.css') }}?v={{ filemtime(public_path('css/brand-system.css')) }}">
<link rel="stylesheet" href="{{ asset('css/simple.css') }}?v={{ filemtime(public_path('css/simple.css')) }}">
<link rel="stylesheet" href="{{ asset('css/site-chrome.css') }}?v={{ filemtime(public_path('css/site-chrome.css')) }}">
<script>try{var z=Intl.DateTimeFormat().resolvedOptions().timeZone;if(z&&document.cookie.indexOf('sk_tz=')<0)document.cookie='sk_tz='+encodeURIComponent(z)+';path=/;max-age=31536000;SameSite=Lax'}catch(e){}</script><script src="{{ asset('js/media-fallbacks.js') }}?v={{ filemtime(public_path('js/media-fallbacks.js')) }}" defer></script></head>
<body class="marketplace-app font-body bg-dark-950 text-gray-100 min-h-screen">
    <a class="sk-skip-link" href="#main-content">Skip to content</a>
    <div class="min-h-screen flex flex-col">
        @include('layouts.marketplace-header')

        <!-- Alert messages -->
        <div id="flash-messages" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
            @if(session('success'))
            <div class="mb-4 p-4 rounded-lg bg-green-500/10 border border-green-500/20 text-green-400 flex justify-between items-start">
                <div class="flex items-start space-x-3">
                    <i class="fas fa-check-circle text-green-500 mt-1"></i>
                    <div>
                        <p class="font-semibold">{{ session('success') }}</p>
                    </div>
                </div>
                <button onclick="this.closest('.mb-4').remove()" class="text-green-400 hover:text-green-300 ml-4"><i class="fas fa-times"></i></button>
            </div>
            @endif

            @if(session('error'))
            <div class="mb-4 p-4 rounded-lg bg-red-500/10 border border-red-500/20 text-red-400 flex justify-between items-start">
                <div class="flex items-start space-x-3">
                    <i class="fas fa-exclamation-circle text-red-500 mt-1"></i>
                    <div>
                        <p class="font-semibold">{{ session('error') }}</p>
                    </div>
                </div>
                <button onclick="this.closest('.mb-4').remove()" class="text-red-400 hover:text-red-300 ml-4"><i class="fas fa-times"></i></button>
            </div>
            @endif

            @if(session('warning'))
            <div class="mb-4 p-4 rounded-lg bg-yellow-500/10 border border-yellow-500/20 text-yellow-400 flex justify-between items-start">
                <div class="flex items-start space-x-3">
                    <i class="fas fa-exclamation-triangle text-yellow-500 mt-1"></i>
                    <div>
                        <p class="font-semibold">{{ session('warning') }}</p>
                    </div>
                </div>
                <button onclick="this.closest('.mb-4').remove()" class="text-yellow-400 hover:text-yellow-300 ml-4"><i class="fas fa-times"></i></button>
            </div>
            @endif

            @if(session('info'))
            <div class="mb-4 p-4 rounded-lg bg-blue-500/10 border border-blue-500/20 text-blue-400 flex justify-between items-start">
                <div class="flex items-start space-x-3">
                    <i class="fas fa-info-circle text-blue-500 mt-1"></i>
                    <div>
                        <p class="font-semibold">{{ session('info') }}</p>
                    </div>
                </div>
                <button onclick="this.closest('.mb-4').remove()" class="text-blue-400 hover:text-blue-300 ml-4"><i class="fas fa-times"></i></button>
            </div>
            @endif

            @if(!empty($setupNudge) && !request()->routeIs($setupNudge['route'], 'dashboard'))
            <div class="mb-4 p-4 rounded-lg bg-indigo-500/10 border border-indigo-500/20 text-indigo-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-start space-x-3">
                    <i class="fas fa-list-check text-indigo-400 mt-1" aria-hidden="true"></i>
                    <p class="font-semibold">{{ $setupNudge['message'] }}</p>
                </div>
                <a href="{{ route($setupNudge['route']) }}" class="shrink-0 rounded-lg bg-indigo-500 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-600">Do it now</a>
            </div>
            @endif

            @if($errors->any())
            <div class="mb-4 p-4 rounded-lg bg-red-500/10 border border-red-500/20 text-red-400">
                <div class="flex items-start space-x-3">
                    <i class="fas fa-exclamation-circle text-red-500 mt-1"></i>
                    <div>
                        <p class="font-semibold">Please fix the following errors:</p>
                        <ul class="mt-2 list-disc list-inside text-sm">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
            @endif
        </div>

        @if($xp = session('xp_gain'))
            <div class="sk-xp-toast" role="status">🏆 +{{ $xp['points'] }} XP · {{ $xp['label'] }}@if(!empty($xp['level'])) · Level {{ $xp['level'] }}@endif</div>
        @endif

        <!-- Page Content -->
        <main id="main-content" class="marketplace-main flex-1" tabindex="-1">
            @yield('content')
        </main>
        
        @unless(request()->routeIs('chat.*') || auth()->user()?->is_admin)@include('partials.agency-banner')@endunless
        @include('layouts.site-footer')
    </div>

    <script>
        // Mobile menu functionality
        function openMobileMenu() {
            document.getElementById('mobile-menu').classList.remove('-translate-x-full'); document.getElementById('mobile-menu').setAttribute('aria-hidden','false'); document.getElementById('mobile-menu-btn').setAttribute('aria-expanded','true');
            document.getElementById('mobile-menu-overlay').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }
        
        function closeMobileMenu() {
            document.getElementById('mobile-menu').classList.add('-translate-x-full'); document.getElementById('mobile-menu').setAttribute('aria-hidden','true'); document.getElementById('mobile-menu-btn').setAttribute('aria-expanded','false');
            document.getElementById('mobile-menu-overlay').classList.add('hidden');
            document.body.style.overflow = '';
        }
    </script>

    <script>
    document.addEventListener('keydown', function(e){if(e.key === 'Escape'){closeMobileMenu();document.querySelectorAll('.skt details[open]').forEach(d=>d.removeAttribute('open'));}});
    document.addEventListener('click', function(e){document.querySelectorAll('.skt details[open]').forEach(d=>{if(!d.contains(e.target))d.removeAttribute('open');});});
    </script>
    {{-- Compiled application JS (Alpine, etc.). Use mix to reference built asset. --}}
    <script src="{{ mix('js/app.js') }}" defer></script>

    <script>
        // Initialize Lucide icons - wait for script to load
        var lucideAttempts = 0;
        function initLucideIcons() {
            if (typeof lucide !== 'undefined' && lucide.createIcons) {
                lucide.createIcons();
            } else {
                // Retry briefly; pages without Lucide must not poll forever.
                if (lucideAttempts++ < 20) setTimeout(initLucideIcons, 100);
            }
        }
        // Start checking for lucide
        initLucideIcons();
    </script>

    {{-- Render page-specific scripts pushed via @push('scripts') --}}
    <script>
        // Auto-dismiss flash messages after 6 seconds
        setTimeout(() => {
            try {
                const container = document.getElementById('flash-messages');
                if (!container) return;
                const msgs = container.querySelectorAll('.mb-4');
                msgs.forEach(m => m.remove());
            } catch (e) {
                // ignore
            }
        }, 6000);
    </script>

    <script>
        // Shared helpers for user-friendly form validation feedback across AJAX forms.
        (function () {
            function normalizeErrors(payload) {
                const allErrors = [];

                if (!payload) {
                    return allErrors;
                }

                if (Array.isArray(payload.error_list) && payload.error_list.length) {
                    allErrors.push(...payload.error_list);
                    return allErrors;
                }

                if (payload.errors && typeof payload.errors === 'object') {
                    Object.entries(payload.errors).forEach(([field, messages]) => {
                        const label = String(field).replace(/_/g, ' ').replace(/\b\w/g, function (c) { return c.toUpperCase(); });
                        if (Array.isArray(messages) && messages.length > 0) {
                            allErrors.push(label + ': ' + messages[0]);
                        }
                    });
                }

                if (!allErrors.length && payload.message) {
                    allErrors.push(payload.message);
                }

                return allErrors;
            }

            function showValidationErrors(form, payload, options) {
                if (!form) {
                    return;
                }

                const opts = Object.assign({
                    boxId: 'global-form-error-box',
                    title: 'Please correct the following and try again:',
                }, options || {});

                const existing = document.getElementById(opts.boxId);
                if (existing) {
                    existing.remove();
                }

                const errors = normalizeErrors(payload);
                if (!errors.length) {
                    errors.push('Some submitted data is invalid. Please review the form and try again.');
                }

                const box = document.createElement('div');
                box.id = opts.boxId;
                box.className = 'mb-4 p-4 rounded-lg bg-red-50 text-red-800 border border-red-200';
                box.innerHTML =
                    '<div class="flex items-start">' +
                        '<i class="fas fa-exclamation-circle mt-0.5 mr-3 flex-shrink-0"></i>' +
                        '<div>' +
                            '<p class="font-semibold mb-1">' + opts.title + '</p>' +
                            '<ul class="list-disc pl-5">' + errors.map(function (err) { return '<li>' + err + '</li>'; }).join('') + '</ul>' +
                        '</div>' +
                    '</div>';

                form.insertAdjacentElement('afterbegin', box);
                box.scrollIntoView({ behavior: 'smooth', block: 'center' });

                if (payload && payload.errors && typeof payload.errors === 'object') {
                    const firstField = Object.keys(payload.errors)[0];
                    if (firstField) {
                        const input = form.querySelector('[name="' + firstField + '"]');
                        if (input && typeof input.focus === 'function') {
                            input.focus();
                        }
                    }
                }
            }

            window.SwiftkudiFormFeedback = {
                showValidationErrors: showValidationErrors,
                normalizeErrors: normalizeErrors,
            };
        })();
    </script>

    @auth
    <script>
    /* =========================================================
       In-App Notification Bell
    ========================================================= */
    (function () {
        'use strict';

        const FEED_URL         = '{{ route("notifications.feed") }}';
        const READ_ALL_URL     = '{{ route("notifications.read-all") }}';
        const CSRF_TOKEN       = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const POLL_INTERVAL_MS = 30000; // poll every 30 s

        let dropdownOpen = false;
        let lastFetch    = 0;

        // --- Type → icon / colour ---
        const typeStyles = {
            task_approved  : { icon: 'fa-check-circle',   colour: 'text-green-400'  },
            task_rejected  : { icon: 'fa-times-circle',   colour: 'text-red-400'    },
            new_task       : { icon: 'fa-tasks',           colour: 'text-indigo-400' },
            earnings       : { icon: 'fa-coins',           colour: 'text-yellow-400' },
            withdrawal     : { icon: 'fa-wallet',          colour: 'text-blue-400'   },
            level_up       : { icon: 'fa-arrow-up',        colour: 'text-purple-400' },
            badge_earned   : { icon: 'fa-medal',           colour: 'text-yellow-400' },
            referral       : { icon: 'fa-users',           colour: 'text-green-400'  },
            system         : { icon: 'fa-bell',            colour: 'text-gray-400'   },
        };

        function iconFor(type) {
            const s = typeStyles[type] || typeStyles['system'];
            return `<i class="fas ${s.icon} ${s.colour}"></i>`;
        }

        function timeAgo(dateStr) {
            const diff = Math.floor((Date.now() - new Date(dateStr).getTime()) / 1000);
            if (diff < 60)   return diff + 's ago';
            if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
            if (diff < 86400)return Math.floor(diff / 3600) + 'h ago';
            return Math.floor(diff / 86400) + 'd ago';
        }

        function updateBadge(count) {
            const badge = document.getElementById('notif-badge');
            if (!badge) return;
            if (count > 0) {
                badge.textContent = count > 99 ? '99+' : count;
                badge.classList.remove('hidden');
                badge.classList.add('flex');
            } else {
                badge.classList.add('hidden');
                badge.classList.remove('flex');
            }
        }

        function renderNotifications(items) {
            const list    = document.getElementById('notif-list');
            const empty   = document.getElementById('notif-empty');
            const loading = document.getElementById('notif-loading');
            if (!list) return;

            if (loading) loading.remove();

            // remove old items (keep empty placeholder)
            list.querySelectorAll('.notif-item').forEach(el => el.remove());

            if (!items || items.length === 0) {
                if (empty) empty.classList.remove('hidden');
                return;
            }
            if (empty) empty.classList.add('hidden');

            items.forEach(n => {
                const item = document.createElement('div');
                item.className = 'notif-item flex items-start gap-3 px-4 py-3 cursor-pointer transition-colors ' +
                    (n.is_read ? 'hover:bg-dark-800' : 'bg-indigo-500/5 hover:bg-indigo-500/10 border-l-2 border-indigo-500');
                item.dataset.id = n.id;
                item.innerHTML =
                    `<div class="mt-0.5 flex-shrink-0 w-7 h-7 rounded-full bg-dark-800 flex items-center justify-center text-sm">
                        ${iconFor(n.type)}
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-white truncate">${escHtml(n.title)}</p>
                        <p class="text-xs text-gray-400 line-clamp-2 mt-0.5">${escHtml(n.message)}</p>
                        <p class="text-[10px] text-gray-600 mt-1">${timeAgo(n.created_at)}</p>
                    </div>
                    ${n.is_read ? '' : '<div class="mt-1 flex-shrink-0 w-2 h-2 rounded-full bg-indigo-500"></div>'}`;

                item.addEventListener('click', async () => {
                    const actionUrl = n.data && (n.data.action_url || n.data.url) ? (n.data.action_url || n.data.url) : null;
                    await markOneRead(n.id, item);
                    if (actionUrl && isSafeNotificationUrl(actionUrl)) window.location.assign(actionUrl);
                });
                list.appendChild(item);
            });
        }

        function escHtml(str) {
            return String(str || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
        }

        function isSafeNotificationUrl(url) {
            try {
                const parsed = new URL(url, window.location.origin);
                return parsed.origin === window.location.origin;
            } catch (_) {
                return false;
            }
        }

        async function fetchNotifications(force) {
            const now = Date.now();
            if (!force && now - lastFetch < 10000) return; // debounce
            lastFetch = now;

            try {
                const res  = await fetch(FEED_URL, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                const data = await res.json();
                updateBadge(data.unread_count || 0);
                if (dropdownOpen) {
                    renderNotifications(data.notifications || []);
                }
            } catch (_) { /* silent */ }
        }

        async function markOneRead(id, itemEl) {
            // Optimistically update UI
            if (itemEl) {
                itemEl.classList.remove('bg-indigo-500/5', 'hover:bg-indigo-500/10', 'border-l-2', 'border-indigo-500');
                itemEl.classList.add('hover:bg-dark-800');
                const dot = itemEl.querySelector('.rounded-full.bg-indigo-500');
                if (dot) dot.remove();
            }

            try {
                await fetch('{{ url("/notifications") }}/' + id + '/read', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                });
                await fetchNotifications(true);
            } catch (_) { /* silent */ }
        }

        window.markAllNotifRead = async function () {
            try {
                await fetch(READ_ALL_URL, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                });
                updateBadge(0);
                // Remove unread indicators from all items
                document.querySelectorAll('.notif-item').forEach(el => {
                    el.classList.remove('bg-indigo-500/5', 'hover:bg-indigo-500/10', 'border-l-2', 'border-indigo-500');
                    el.classList.add('hover:bg-dark-800');
                    const dot = el.querySelector('.rounded-full.bg-indigo-500');
                    if (dot) dot.remove();
                });
            } catch (_) { /* silent */ }
        };

        window.toggleNotifDropdown = function (e) {
            e.stopPropagation();
            const dd = document.getElementById('notif-dropdown');
            if (!dd) return;
            dropdownOpen = !dropdownOpen;
            dd.classList.toggle('hidden', !dropdownOpen);
            if (dropdownOpen) {
                fetchNotifications(true);
            }
        };

        // Close on outside click
        document.addEventListener('click', function (e) {
            const wrapper = document.getElementById('notif-bell-wrapper');
            if (wrapper && !wrapper.contains(e.target)) {
                dropdownOpen = false;
                const dd = document.getElementById('notif-dropdown');
                if (dd) dd.classList.add('hidden');
            }
        });

        // Initial fetch + poll
        fetchNotifications(true);
        setInterval(() => fetchNotifications(false), POLL_INTERVAL_MS);
    }());
    </script>
    <script>
    // Light/dark switch: remembers the member's choice on this device.
    document.addEventListener('click', function (event) {
        const toggle = event.target.closest('[data-theme-toggle]');
        if (!toggle) return;
        const root = document.documentElement;
        const next = root.dataset.theme === 'dark' ? 'light' : 'dark';
        root.dataset.theme = next;
        root.classList.toggle('dark', next === 'dark');
        try { localStorage.setItem('sk-theme', next); } catch (e) {}
        const meta = document.querySelector('meta[name="theme-color"]');
        if (meta) meta.setAttribute('content', next === 'dark' ? '#111a2e' : '#faf8ff');
    });
    </script>
    @endauth

    @include('partials.push-alerts')

    @stack('scripts')
@unless(request()->routeIs('start'))@include('partials.support-chat-button')@endunless{{-- not over the ad landing form --}}
<script src="{{ asset('js/photo-preview.js') }}?v={{ @filemtime(public_path('js/photo-preview.js')) }}" defer></script>
<script src="{{ asset('js/ui-feedback.js') }}?v={{ @filemtime(public_path('js/ui-feedback.js')) }}" defer></script>
</body>
</html>
