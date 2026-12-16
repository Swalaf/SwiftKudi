@extends('layouts.app')
@section('title', 'Safety on SwiftKudi')
@section('meta_description', 'How to stay safe on SwiftKudi: agree terms before paying, spot scams, and report problems. What SwiftKudi does to protect members.')
@section('canonical', route('trust.safety'))

@section('content')
<div class="marketplace-page">
    <div class="marketplace-container max-w-4xl">
        <span class="marketplace-eyebrow">Safety</span>
        <h1 class="marketplace-title">Work and hire with confidence.</h1>
        <p class="marketplace-subtitle">A few simple rules keep almost every problem away.</p>

        <section class="marketplace-card mt-6 p-6">
            <h2 class="marketplace-section-title">Golden rules</h2>
            <ul class="mt-4 space-y-3 text-sm leading-6">
                <li><strong>Agree before you pay.</strong> Put the price, deadline and what's included in writing on SwiftKudi. For bigger jobs, pay in stages as work is delivered, never everything up front to someone new.</li>
                <li><strong>SwiftKudi never asks you to pay a provider through us.</strong> SwiftKudi is free to use, so anyone asking you to pay a "SwiftKudi fee" is not us.</li>
                <li><strong>Never pay to get a job.</strong> Real employers do not charge application, training or "registration" fees. Report anyone who asks.</li>
                <li><strong>Keep the conversation here.</strong> Messages and files on SwiftKudi are your record if something goes wrong, and help us act on reports.</li>
                <li><strong>Don't share codes or passwords.</strong> SwiftKudi staff will never ask for your password, OTP or bank PIN.</li>
                <li><strong>Check before you meet.</strong> For artisans and in-person work, meet in a public place first and tell someone where you are going.</li>
            </ul>
        </section>

        <section class="marketplace-card mt-6 p-6">
            <h2 class="marketplace-section-title">Partner listings</h2>
            <p class="mt-3 text-sm leading-6">Some listings come from public sources and are labelled with where they were listed. We only show them when the poster published a direct contact, and you reach them from SwiftKudi. Take extra care: real employers never charge you to apply.</p>
        </section>

        <section class="marketplace-card mt-6 p-6">
            <h2 class="marketplace-section-title">What SwiftKudi does</h2>
            <ul class="mt-4 space-y-2 text-sm leading-6">
                <li>Shows reviews from real completed work so you can choose well.</li>
                <li>Reviews listings and removes anything misleading or unsafe.</li>
                <li>Monitors for fraud and suspends accounts that break these rules.</li>
            </ul>
        </section>

        <section class="marketplace-card mt-6 p-6">
            <h2 class="marketplace-section-title">Report a problem</h2>
            <p class="mt-3 text-sm leading-6">Contact support with the listing, member or contract link and what happened. We review reports and remove anyone breaking these rules.</p>
            <div class="mt-4 flex flex-col gap-3 sm:flex-row"><a href="{{ route('support') }}" class="marketplace-btn-primary">Contact support</a><a href="{{ route('trust.payments') }}" class="marketplace-btn-secondary">How payments work</a></div>
        </section>
    </div>
</div>
@endsection
