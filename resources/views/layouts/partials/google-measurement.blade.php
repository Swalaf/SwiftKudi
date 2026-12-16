@php
    $googleAnalyticsId = \App\Services\GoogleMeasurement::analyticsId();
    $googleSiteVerification = \App\Services\GoogleMeasurement::siteVerification();
@endphp
@if($googleSiteVerification)
    <meta name="google-site-verification" content="{{ $googleSiteVerification }}">
@endif
@if($googleAnalyticsId)
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $googleAnalyticsId }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', @json($googleAnalyticsId), {
            'allow_google_signals': false,
            'allow_ad_personalization_signals': false,
            'send_page_view': true
        });
        @if($signup = session('ga_sign_up'))
        // Counted once, on the first page after signing up, so GA4 can report signups per ad source.
        gtag('event', 'sign_up', {'method': @json($signup['method']), 'signup_source': @json($signup['source'])});
        @endif
    </script>
@endif
