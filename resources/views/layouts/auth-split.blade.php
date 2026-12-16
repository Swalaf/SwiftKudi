{{-- Sign in and Create account: a split screen. Included by layouts.guest for those two routes only. --}}
@php
    $isLogin = request()->routeIs('login');
    $counts = optional(\Illuminate\Support\Facades\Cache::get('home:blocks:v2'))['counts'] ?? null;
@endphp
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
    <title>{{ $title ?? config('app.name', 'SwiftKudi') }}</title>
    @include('layouts.partials.google-measurement')
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v={{ filemtime(public_path('favicon.svg')) }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v={{ filemtime(public_path('favicon.ico')) }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}?v={{ @filemtime(public_path('css/auth.css')) }}">
    <script src="{{ mix('js/app.js') }}" defer></script>
</head>
<body class="ska">
    <aside class="ska-hero">
        <a href="{{ route('home') }}" class="ska-brand"><span class="ska-mark"><i class="fas fa-coins" aria-hidden="true"></i></span><span>Swift<b>Kudi</b></span></a>
        <div class="ska-pitch">
            <h2>One account for work, hiring and funding.</h2>
            <p>Jobs and gigs with the employer's own contact, trusted artisans and professionals, and open grants, all in one place.</p>
            <ul>
                <li><i class="fas fa-address-card" aria-hidden="true"></i><span><strong>Real contacts only</strong><small>Every listing shows how to reach the person behind it.</small></span></li>
                <li><i class="fas fa-hand" aria-hidden="true"></i><span><strong>Never pay to apply</strong><small>Real employers don't charge you. Report anyone who does.</small></span></li>
                <li><i class="fas fa-seedling" aria-hidden="true"></i><span><strong>Funding with deadlines</strong><small>Grants, fellowships and scholarships, with how to apply.</small></span></li>
                <li><i class="fas fa-user-check" aria-hidden="true"></i><span><strong>Hire directly</strong><small>Agree the details between you. SwiftKudi never holds your money.</small></span></li>
            </ul>
        </div>
        @if($counts)
        <dl class="ska-stats">
            <div><dt>{{ number_format($counts['jobs'] ?? 0) }}</dt><dd>Jobs</dd></div>
            <div><dt>{{ number_format($counts['people'] ?? 0) }}</dt><dd>People to hire</dd></div>
            <div><dt>{{ number_format($counts['funding'] ?? 0) }}</dt><dd>Funding open</dd></div>
        </dl>
        @endif
    </aside>

    <main class="ska-panel">
        <a href="{{ route('home') }}" class="ska-brand ska-brand-small"><span class="ska-mark"><i class="fas fa-coins" aria-hidden="true"></i></span><span>Swift<b>Kudi</b></span></a>
        <div class="ska-card">
            <nav class="ska-tabs" aria-label="Account">
                <a href="{{ route('login') }}" @if($isLogin) class="is-on" aria-current="page" @endif>Sign in</a>
                <a href="{{ route('register') }}" @if(!$isLogin) class="is-on" aria-current="page" @endif>Create account</a>
            </nav>
            {{ $slot }}
        </div>
        <p class="ska-foot"><a href="{{ route('home') }}">← Back to SwiftKudi</a></p>
        <p class="ska-safe">Never share your password or verification code with anyone.</p>
        @include('partials.agency-banner')
    </main>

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
