@if(request()->routeIs('login', 'register'))
@include('layouts.auth-split')
@php return; @endphp
@endif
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
    <meta name="robots" content="noindex,nofollow">
    <title>@hasSection('title') @yield('title') @else {{ $title ?? config('app.name', 'SwiftKudi') }} @endif</title>
    @include('layouts.partials.google-measurement')
    
    {{-- Favicon --}}
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v={{ filemtime(public_path('favicon.svg')) }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v={{ filemtime(public_path('favicon.ico')) }}">
    
    {{-- Laravel Mix Assets - Tailwind CSS compiled via Mix --}}
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script src="{{ mix('js/app.js') }}" defer></script>
    
    {{-- External Libraries --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=optional" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=optional" rel="stylesheet">

    <style>
        :root {
            --font-heading-name: 'Plus Jakarta Sans';
            --font-body-name: 'Inter';
        }
        
        /* Dark mode base styles */
        body {
            background-color: #020617;
            color: #f1f5f9;
        }

        /* Form controls */
        input[type="text"],
        input[type="email"],
        input[type="password"],
        input[type="number"],
        select,
        textarea {
            background-color: #0f172a !important;
            color: #e2e8f0 !important;
            border-color: #334155 !important;
        }

        input:focus,
        select:focus,
        textarea:focus {
            border-color: #6366f1 !important;
            outline: none;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2);
        }

        input::placeholder,
        textarea::placeholder {
            color: #64748b !important;
        }

        /* Scrollbar styling */
        ::-webkit-scrollbar {
            width: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: #0f172a;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #334155;
            border-radius: 4px;
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/marketplace.css') }}">


    <link rel="stylesheet" href="{{ asset('css/discovery.css') }}?v={{ filemtime(public_path('css/discovery.css')) }}">
    <script src="{{ asset('js/discovery-theme.js') }}?v={{ filemtime(public_path('js/discovery-theme.js')) }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/brand-system.css') }}?v={{ filemtime(public_path('css/brand-system.css')) }}"><script src="{{ asset('js/media-fallbacks.js') }}?v={{ filemtime(public_path('js/media-fallbacks.js')) }}" defer></script></head>
<body class="marketplace-guest font-body bg-dark-950 text-gray-100 min-h-screen">

    <div class="min-h-screen flex flex-col">
        <!-- Header -->
        <header class="py-4 lg:py-6">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex justify-between items-center">
                <a href="{{ route('home') }}" class="flex items-center group">
                    <div class="w-9 h-9 lg:w-10 lg:h-10 bg-indigo-600 rounded-xl flex items-center justify-center mr-2 lg:mr-3">
                        <i class="fas fa-coins text-white text-base lg:text-lg"></i>
                    </div>
                    <span class="font-bold text-lg lg:text-xl text-white">SwiftKudi</span>
                </a>
            </div>
        </header>

        <!-- Main Content -->
        <main class="flex-1 flex items-center justify-center px-4 sm:px-6 lg:px-8 py-4 lg:py-8">
            <div class="w-full max-w-md">
                <div class="auth-marketplace-shell p-6 sm:p-8">
                    @if(request()->routeIs('login', 'register'))
                    <div class="sf-auth-intro"><span class="sf-eyebrow">YOUR NEXT CHAPTER</span><h1>{{ request()->routeIs('login') ? 'Good to have you back.' : 'Make room for possibility.' }}</h1><p>{{ request()->routeIs('login') ? 'Sign in to manage your work, conversations and connections.' : 'Create your account, choose your focus and take the next step.' }}</p></div>
                    @endif
                    @isset($slot)
                        {{ $slot }}
                    @else
                        @yield('content')
                    @endisset
                </div>
                <p class="mt-5 text-center text-xs leading-5 text-gray-500">Secure marketplace access. Never share your password or verification code with anyone.</p>
            </div>
        </main>

        @include('partials.agency-banner')

        <!-- Footer -->
        <footer class="py-4 lg:py-6">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                <p class="text-sm text-gray-500">© {{ date('Y') }} SwiftKudi. All rights reserved.</p>
            <p class="sm-credit" style="margin:12px 0 0;padding:0;text-align:center;font-size:13px;line-height:1.6">Built by <a style="display:inline;margin:0;padding:0;color:inherit;text-decoration:underline" href="https://swiftmynd.top" target="_blank" rel="noopener">Swiftmynd Technologies Ltd</a> · <a style="display:inline;margin:0;padding:0;color:inherit;text-decoration:underline" href="https://play.google.com/store/apps/developer?id=Deepmynd+Technologies+Ltd" target="_blank" rel="noopener">Apps</a> · <a style="display:inline;margin:0;padding:0;color:inherit;text-decoration:underline" href="https://wa.me/2347011401387" target="_blank" rel="noopener">Hire me</a></p></div>
        </footer>
    </div>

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
<script src="{{ asset('js/ui-feedback.js') }}?v={{ @filemtime(public_path('js/ui-feedback.js')) }}" defer></script>
@include('partials.support-chat-button')
</body>
</html>
