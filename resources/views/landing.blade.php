@extends('layouts.app')
@section('title', 'SwiftKudi – Jobs, gigs and funding in Nigeria you can apply to directly')
@section('meta_description', 'Find jobs and gigs in Nigeria with a real employer contact, hire trusted artisans and professionals, and apply for open grants and fellowships. Free to join.')
@section('canonical', route('home'))
@push('styles')
<link rel="stylesheet" href="{{ asset('css/home.css') }}?v={{ @filemtime(public_path('css/home.css')) }}">
@endpush
@php
    $contact = app(\App\Services\OpportunityContact::class);
    $icons = ['email' => ['fas fa-envelope', 'Email'], 'whatsapp' => ['fab fa-whatsapp', 'WhatsApp'], 'phone' => ['fas fa-phone', 'Phone']];
    $types = config('funding.types');
    // Show a job a reader in Nigeria can take: one in Nigeria or remote, else the newest.
    $lead = $jobs->first(fn ($job) => \Illuminate\Support\Str::contains(\Illuminate\Support\Str::lower((string) $job->location_label), ['nigeria', 'remote', 'lagos', 'abuja'])) ?: $jobs->first();
    $leadWays = $lead ? array_keys($contact->details($lead)) : [];
@endphp
@section('content')
<div class="skn">
    {{-- Hero: the promise, a search, and a real listing shown as the product. --}}
    <section class="skn-hero">
        <div class="marketplace-container skn-hero-grid">
            <div class="skn-hero-copy">
                <p class="skn-pill"><i class="fas fa-shield-halved" aria-hidden="true"></i> Nigeria · Real employer contacts</p>
                <h1>Find work you can apply to <span>directly</span>.</h1>
                <p class="skn-lead">Jobs, gigs and funding in Nigeria. Many come with the employer's own email, WhatsApp or phone; the rest link to the original listing. No fees to apply.</p>
                <form method="GET" action="{{ route('opportunities.index') }}" class="skn-search" role="search">
                    <i class="fas fa-search" aria-hidden="true"></i>
                    <input id="skn-q" type="search" name="q" maxlength="120" placeholder="Try “driver Lagos” or “remote writer”" aria-label="Search jobs and gigs">
                    <button type="submit">Search</button>
                </form>
                <div class="skn-cta">
                    <a href="{{ auth()->check() ? route('jobs.index') : route('register') }}" class="skn-btn skn-btn-primary"><i class="fas {{ auth()->check() ? 'fa-briefcase' : 'fa-user-plus' }}" aria-hidden="true"></i> {{ auth()->check() ? 'Browse jobs' : 'Create free account' }}</a>
                    <a href="{{ route('professionals.index') }}" class="skn-btn skn-btn-dark"><i class="fas fa-user-check" aria-hidden="true"></i> Hire someone</a>
                </div>
                <p class="skn-sub">Looking for money to grow? <a href="{{ route('funding.index') }}">See {{ number_format($counts['funding']) }} open grants and fellowships</a></p>
            </div>

            <div class="skn-hero-side" aria-hidden="{{ $lead ? 'false' : 'true' }}">
                @if($lead)
                    <a class="skn-demo" href="{{ route('jobs.show', $lead) }}" aria-label="Latest job: {{ $lead->title }}">
                        <span class="skn-demo-eyebrow">Latest job</span>
                        <strong class="skn-demo-title">{{ \Illuminate\Support\Str::limit($lead->title, 52) }}</strong>
                        <span class="skn-demo-org">{{ $lead->provider_display_name ?: 'Employer' }} · {{ $lead->location_label }}</span>
                        <span class="skn-demo-box">
                            <span class="skn-demo-row skn-demo-head"><span>How to reach the employer</span><em>Direct</em></span>
                            @foreach($leadWays as $way)
                                <span class="skn-demo-row"><span><i class="{{ $icons[$way][0] }}" aria-hidden="true"></i> {{ $icons[$way][1] }}</span><i class="fas fa-circle-check" aria-hidden="true"></i></span>
                            @endforeach
                            @if(!$lead->is_external)
                                <span class="skn-demo-row"><span><i class="fas fa-comments" aria-hidden="true"></i> Apply on SwiftKudi</span><i class="fas fa-circle-check" aria-hidden="true"></i></span>
                            @endif
                        </span>
                        <span class="skn-demo-go">View this job <i class="fas fa-arrow-right" aria-hidden="true"></i></span>
                    </a>
                    @if($lead->source_checked_at)
                        <span class="skn-float skn-float-a"><i class="fas fa-check" aria-hidden="true"></i><span><strong>Contact checked</strong><small>{{ $lead->source_checked_at->diffForHumans() }}</small></span></span>
                    @endif
                    <span class="skn-float skn-float-b"><i class="fas fa-hand" aria-hidden="true"></i><span><strong>Never pay to apply</strong><small>Report anyone who asks</small></span></span>
                @else
                    <div class="skn-phones skn-phones-one"><img src="{{ asset('images/app/app-work.png') }}?v=48" alt="SwiftKudi app: the Find work screen" width="480" height="1044"></div>
                @endif
            </div>
        </div>
    </section>

    {{-- Live numbers. --}}
    <section class="skn-stats" aria-label="SwiftKudi today">
        <div class="marketplace-container">
            <div><strong>{{ number_format($counts['jobs']) }}</strong><span>Jobs with a direct contact</span></div>
            <div><strong>{{ number_format($counts['people']) }}</strong><span>Artisans and professionals</span></div>
            <div><strong>{{ number_format($counts['funding']) }}</strong><span>Grants and fellowships open</span></div>
            <div><strong>₦0</strong><span>To join and browse</span></div>
        </div>
    </section>

    {{-- The product itself: real screens from the website and the app. --}}
    <section class="skn-section skn-show">
        <div class="marketplace-container">
            <header class="skn-head">
                <p class="skn-eyebrow">See it in action</p>
                <h2>Real listings, right on your phone</h2>
                <p>These are live screens from the SwiftKudi app, not mock-ups.</p>
            </header>
            <ul class="skn-screens">
                <li><a href="{{ route('jobs.index') }}"><img src="{{ asset('images/app/app-work.png') }}?v=48" alt="SwiftKudi app: the Find work screen with jobs in Nigeria" width="480" height="1044" loading="lazy"><strong>Find work</strong><span>Jobs and gigs, checked for where you live.</span></a></li>
                <li><a href="{{ route('jobs.index') }}"><img src="{{ asset('images/app/app-job.png') }}?v=48" alt="SwiftKudi app: a job with the Get employer contact button" width="480" height="1044" loading="lazy"><strong>Reach the employer</strong><span>Get their contact in one tap.</span></a></li>
                <li><a href="{{ route('funding.index') }}"><img src="{{ asset('images/app/app-funding.png') }}?v=48" alt="SwiftKudi app: the Funding screen with open grants and fellowships" width="480" height="1044" loading="lazy"><strong>Funding</strong><span>Open grants and fellowships, with deadlines.</span></a></li>
                <li><a href="{{ route('professionals.index') }}"><img src="{{ asset('images/app/app-hire.png') }}?v=48" alt="SwiftKudi app: the Hire screen with artisans and professionals" width="480" height="1044" loading="lazy"><strong>Hire people</strong><span>Artisans and professionals near you.</span></a></li>
            </ul>
        </div>
    </section>

    <div class="marketplace-container">@include('partials.promo-banner', ['promoIndex' => 0])</div>
    <section class="skn-section skn-tint" id="how-it-works">
        <div class="marketplace-container">
            <header class="skn-head">
                <p class="skn-eyebrow">How it works</p>
                <h2>Get hired in 3 steps</h2>
                <p>No agents in the middle. You talk to the person who is hiring.</p>
            </header>
            <ol class="skn-steps">
                <li><em>01</em><strong>Find</strong><span>Search jobs, gigs and funding. Each listing shows how to apply: a direct contact or the original listing.</span></li>
                <li><em>02</em><strong>Reach out</strong><span>Send your message by email or WhatsApp. SwiftKudi writes a short introduction for you.</span></li>
                <li><em>03</em><strong>Get hired</strong><span>Agree the details directly. SwiftKudi never holds your money.</span></li>
            </ol>
        </div>
    </section>

    @if($jobs->isNotEmpty())
    <section class="skn-section" id="opportunities">
        <div class="marketplace-container">
            <header class="skn-head">
                <p class="skn-eyebrow">Latest jobs</p>
                <h2>New jobs you can reach directly</h2>
                <p>Fresh this week, newest first.</p>
            </header>
            <ul class="skn-grid">
                @foreach($jobs as $job)
                    @php $ways = array_keys($contact->details($job)); $org = $job->provider_display_name ?: 'Employer'; @endphp
                    <li>
                        <a href="{{ route('jobs.show', $job) }}" class="skn-card">
                            <span class="skn-card-top">
                                <span class="skn-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($org, 0, 1)) }}</span>
                                <span><strong>{{ \Illuminate\Support\Str::limit($org, 34) }}</strong><small><i class="fas fa-location-dot" aria-hidden="true"></i> {{ $job->location_label }}</small></span>
                            </span>
                            <h3>{{ \Illuminate\Support\Str::limit($job->title, 70) }}</h3>
                            <span class="skn-tags">
                                @foreach($ways as $way)<span><i class="{{ $icons[$way][0] }}" aria-hidden="true"></i> {{ $icons[$way][1] }}</span>@endforeach
                                @if(!$job->is_external)<span><i class="fas fa-comments" aria-hidden="true"></i> Apply on SwiftKudi</span>@endif
                            </span>
                            @if($job->source_checked_at)<span class="skn-meta">Contact checked {{ $job->source_checked_at->diffForHumans() }}</span>@endif
                        </a>
                    </li>
                @endforeach
            </ul>
            <p class="skn-center"><a href="{{ route('jobs.index') }}" class="skn-btn skn-btn-primary">Browse all jobs <i class="fas fa-arrow-right" aria-hidden="true"></i></a></p>
        </div>
    </section>
    @endif

    <section class="skn-section skn-tint">
        <div class="marketplace-container">
            <header class="skn-head">
                <p class="skn-eyebrow">Why SwiftKudi</p>
                <h2>Not just another job board</h2>
                <p>Built so you reach a real person, and nobody takes your money on the way.</p>
            </header>
            <ul class="skn-why">
                <li><i class="fas fa-address-card" aria-hidden="true"></i><strong>Real contacts first</strong><span>When an employer publishes an email or phone, you reach them directly.</span></li>
                <li><i class="fas fa-clock-rotate-left" aria-hidden="true"></i><strong>Checked recently</strong><span>Each job shows when it was last checked.</span></li>
                <li><i class="fas fa-hand" aria-hidden="true"></i><strong>Never pay to apply</strong><span>Real employers don't charge you. Report anyone who does.</span></li>
                <li><i class="fas fa-user-plus" aria-hidden="true"></i><strong>Free to join</strong><span>Your first application each month is free.</span></li>
            </ul>
        </div>
    </section>

    <section class="skn-section">
        <div class="marketplace-container">
            <header class="skn-head">
                <p class="skn-eyebrow">Money for you</p>
                <h2>Scholarships, investors and VC firms</h2>
                <p>Go straight to the list you need.</p>
            </header>
            <ul class="skn-grid">
                <li><a href="{{ route('scholarships.index') }}" class="skn-card"><span class="skn-badge">Students</span><h3>Scholarships</h3><span class="skn-meta">Open deadlines, plus the big yearly programmes</span></a></li>
                <li><a href="{{ route('investors.index') }}" class="skn-card"><span class="skn-badge">Founders</span><h3>Investors</h3><span class="skn-meta">Accelerators, incubators and development banks</span></a></li>
                <li><a href="{{ route('vc-firms.index') }}" class="skn-card"><span class="skn-badge">Founders</span><h3>VC firms</h3><span class="skn-meta">Venture capital, African firms first</span></a></li>
            </ul>
        </div>
    </section>

    @if($funding->isNotEmpty())
    <section class="skn-section">
        <div class="marketplace-container">
            <header class="skn-head">
                <p class="skn-eyebrow">Funding</p>
                <h2>Funding closing soon</h2>
                <p>Grants, fellowships, scholarships and competitions, with how to apply and get picked.</p>
            </header>
            <ul class="skn-grid skn-grid-4">
                @foreach($funding as $item)
                    <li>
                        <a href="{{ route('funding.show', [$item['id'], $item['slug']]) }}" class="skn-card">
                            <span class="skn-badge">{{ $types[$item['type']]['label'] }}</span>
                            <h3>{{ \Illuminate\Support\Str::limit($item['title'], 80) }}</h3>
                            <span class="skn-meta"><i class="far fa-clock" aria-hidden="true"></i> Deadline {{ \Illuminate\Support\Carbon::parse($item['deadline'])->format('j M Y') }}</span>
                            @if($item['amount'])<span class="skn-meta skn-amount">{{ $item['amount'] }}</span>@endif
                        </a>
                    </li>
                @endforeach
            </ul>
            <p class="skn-chips">
                <a href="{{ route('funding.index', ['for' => 'startup']) }}">For startups</a>
                <a href="{{ route('funding.index', ['for' => 'ngo']) }}">For NGOs</a>
                <a href="{{ route('funding.index', ['for' => 'individual']) }}">For students & individuals</a>
                <a href="{{ route('funding.index') }}" class="skn-chip-on">All funding <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
            </p>
        </div>
    </section>
    @endif

    <section class="skn-section skn-tint">
        <div class="marketplace-container skn-split">
            <div>
                <p class="skn-eyebrow">Hire</p>
                <h2>Need help with a job?</h2>
                <p class="skn-lead">Find artisans and professionals near you and contact them directly, or post what you need and let them reach you.</p>
                <ol class="skn-mini">
                    <li><em>1</em><span><strong>Search</strong> by skill and location.</span></li>
                    <li><em>2</em><span><strong>Contact</strong> the person directly.</span></li>
                    <li><em>3</em><span><strong>Agree</strong> the price and details between you.</span></li>
                </ol>
                <div class="skn-cta">
                    <a href="{{ route('artisans.index') }}" class="skn-btn skn-btn-primary">Find artisans</a>
                    <a href="{{ route('gigs.create') }}" class="skn-btn skn-btn-dark">Post a job</a>
                </div>
            </div>
            @if($people->isNotEmpty())
                <ul class="skn-people">
                    @foreach($people as $service)
                        @php $who = $service->provider_display_name ?: 'Provider'; @endphp
                        <li><a href="{{ route('professional-services.show', $service) }}">
                            <span class="skn-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($who, 0, 1)) }}</span>
                            <span><strong>{{ \Illuminate\Support\Str::limit($service->title, 60) }}</strong><small>{{ $who }} · {{ $service->location_label }}</small></span>
                            <i class="fas fa-chevron-right" aria-hidden="true"></i>
                        </a></li>
                    @endforeach
                </ul>
            @else
                <div class="skn-phones skn-phones-one"><img src="{{ asset('images/app/app-hire.png') }}?v=48" alt="SwiftKudi app: the Hire screen" width="480" height="1044" loading="lazy"></div>
            @endif
        </div>
    </section>

    @if($gigs->isNotEmpty())
    <section class="skn-section">
        <div class="marketplace-container">
            <header class="skn-head">
                <p class="skn-eyebrow">Freelance</p>
                <h2>Freelance gigs</h2>
                <p>Short projects you can pitch for.</p>
            </header>
            <ul class="skn-grid">
                @foreach($gigs as $gig)
                    @php $org = $gig->provider_display_name ?: 'Client'; @endphp
                    <li><a href="{{ route('jobs.show', $gig) }}" class="skn-card">
                        <span class="skn-card-top">
                            <span class="skn-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($org, 0, 1)) }}</span>
                            <span><strong>{{ \Illuminate\Support\Str::limit($org, 34) }}</strong><small><i class="fas fa-location-dot" aria-hidden="true"></i> {{ $gig->location_label }}</small></span>
                        </span>
                        <h3>{{ \Illuminate\Support\Str::limit($gig->title, 70) }}</h3>
                    </a></li>
                @endforeach
            </ul>
            <p class="skn-center"><a href="{{ route('gigs.index') }}" class="skn-btn skn-btn-dark">All gigs <i class="fas fa-arrow-right" aria-hidden="true"></i></a></p>
        </div>
    </section>
    @endif

    <section class="skn-section {{ $gigs->isNotEmpty() ? 'skn-tint' : '' }}" id="reviews">
        <div class="marketplace-container">
            <header class="skn-head">
                <p class="skn-eyebrow">Reviews</p>
                <h2>What members say</h2>
                @if($reviews['count'])
                    <p class="skr-inline">@include('reviews.stars', ['rating' => $reviews['average']]) <strong>{{ number_format($reviews['average'], 1) }}</strong> from {{ $reviews['count'] }} {{ \Illuminate\Support\Str::plural('review', $reviews['count']) }} by signed-in members</p>
                @else
                    <p>Reviews come only from signed-in members and are checked before they appear.</p>
                @endif
            </header>
            @if($reviews['count'])
                <div class="skr-grid">
                    @foreach($reviews['latest'] as $review)
                        @include('reviews.card')
                    @endforeach
                </div>
                <p class="skn-center"><a href="{{ route('reviews.index') }}" class="skn-btn skn-btn-dark">All reviews <i class="fas fa-arrow-right" aria-hidden="true"></i></a></p>
            @else
                <div class="skn-review-empty">
                    <div>
                        <h3>Used SwiftKudi? Tell others how it went.</h3>
                        <p>Your honest review helps people decide. It takes a minute.</p>
                    </div>
                    <a href="{{ route('reviews.create') }}" class="skn-btn skn-btn-primary">Write a review</a>
                </div>
            @endif
        </div>
    </section>

    <div class="marketplace-container">@include('partials.promo-banner', ['promoIndex' => 1])</div>
    <section class="skn-section {{ $gigs->isNotEmpty() ? '' : 'skn-tint' }}" id="faq">
        <div class="marketplace-container skn-narrow">
            <header class="skn-head">
                <p class="skn-eyebrow">FAQ</p>
                <h2>Frequently asked questions</h2>
            </header>
            <div class="skn-faq">
                <details><summary>Is SwiftKudi free?</summary><p>Joining and browsing are free, and your first application each month is free.</p></details>
                <details><summary>How do I apply for a job?</summary><p>If the job has a direct contact, tap Get employer contact and SwiftKudi writes a short introduction you can send. Otherwise, sign in and open the original listing to apply there, free.</p></details>
                <details><summary>Does SwiftKudi handle my pay?</summary><p>No. You agree the details with the employer directly. SwiftKudi never holds your money.</p></details>
                <details><summary>How do I stay safe?</summary><p>Never pay to apply. Real employers don't charge you, so report anyone who asks for money. <a href="{{ route('guides.show', 'avoid-job-scams-in-nigeria') }}">How to spot job scams</a> · <a href="{{ route('trust.safety') }}">Safety</a></p></details>
                <details><summary>What funding can I find?</summary><p>Open grants, fellowships, scholarships, competitions and accelerators for startups, NGOs and individuals, each with its deadline and how to apply. <a href="{{ route('funding.index') }}">See all funding</a></p></details>
            </div>
            <p class="skn-center skn-small"><a href="{{ route('guides.index') }}">Read the guides</a></p>
        </div>
    </section>

    {{-- The app, shown with real screens from it. --}}
    @if(config('services.play_store_url'))
    <div class="marketplace-container">@include('partials.promo-banner', ['promoIndex' => 2])</div>
    <section class="skn-section skn-app" id="get-the-app">
        <div class="marketplace-container skn-split">
            <div>
                <p class="skn-eyebrow">Get the app</p>
                <h2>SwiftKudi in your pocket</h2>
                <p class="skn-lead">Find jobs and gigs, see open funding, hire trusted artisans and professionals, and chat, all from your phone. Free to download.</p>
                <ul class="skn-ticks">
                    <li><i class="fas fa-circle-check" aria-hidden="true"></i> Search jobs and gigs near you</li>
                    <li><i class="fas fa-circle-check" aria-hidden="true"></i> Get the employer's contact in one tap</li>
                    <li><i class="fas fa-circle-check" aria-hidden="true"></i> See open grants and fellowships</li>
                    <li><i class="fas fa-circle-check" aria-hidden="true"></i> Message artisans and professionals</li>
                </ul>
                <div class="skn-stores">
                    <a href="{{ config('services.play_store_url') }}" target="_blank" rel="noopener" aria-label="Get SwiftKudi on Google Play" class="skn-store"><svg width="26" height="28" viewBox="0 0 26 28" aria-hidden="true"><path d="M1.2.6 14.4 14 1.2 27.4c-.4-.3-.7-.8-.7-1.5V2.1c0-.7.3-1.2.7-1.5Z" fill="#00d7fe"/><path d="m18.8 9.6-4.4 4.4L1.2.6c.3-.2.8-.3 1.3 0l16.3 9Z" fill="#00f076"/><path d="M18.8 18.4 2.5 27.4c-.5.3-1 .2-1.3 0L14.4 14l4.4 4.4Z" fill="#ff3a44"/><path d="m24.3 12.4-5.5-2.8-4.4 4.4 4.4 4.4 5.5-2.9c1.2-.7 1.2-2.4 0-3.1Z" fill="#ffd400"/></svg><span><small>Get it on</small><strong>Google Play</strong></span></a>
                    <span class="skn-store skn-store-soon" aria-label="iPhone app coming soon"><i class="fab fa-apple" aria-hidden="true"></i><span><small>Coming soon to the</small><strong>App Store</strong></span></span>
                </div>
            </div>
            <div class="skn-phones">
                <img src="{{ asset('images/app/app-work.png') }}?v=48" alt="SwiftKudi app: the Find work screen with jobs in Nigeria" width="480" height="1044" loading="lazy">
                <img src="{{ asset('images/app/app-funding.png') }}?v=48" alt="SwiftKudi app: the Funding screen with open grants and fellowships" width="480" height="1044" loading="lazy">
                <img src="{{ asset('images/app/app-job.png') }}?v=48" alt="SwiftKudi app: a job with the Get employer contact button" width="480" height="1044" loading="lazy">
            </div>
        </div>
    </section>
    @endif

    <section class="skn-final">
        <div class="marketplace-container">
            <h2>Ready to find your next job?</h2>
            <p>Create your account in a minute. Your first application each month is free.</p>
            <div class="skn-cta">
                <a class="skn-btn skn-btn-primary" href="{{ route('register') }}">Create free account</a>
                <a class="skn-btn skn-btn-ghost" href="{{ route('jobs.index') }}">Browse jobs</a>
            </div>
        </div>
    </section>
</div>
@endsection
