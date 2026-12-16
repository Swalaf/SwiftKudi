@extends('layouts.app')

@section('title', 'Find paid jobs and gigs in Nigeria | SwiftKudi')
@section('meta_description', 'Free to join. Find jobs, freelance gigs and paid tasks in Nigeria, and contact employers straight from your phone.')

@section('content')
{{-- Ad landing page: what SwiftKudi is, real open work, then a three-field signup. --}}
<div class="sk-start">
    <section class="sk-start-hero">
        <p class="marketplace-eyebrow">Free to join</p>
        <h1>Find paid jobs and gigs in Nigeria</h1>
        <p class="sk-start-lead">
            @if($newThisWeek > 0)<strong>{{ number_format($newThisWeek) }} new</strong> jobs, gigs and paid tasks this week. @endif
            Apply or contact employers straight from your phone.
        </p>
        <ul class="sk-start-facts">
            @if($openJobs > 0)<li><i class="fas fa-briefcase" aria-hidden="true"></i> {{ number_format($openJobs) }} open opportunities</li>@endif
            @if($services > 0)<li><i class="fas fa-user-tie" aria-hidden="true"></i> {{ number_format($services) }} services to hire</li>@endif
            <li><i class="fas fa-circle-check" aria-hidden="true"></i> No fee to sign up</li>
        </ul>
    </section>

    <section class="marketplace-card sk-start-form" id="join" aria-labelledby="join-title">
        <h2 id="join-title">Create your free account</h2>
        <form method="POST" action="{{ route('register') }}" class="mt-4 space-y-3">
            @csrf
            <input type="hidden" name="terms" value="1">
            @if($referralCode)<input type="hidden" name="referral_code" value="{{ $referralCode }}">@endif
            <label class="block"><span class="marketplace-label">Your name</span>
                <input class="marketplace-input" name="name" value="{{ old('name') }}" required minlength="2" maxlength="255" autocomplete="name" placeholder="e.g. Ada Okafor"></label>
            @error('name')<p class="sk-start-error">{{ $message }}</p>@enderror
            <label class="block"><span class="marketplace-label">Email</span>
                <input class="marketplace-input" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" inputmode="email" placeholder="you@example.com"></label>
            @error('email')<p class="sk-start-error">{{ $message }}</p>@enderror
            <label class="block"><span class="marketplace-label">Password</span>
                <span class="sk-start-password">
                    <input class="marketplace-input" type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="At least 8 characters" id="start-password">
                    <button type="button" class="sk-start-show" aria-controls="start-password" onclick="var i=document.getElementById('start-password');i.type=i.type==='password'?'text':'password';this.textContent=i.type==='password'?'Show':'Hide'">Show</button>
                </span></label>
            @error('password')<p class="sk-start-error">{{ $message }}</p>@enderror
            <button type="submit" class="marketplace-btn marketplace-btn-primary w-full justify-center">Create free account</button>
            <p class="sk-start-small">By creating an account you agree to the <a href="{{ route('legal.terms') }}">Terms</a> and <a href="{{ route('legal.privacy') }}">Privacy Policy</a>.</p>
        </form>
        @if(config('services.google.enabled') && !$inApp)
            <a href="{{ route('auth.google') }}" class="marketplace-btn marketplace-btn-secondary mt-3 w-full justify-center"><i class="fab fa-google" aria-hidden="true"></i> Continue with Google</a>
        @endif
        <p class="sk-start-small mt-3">Already a member? <a href="{{ route('login') }}">Sign in</a></p>
    </section>

    @if($latest->isNotEmpty())
        <section class="sk-start-list" aria-labelledby="latest-title">
            <h2 id="latest-title">Open right now</h2>
            @foreach($latest as $job)
                <a class="marketplace-card sk-start-job" href="{{ route('jobs.show', $job->slug ?: $job->id) }}">
                    <strong>{{ \Illuminate\Support\Str::limit($job->title, 80) }}</strong>
                    <span>{{ $job->is_external ? ($job->external_provider_name ?: $job->source_name ?: 'Employer') : 'SwiftKudi project' }}{{ $job->location ? ' · ' . \Illuminate\Support\Str::limit($job->location, 30) : '' }} · {{ ($job->published_at ?: $job->created_at)->diffForHumans() }}</span>
                </a>
            @endforeach
            <a href="{{ route('opportunities.index') }}" class="sk-start-more">See all open work →</a>
        </section>
    @endif

    <section class="sk-start-how" aria-labelledby="how-title">
        <h2 id="how-title">How it works</h2>
        <ol>
            <li><strong>Sign up free</strong> in under a minute.</li>
            <li><strong>Pick work that fits you</strong>: jobs, gigs, remote or near you.</li>
            <li><strong>Apply or message the employer</strong> directly. Your first application each month is free.</li>
        </ol>
        <a href="#join" class="marketplace-btn marketplace-btn-primary w-full justify-center">Create free account</a>
    </section>
</div>
@endsection
