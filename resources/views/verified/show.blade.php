@extends('layouts.app')
@section('title', 'Get Verified | SwiftKudi')
@section('robots', 'noindex,nofollow')
@section('content')
<div class="marketplace-page">
    <div class="marketplace-container max-w-3xl">
        <span class="marketplace-eyebrow">Verified badge</span>
        <h1 class="marketplace-title">Show clients you're the real deal. @include('partials.verified-badge', ['user' => null, 'force' => true])</h1>
        <p class="marketplace-subtitle">Verified members get more replies and hires: clients trust a checked ID. Your badge shows on your profile, services and proposals, and you rank a little higher.</p>

        @if(session('success'))<div class="marketplace-alert marketplace-alert-success mt-4">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="marketplace-alert marketplace-alert-warning mt-4">{{ session('error') }}</div>@endif
        @if(session('info'))<div class="marketplace-alert mt-4">{{ session('info') }}</div>@endif

        @if($user->isVerified())
            <section class="marketplace-card mt-6 p-6 text-center">
                <div class="text-5xl">✅</div>
                <h2 class="mt-3 text-xl font-bold">You're Verified</h2>
                <p class="mt-1 text-sm text-slate-500">Since {{ $user->verified_at->format('j M Y') }}. Keep your details accurate to keep it.</p>
            </section>
        @elseif($latest && $latest->status === 'pending')
            <section class="marketplace-card mt-6 p-6 text-center">
                <div class="text-5xl">🔎</div>
                <h2 class="mt-3 text-xl font-bold">We're reviewing your documents</h2>
                <p class="mt-1 text-sm text-slate-500">Usually within 2 working days. We'll notify you as soon as it's done.</p>
            </section>
        @elseif($latest && $latest->status === 'submitted')
            <section class="marketplace-card mt-6 p-6">
                <h2 class="marketplace-section-title">One step left</h2>
                <p class="mt-2 text-sm text-slate-500">Your documents are saved. Pay the one-time ₦{{ number_format($price) }} review fee to send them for checking.</p>
                <form method="POST" action="{{ route('verified.pay') }}" class="mt-4">@csrf<button class="marketplace-btn-primary">Pay ₦{{ number_format($price) }} with Paystack</button></form>
            </section>
        @else
            @if($latest && $latest->status === 'rejected')
                <div class="marketplace-alert marketplace-alert-warning mt-6">We couldn't verify your last submission: {{ $latest->rejection_reason }} @if($freeRetry)Your next try is free.@endif</div>
            @endif
            <section class="marketplace-card mt-6 p-6">
                <h2 class="marketplace-section-title">Get verified in 2 minutes</h2>
                <ol class="mt-3 list-decimal space-y-1 pl-5 text-sm text-slate-500">
                    <li>Take a clear photo of your ID.</li>
                    <li>Take a selfie holding the same ID next to your face.</li>
                    <li>{{ $price > 0 && !$freeRetry ? 'Pay a one-time ₦' . number_format($price) . ' review fee.' : 'Send it to us. No fee.' }} A real person checks it.</li>
                </ol>
                <form method="POST" action="{{ route('verified.submit') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                    @csrf
                    <div class="block"><span class="marketplace-label">ID type</span>
                        @include('partials.choice-cards', ['name' => 'id_type', 'label' => 'ID type', 'required' => true, 'columns' => 2, 'selected' => old('id_type', 'nin'), 'options' => ['nin' => ['NIN slip or card', null, 'fa-id-card'], 'voters_card' => ["Voter's card", null, 'fa-id-card-clip'], 'drivers_licence' => ["Driver's licence", null, 'fa-car'], 'passport' => ['International passport', null, 'fa-passport']]])</div>
                    <label class="block"><span class="marketplace-label">Last 4 characters of the ID number</span>
                        <input name="id_last4" maxlength="4" value="{{ old('id_last4') }}" class="marketplace-input" required placeholder="e.g. 7K21"></label>
                    <label class="block"><span class="marketplace-label">Photo of your ID</span><input type="file" name="id_document" accept="image/*" class="marketplace-input" required></label>
                    <label class="block"><span class="marketplace-label">Selfie holding the ID</span><input type="file" name="selfie" accept="image/*" capture="user" class="marketplace-input" required></label>
                    <label class="flex items-start gap-3 text-sm"><input type="checkbox" name="consent" value="1" required> This is my own ID. I agree SwiftKudi may check it; the photos are deleted after the review.</label>
                    @if($errors->any())<div class="marketplace-alert marketplace-alert-warning">{{ $errors->first() }}</div>@endif
                    <button class="marketplace-btn-primary w-full justify-center">{{ $price > 0 && !$freeRetry ? 'Continue to pay ₦' . number_format($price) : 'Send for review' }}</button>
                </form>
            </section>
        @endif
        @if($businessPrice >= 0)
        <section class="marketplace-card mt-8 p-6" id="business">
            <span class="marketplace-eyebrow">For employers</span>
            <h2 class="marketplace-section-title">Verified employer @include('partials.employer-badge', ['user' => null, 'force' => true])</h2>
            <p class="mt-2 text-sm text-slate-500">Job seekers reply faster to businesses they can trust. The badge shows on every job you post.</p>
            @if($user->employer_verified_at)
                <p class="mt-4 font-semibold">✅ Your business is verified, since {{ $user->employer_verified_at->format('j M Y') }}.</p>
            @elseif($business && $business->status === 'pending')
                <p class="mt-4 font-semibold">🔎 We're reviewing {{ $business->business_name }}. Usually within 2 working days.</p>
            @elseif($business && $business->status === 'submitted')
                <p class="mt-4 text-sm text-slate-500">Your documents for {{ $business->business_name }} are saved. Pay the one-time ₦{{ number_format($businessPrice) }} review fee to send them for checking.</p>
                <form method="POST" action="{{ route('verified.business.pay') }}" class="mt-3">@csrf<button class="marketplace-btn-primary">Pay ₦{{ number_format($businessPrice) }} with Paystack</button></form>
            @else
                @if($business && $business->status === 'rejected')<div class="marketplace-alert marketplace-alert-warning mt-4">We couldn't verify {{ $business->business_name }}: {{ $business->rejection_reason }}</div>@endif
                <form method="POST" action="{{ route('verified.business') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                    @csrf
                    <label class="block"><span class="marketplace-label">Business name (as registered)</span><input name="business_name" maxlength="150" value="{{ old('business_name') }}" class="marketplace-input" required></label>
                    <div class="block"><span class="marketplace-label">Registration</span>
                        @include('partials.choice-cards', ['name' => 'business_type', 'label' => 'Registration', 'required' => true, 'columns' => 3, 'selected' => old('business_type', 'cac_rc'), 'options' => collect($businessTypes)->map(fn ($label) => [$label, null, 'fa-building'])->all()])</div>
                    <label class="block"><span class="marketplace-label">Last 4 characters of the registration number</span><input name="reg_last4" maxlength="4" value="{{ old('reg_last4') }}" class="marketplace-input" required placeholder="e.g. 4821"></label>
                    <label class="block"><span class="marketplace-label">Photo of the registration certificate</span><input type="file" name="certificate" accept="image/*" class="marketplace-input" required></label>
                    <label class="block"><span class="marketplace-label">Photo of the owner's or director's ID</span><input type="file" name="owner_id" accept="image/*" class="marketplace-input" required></label>
                    <label class="flex items-start gap-3 text-sm"><input type="checkbox" name="consent" value="1" required> I own or represent this business. SwiftKudi may check it; the photos are deleted after the review.</label>
                    <button class="marketplace-btn-primary w-full justify-center">{{ $businessPrice > 0 ? 'Continue to pay ₦' . number_format($businessPrice) : 'Send for review' }}</button>
                </form>
            @endif
        </section>
        @endif
        <p class="mt-6 text-xs text-slate-500">We only keep the type of ID and its last 4 characters. Images are deleted as soon as we decide. <a class="underline" href="{{ route('legal.privacy') }}">Privacy policy</a></p>
    </div>
</div>
@endsection
