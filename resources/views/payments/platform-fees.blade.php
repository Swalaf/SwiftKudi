@extends('layouts.app')
@section('title', 'SwiftKudi fees & receipts')
@section('robots', 'noindex,nofollow')
@section('content')
@php
    $pass = app(\App\Services\SwiftKudiPass::class);
    $hirePercent = rtrim(rtrim(number_format((float) \App\Models\SystemSetting::getNumber('hire_fee_percent', 5), 2), '0'), '.');
    $hireMin = number_format((float) \App\Models\SystemSetting::getNumber('hire_fee_min', 500));
    $hireMax = (float) \App\Models\SystemSetting::getNumber('hire_fee_max', 20000);
    $boostFrom = \App\Models\BoostPackage::where('is_active', true)->min('price');
    $upfront = \App\Services\OnboardingSettingsService::isActivationRequiredUpfront(auth()->user()->account_type ?? 'earner');
@endphp
<div class="marketplace-page">
    <div class="marketplace-container max-w-4xl">
        <span class="marketplace-eyebrow">Fees &amp; receipts</span>
        <h1 class="marketplace-title">You only pay SwiftKudi for SwiftKudi.</h1>
        <p class="marketplace-subtitle">Joining, browsing, saving and messaging are free. When you buy or sell work, you pay the other person directly; SwiftKudi never holds that money.</p>

        <div class="mt-6 grid gap-4 md:grid-cols-2">
            @if($pass->enabled())
                <section class="marketplace-card p-5">
                    <h2 class="marketplace-section-title">SwiftKudi Pass</h2>
                    <p class="mt-1 text-2xl font-bold">₦{{ number_format($pass->price()) }} <small class="text-sm font-normal text-slate-500">/ {{ $pass->days() }} days</small></p>
                    @if($pass->weekEnabled())<p class="text-sm text-slate-500">or ₦{{ number_format($pass->weekPrice()) }} for {{ $pass->weekDays() }} days</p>@endif
                    <p class="mt-2 text-sm text-slate-500">Unlimited applications, conversations and job posts. Your proposals are shown first.</p>
                    <a href="{{ route('pass.show') }}" class="marketplace-btn-primary mt-4 w-full justify-center">{{ $pass->isActive(auth()->user()) ? 'Pass active · extend' : 'Get the Pass' }}</a>
                </section>
            @endif
            <section class="marketplace-card p-5">
                <h2 class="marketplace-section-title">Boost a listing</h2>
                <p class="mt-1 text-2xl font-bold">{{ $boostFrom ? 'From ₦' . number_format($boostFrom) : 'Coming soon' }}</p>
                <p class="mt-2 text-sm text-slate-500">Show your job, service or product at the top of searches and feeds, marked Featured.</p>
                <a href="{{ route('boost.index') }}" class="marketplace-btn-secondary mt-4 w-full justify-center">Boost a listing</a>
            </section>
            <section class="marketplace-card p-5">
                <h2 class="marketplace-section-title">Verified badge</h2>
                <p class="mt-1 text-2xl font-bold">{{ \App\Services\PlatformFeeCheckout::verifiedPrice() > 0 ? '₦' . number_format(\App\Services\PlatformFeeCheckout::verifiedPrice()) : 'Free' }} <small class="text-sm font-normal text-slate-500">one-time</small></p>
                <p class="mt-2 text-sm text-slate-500">We check your ID so clients can trust you. Verified members get more replies and rank higher.</p>
                <a href="{{ route('verified.show') }}" class="marketplace-btn-secondary mt-4 w-full justify-center">{{ auth()->user()->isVerified() ? 'You\'re verified ✓' : 'Get verified' }}</a>
            </section>
            <section class="marketplace-card p-5">
                <h2 class="marketplace-section-title">Hiring fee</h2>
                <p class="mt-1 text-2xl font-bold">{{ $hirePercent }}%</p>
                <p class="mt-2 text-sm text-slate-500">Paid by the client when hiring from a job post (min ₦{{ $hireMin }}{{ $hireMax > 0 ? ', max ₦' . number_format($hireMax) : '' }}). You then pay the freelancer directly.</p>
            </section>
        </div>

        @if($upfront && !auth()->user()->wallet?->is_activated && $price > 0)
            <section class="marketplace-card mt-4 p-5">
                <h2 class="marketplace-section-title">Account activation · ₦{{ number_format($price / 100) }}</h2>
                <form method="POST" action="{{ route('platform-fees.checkout') }}" class="mt-3 space-y-3">@csrf
                    <input type="hidden" name="fee_key" value="activation">
                    <label class="flex items-start gap-3 text-sm"><input type="checkbox" name="confirm" value="1" required> I understand this one-time payment is for SwiftKudi account activation only.</label>
                    <button class="marketplace-btn-primary">Continue to Paystack</button>
                </form>
            </section>
        @endif

        <section class="mt-8">
            <h2 class="marketplace-section-title">Your receipts</h2>
            <div class="mt-3 space-y-3">
                @forelse($purchases as $p)
                    <div class="marketplace-card flex flex-col gap-1 p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div><strong>{{ \App\Services\PlatformFeeCheckout::label($p->fee_key) }} · ₦{{ number_format($p->amount_minor / 100, 2) }}</strong>
                            <p class="text-xs text-slate-500">{{ \Illuminate\Support\Carbon::parse($p->created_at)->format('j M Y, g:ia') }} · {{ $p->reference }}</p></div>
                        <div class="text-sm">
                            @if($p->status === 'paid')<span class="font-semibold text-emerald-500">Paid</span>
                            @else<a class="font-semibold underline" href="{{ route('platform-fees.callback', ['reference' => $p->reference]) }}">Pending · check status</a>@endif
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No SwiftKudi payments yet.</p>
                @endforelse
            </div>
        </section>

        <p class="mt-6 text-sm text-slate-500">Have an older wallet balance? It's still yours. <a class="underline" href="{{ route('wallet.index') }}">See your balance and withdraw it</a>. Questions about a charge? <a class="underline" href="{{ route('support') }}">Contact support</a> with the reference. <a class="underline" href="{{ route('trust.payments') }}">How payments work</a></p>
    </div>
</div>
@endsection
