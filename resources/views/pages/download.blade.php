@extends('layouts.app')
@section('title', 'Download the SwiftKudi Android app')
@section('meta_description', 'Get the free SwiftKudi app for Android from Google Play, or download the APK directly from swiftkudi.com.')
@section('canonical', route('app.download'))

@section('content')
<div class="marketplace-page">
    <div class="marketplace-container max-w-4xl">
        <span class="marketplace-eyebrow">Android app</span>
        <h1 class="marketplace-title">Get SwiftKudi on your phone.</h1>
        <p class="marketplace-subtitle">Find jobs and gigs, message providers and post work. SwiftKudi is free.</p>

        <section class="marketplace-card mt-6 p-6">
            <h2 class="marketplace-section-title">Google Play (recommended)</h2>
            <p class="mt-3 text-sm leading-6">The easiest way to install, with automatic updates.</p>
            <div class="mt-4"><a href="https://play.google.com/store/apps/details?id=com.swiftkudi.swiftkudi" class="marketplace-btn-primary" rel="noopener">Get it on Google Play</a></div>
        </section>

        <section class="marketplace-card mt-6 p-6">
            <h2 class="marketplace-section-title">Direct download (APK)</h2>
            <p class="mt-3 text-sm leading-6">For phones without Google Play. Version 1.0.8, 61 MB, Android 7.0 or newer.</p>
            <div class="mt-4">
                @auth
                    <a href="{{ route('app.download.apk') }}" class="marketplace-btn-secondary">Download APK</a>
                @else
                    <a href="{{ \App\Support\SignupIntent::url('register') }}" class="marketplace-btn-secondary">Sign up free to download the APK</a>
                @endauth
            </div>
            <ul class="mt-4 space-y-2 text-sm leading-6">
                <li>Open the downloaded file. If Android asks, allow your browser to install it.</li>
                <li>The APK does not update itself. Come back here for new versions.</li>
                <li>To switch between this APK and the Google Play version, uninstall the app first. Your account stays.</li>
                <li>Sign in with your email and password if Google sign-in does not work.</li>
            </ul>
            <p class="mt-4 text-xs leading-5 break-all">SHA-256: 89b637aaedc57421cb89853a524cb28c945d8a937bba7b5da81c0e3ae45c0b02</p>
        </section>
    </div>
</div>
@endsection
