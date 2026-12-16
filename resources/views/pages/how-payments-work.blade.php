@extends('layouts.app')
@section('title', 'How payments work | SwiftKudi')
@section('meta_description', 'SwiftKudi is free to use. Buyers and providers pay each other directly; SwiftKudi never holds that money.')
@section('canonical', route('trust.payments'))

@section('content')
@php
    $pass = app(\App\Services\SwiftKudiPass::class);
    $hirePercent = rtrim(rtrim(number_format((float) \App\Models\SystemSetting::getNumber('hire_fee_percent', 5), 2), '0'), '.');
    $hireMin = number_format((float) \App\Models\SystemSetting::getNumber('hire_fee_min', 500));
    $boostFrom = \App\Models\BoostPackage::where('is_active', true)->min('price');
    $emp = \App\Services\EmployerEarnings::class;
    $hireOn = (float) \App\Models\SystemSetting::getNumber('hire_fee_percent', 5) > 0;
    $verifiedPrice = \App\Services\PlatformFeeCheckout::verifiedPrice();
    $anyFee = $pass->enabled() || $boostFrom || $hireOn || $verifiedPrice > 0 || $emp::postPrice() > 0 || $emp::businessPrice() > 0 || $emp::urgentPrice() > 0
        || $emp::applicantUnlockPrice() > 0 || $emp::stateFeaturePrice() > 0 || $emp::employerVerifyPrice() > 0;
@endphp
<div class="marketplace-page">
    <div class="marketplace-container max-w-4xl">
        <span class="marketplace-eyebrow">How payments work</span>
        <h1 class="marketplace-title">{{ $anyFee ? 'SwiftKudi only charges for SwiftKudi.' : 'SwiftKudi is free.' }}</h1>
        <p class="marketplace-subtitle">When you hire someone or buy something, you pay them directly. SwiftKudi never collects, holds or takes a cut of that money.</p>

        <section class="marketplace-card mt-6 p-6">
            <h2 class="marketplace-section-title">Free</h2>
            <p class="mt-3 text-sm leading-6">@if($anyFee)Joining, browsing, saving, alerts, messaging, posting your first job each month, listing your services and products, and applying to a few gigs every month.@else Everything: joining, browsing, alerts, applying to jobs and gigs, messaging providers, posting jobs and gigs, seeing applicants' contacts, hiring, listing your services and products, and getting verified. There are no SwiftKudi fees.@endif</p>
        </section>

        @if($anyFee)
        <section class="marketplace-card mt-6 p-6">
            <h2 class="marketplace-section-title">What SwiftKudi charges (paid securely through Paystack)</h2>
            <ul class="mt-4 space-y-2 text-sm leading-6">
                @if($pass->enabled())<li><strong>SwiftKudi Pass:</strong> ₦{{ number_format($pass->price()) }} for {{ $pass->days() }} days, after your free application and free new conversation each month. It doesn't renew on its own.</li>@endif
                @if($pass->weekEnabled())<li><strong>Weekly Pass:</strong> ₦{{ number_format($pass->weekPrice()) }} for {{ $pass->weekDays() }} days, if you only need a short burst.</li>@endif
                <li><strong>Verified badge:</strong> {{ $verifiedPrice > 0 ? 'a one-time ₦' . number_format(\App\Services\PlatformFeeCheckout::verifiedPrice()) . ' review fee' : 'free' }} to have your ID checked and show clients you're real.</li>
                @if($boostFrom)<li><strong>Boost:</strong> from ₦{{ number_format($boostFrom) }}, to show your listing at the top, marked Featured.</li>@endif
                @if($emp::postPrice() > 0)<li><strong>Extra job post:</strong> your first post each month is free; each extra post is ₦{{ number_format($emp::postPrice()) }}.</li>@endif
                @if($emp::businessPrice() > 0)<li><strong>Business plan:</strong> ₦{{ number_format($emp::businessPrice()) }} for {{ $emp::businessDays() }} days: {{ $emp::businessPosts() }} job posts and every applicant's contact details.</li>@endif
                @if($emp::urgentPrice() > 0)<li><strong>Urgent hiring tag:</strong> ₦{{ number_format($emp::urgentPrice()) }} to mark a job Urgent and list it first for {{ $emp::urgentDays() }} days.</li>@endif
                @if($emp::applicantUnlockPrice() > 0)<li><strong>Applicant contacts:</strong> the first {{ $emp::applicantFreeContacts() }} applicants' phone and email are free; ₦{{ number_format($emp::applicantUnlockPrice()) }} shows the rest for that job.</li>@endif
                @if($emp::stateFeaturePrice() > 0)<li><strong>Featured in your state:</strong> ₦{{ number_format($emp::stateFeaturePrice()) }} for {{ $emp::stateFeatureDays() }} days at the top of searches in your state, for professionals and artisans.</li>@endif
                @if($emp::employerVerifyPrice() > 0)<li><strong>Verified employer:</strong> a one-time ₦{{ number_format($emp::employerVerifyPrice()) }} review of your business documents.</li>@endif
                @if($hireOn)<li><strong>Hiring fee:</strong> {{ $hirePercent }}% of the agreed amount (minimum ₦{{ $hireMin }}), paid by the client when hiring from a job post.</li>@endif
            </ul>
            <p class="mt-3 text-xs text-gray-500">Every price is shown before you pay. Payments go to SwiftKudi's own Paystack account and never top up a wallet.</p>
        </section>
        @endif

        <section class="marketplace-card mt-6 p-6">
            <h2 class="marketplace-section-title">Paying a freelancer, artisan or seller</h2>
            <ol class="mt-4 space-y-3 text-sm leading-6">
                <li><strong>1. Agree in writing on SwiftKudi.</strong> Use messages or the contract workroom to set the scope, price and deadline.</li>
                <li><strong>2. Pay them directly</strong> by transfer, POS or cash, as you agree. Pay in stages for bigger jobs.</li>
                <li><strong>3. Approve and review.</strong> Marking work approved and leaving a review helps everyone hire well.</li>
            </ol>
            <a href="{{ route('trust.safety') }}" class="mt-3 inline-block text-sm font-semibold text-indigo-300">Stay safe when paying directly →</a>
        </section>

        <section class="marketplace-card mt-6 p-6">
            <h2 class="marketplace-section-title">Receipts, refunds and older balances</h2>
            <p class="mt-3 text-sm leading-6">Receipts for anything you paid SwiftKudi before are under <strong>Fees &amp; receipts</strong>. For a billing problem, contact support with the reference. If you have an older wallet balance from before, it's still yours: you can withdraw it from your wallet page.</p>
        </section>

        <div class="mt-6 flex flex-col gap-3 sm:flex-row">
            <a href="{{ route('gigs.index') }}" class="marketplace-btn-primary">Find a gig</a>
            <a href="{{ route('gigs.create') }}" class="marketplace-btn-secondary">Post a gig free</a>
        </div>
    </div>
</div>
@endsection
