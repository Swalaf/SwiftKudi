@extends('layouts.app')

@section('title', 'Business plan | SwiftKudi')

@section('content')
{{-- For employers who hire often: job posts plus every applicant's contacts, paid once via Paystack. --}}
@php
    $fees = \App\Services\EmployerEarnings::class;
    $user = auth()->user();
@endphp
<div class="marketplace-page">
    <div class="marketplace-container max-w-2xl">
        <p class="marketplace-eyebrow">For employers</p>
        <h1 class="marketplace-title">Hire faster with the Business plan</h1>
        <p class="marketplace-subtitle">For businesses that post jobs often and want to call good applicants straight away.</p>

        <section class="marketplace-card mt-6 p-6">
            @if($fees::isBusiness($user))
                <h2 class="marketplace-section-title">Your Business plan is active</h2>
                <p class="mt-2 text-sm text-slate-500">Until {{ $user->business_until->format('j M Y') }}. You have {{ (int) $user->post_credits }} job {{ (int) $user->post_credits === 1 ? 'post' : 'posts' }} left, and every applicant's contacts are visible.</p>
                <a href="{{ route('jobs.create') }}" class="marketplace-btn marketplace-btn-primary mt-4 w-full justify-center">Post a job</a>
            @elseif($fees::businessPrice() > 0)
                <ul class="space-y-3 text-sm">
                    <li><strong>{{ $fees::businessPosts() }} job posts</strong> to use within {{ $fees::businessDays() }} days, on top of your free post each month.</li>
                    <li><strong>Every applicant's phone, email and WhatsApp</strong> on all your jobs, not just the first {{ $fees::applicantFreeContacts() }}.</li>
                    <li><strong>Pay once with Paystack.</strong> Nothing renews by itself.</li>
                </ul>
                <form method="POST" action="{{ route('fees.start') }}" class="mt-5">
                    @csrf
                    <input type="hidden" name="fee_key" value="business">
                    <input type="hidden" name="return" value="{{ route('jobs.create') }}">
                    <button type="submit" class="marketplace-btn marketplace-btn-primary w-full justify-center">Get the Business plan · ₦{{ number_format($fees::businessPrice()) }} for {{ $fees::businessDays() }} days</button>
                </form>
                <p class="sk-free-hint">Only need one more post? It's ₦{{ number_format($fees::postPrice()) }} each from the Post a job page.</p>
            @else
                <p class="text-sm text-slate-500">The Business plan isn't on sale right now.</p>
            @endif
        </section>

        @unless($user->employer_verified_at)
            <section class="marketplace-card mt-4 p-6">
                <h2 class="marketplace-section-title">Get the Verified employer badge</h2>
                <p class="mt-2 text-sm text-slate-500">Job seekers reply faster to businesses they can trust.</p>
                <a href="{{ route('verified.show') }}#business" class="marketplace-btn marketplace-btn-secondary mt-3 w-full justify-center">Verify my business</a>
            </section>
        @endunless
    </div>
</div>
@endsection
