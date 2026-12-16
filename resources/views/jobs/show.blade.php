@extends('layouts.app')

@php
    $isGig = ($job->source_metadata['opportunity_kind'] ?? 'job') === 'gig';
    $payPeriod = ['hourly'=>' / hour','weekly'=>' / week','monthly'=>' / month','annual'=>' / year','yearly'=>' / year'][$job->source_metadata['salary_period'] ?? ''] ?? '';
    $displayPay = (float)$job->budget_max > 0 ? $job->budget_range . $payPeriod : 'Pay not listed';
    $plainDescription = trim(preg_replace('/\s+/', ' ', $job->publicDescription()) ?? '');
    $requirements = is_array($job->requirements) ? $job->requirements : (is_string($job->requirements) ? (json_decode($job->requirements, true) ?: preg_split('/[\r\n]+/', $job->requirements)) : []);
    $benefits = is_array($job->benefits) ? $job->benefits : (is_string($job->benefits) ? (json_decode($job->benefits, true) ?: preg_split('/[\r\n]+/', $job->benefits)) : []);
    $requirements = $job->publicList($requirements);
    $benefits = $job->publicList($benefits);
    $employmentType = match($job->job_type) {
        'full-time', 'full_time' => 'FULL_TIME',
        'part-time', 'part_time' => 'PART_TIME',
        'internship' => 'INTERN',
        default => 'CONTRACTOR',
    };
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'JobPosting',
        'title' => $job->title,
        'description' => $plainDescription,
        'datePosted' => optional($job->published_at ?: $job->created_at)->toAtomString(),
        'employmentType' => $employmentType,
        'url' => route('jobs.show', $job),
    ];
    // Google's job search needs hiringOrganization, a location (or the remote flag) and validThrough.
    $schema['hiringOrganization'] = ['@type' => 'Organization', 'name' => $job->external_provider_name ?: ($job->is_external ? ($job->source_name ?: 'Employer') : (optional($job->user)->name ?: 'SwiftKudi member'))];
    $schema['identifier'] = ['@type' => 'PropertyValue', 'name' => 'SwiftKudi', 'value' => (string) $job->id];
    $schema['validThrough'] = optional($job->expires_at ?: $job->source_expires_at ?: optional($job->published_at ?: $job->created_at)->copy()->addDays(30))->toAtomString();
    $allowed = array_values(array_filter(array_map('strtoupper', (array) ($job->source_metadata['allowed_countries'] ?? $job->source_metadata['eligible_countries'] ?? []))));
    $countries = $job->country_code ? [strtoupper($job->country_code)] : $allowed;
    if (($job->is_remote ?? false) || in_array($job->delivery_mode, ['remote', 'global'], true)) {
        $schema['jobLocationType'] = 'TELECOMMUTE';
        if ($countries) {
            $schema['applicantLocationRequirements'] = array_map(fn ($c) => ['@type' => 'Country', 'name' => $c], array_slice($countries, 0, 10));
        }
    } elseif ($job->location || $countries) {
        $address = array_filter(['@type' => 'PostalAddress', 'addressLocality' => $job->location ?: $job->city, 'addressCountry' => $countries[0] ?? null]);
        $schema['jobLocation'] = ['@type' => 'Place', 'address' => $address];
    }
    if (!$job->is_external) $schema['directApply'] = true;
    if ((float) $job->budget_max > 0 && ($job->salary_visible ?? true)) {
        $schema['baseSalary'] = [
            '@type' => 'MonetaryAmount',
            'currency' => $job->currency_code ?: ($job->is_external ? 'USD' : 'NGN'),
            'value' => ['@type' => 'QuantitativeValue', 'minValue' => (float) ($job->budget_min ?: $job->budget_max), 'maxValue' => (float) $job->budget_max],
        ];
    }
@endphp

@section('title', $job->title . ($isGig ? ' | Freelance Gig | SwiftKudi' : ' | Job | SwiftKudi'))
@section('meta_description', \Illuminate\Support\Str::limit($plainDescription, 155))
@section('canonical', route('jobs.show', $job))
@section('robots', (($job->source_metadata['no_syndication'] ?? false) || ($job->is_external && \App\Services\ListingContactExtractor::jobsNeedContact() && !app(\App\Services\OpportunityContact::class)->details($job))) ? 'noindex,follow' : ($job->status === 'active' && !$job->is_expired ? 'index,follow' : 'noindex,follow'))
@section('og_title', $job->title . ' | SwiftKudi')
@section('og_description', \Illuminate\Support\Str::limit($plainDescription, 180))

@push('meta')
@unless($job->source_metadata['no_syndication'] ?? false)
<script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) !!}</script>
@endunless
@endpush

@section('content')
<div class="marketplace-page">
    <div class="marketplace-container">
        <nav class="mb-5 flex flex-wrap items-center gap-2 text-sm text-slate-500 dark:text-slate-400" aria-label="Breadcrumb">
            <a href="{{ route('jobs.index') }}" class="hover:text-indigo-600 dark:hover:text-indigo-300">Find Work</a>
            <i class="fas fa-chevron-right text-[9px]"></i>
            @if($job->category)<a href="{{ route('jobs.index', ['category' => $job->category_id]) }}" class="hover:text-indigo-600 dark:hover:text-indigo-300">{{ $job->category->name }}</a><i class="fas fa-chevron-right text-[9px]"></i>@endif
            <span class="truncate">{{ $job->title }}</span>
        </nav>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
            <div class="space-y-6">
                <article class="marketplace-card overflow-hidden">
                    <header class="p-5 sm:p-7">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <div class="flex flex-wrap gap-2 text-xs font-medium text-slate-500 dark:text-slate-400">
                                    @if($job->category)<span>{{ $job->category->name }}</span><span>•</span>@endif
                                    <span>Posted {{ ($job->published_at ?: $job->created_at)->diffForHumans() }}</span>
                                </div>
                                @if(\App\Services\EmployerEarnings::isUrgent($job))<span class="sk-urgent"><i class="fas fa-bolt" aria-hidden="true"></i> Urgent hiring</span>@endif
                                <h1 class="mt-3 text-2xl font-bold leading-tight text-slate-950 dark:text-white sm:text-3xl">{{ $job->title }}</h1>
@include('partials.share-buttons', ['shareTitle' => $job->title])
                                <div class="mt-3 flex flex-wrap gap-x-4 gap-y-2 text-sm text-slate-500 dark:text-slate-400">
                                    @if($job->location)<span><i class="fas fa-location-dot mr-1.5"></i>{{ $job->location }}</span>@endif
                                    <span><i class="far fa-eye mr-1.5"></i>{{ number_format($job->views_count ?? 0) }} views</span>
                                    @unless($job->is_external)<span><i class="far fa-file-lines mr-1.5"></i>{{ number_format($job->applications_count ?? 0) }} proposals</span>@endunless
                                </div>
                            </div>
                            @auth
                                @if(auth()->id() !== $job->user_id)
                                    <form method="POST" action="{{ $isSaved ? route('jobs.unsave', $job) : route('jobs.save', $job) }}">
                                        @csrf @if($isSaved) @method('DELETE') @endif
                                        <button class="grid h-11 w-11 place-items-center rounded-full border border-slate-200 text-slate-500 hover:border-indigo-300 hover:text-indigo-600 dark:border-slate-700 dark:text-slate-300" type="submit" aria-label="{{ $isSaved ? 'Remove saved job' : 'Save job' }}"><i class="{{ $isSaved ? 'fas' : 'far' }} fa-heart"></i></button>
                                    </form>
                                @endif
                            @endauth
                        </div>
                    </header>

                    <div class="grid border-y border-slate-200 dark:border-slate-800 sm:grid-cols-4">
                        @foreach([
                            ['fa-money-bill-wave', $job->is_external ? 'Compensation' : 'Budget', $displayPay],
                            ['fa-signal', 'Experience', $job->level_label],
                            ['fa-clock', 'Work type', $job->type_label],
                            ['fa-user-group', $job->is_external ? 'Location' : 'Openings', $job->is_external ? ($job->location ?: $job->location_label) : max(0, $job->positions_remaining) . ' left'],
                        ] as [$icon,$label,$value])
                            <div class="border-b border-slate-200 p-4 last:border-b-0 dark:border-slate-800 sm:border-b-0 sm:border-r sm:last:border-r-0">
                                <i class="fas {{ $icon }} text-indigo-500"></i>
                                <div class="mt-2 text-xs text-slate-500">{{ $label }}</div>
                                <div class="mt-0.5 text-sm font-semibold text-slate-900 dark:text-white">{{ $value }}</div>
                            </div>
                        @endforeach
                    </div>

                    <div class="space-y-7 p-5 sm:p-7">
                        <section>
                            <h2 class="text-lg font-semibold text-slate-950 dark:text-white">{{ $isGig ? 'About the gig' : 'About the job' }}</h2>
                            @include('partials.promo-description', ['text' => $job->publicDescription(), 'class' => 'mt-3 whitespace-pre-line text-[15px] leading-7 text-slate-600 dark:text-slate-300'])
                            @if($job->is_external && $job->source_name)<p class="mt-4 text-[11px] text-slate-400">Source: {{ $job->source_name }}</p>@endif
                        </section>

                        @if($job->duration)
                            <section><h2 class="text-lg font-semibold text-slate-950 dark:text-white">Expected duration</h2><p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $job->duration }}</p></section>
                        @endif

                        @if(count(array_filter($requirements ?? [])))
                            <section>
                                <h2 class="text-lg font-semibold text-slate-950 dark:text-white">Requirements</h2>
                                <ul class="mt-3 space-y-2 text-sm text-slate-600 dark:text-slate-300">
                                    @foreach(array_filter($requirements) as $item)<li class="flex gap-2"><i class="fas fa-check mt-1 text-indigo-500"></i><span>{{ is_scalar($item) ? $item : json_encode($item) }}</span></li>@endforeach
                                </ul>
                            </section>
                        @endif

                        @if(count(array_filter($benefits ?? [])))
                            <section>
                                <h2 class="text-lg font-semibold text-slate-950 dark:text-white">Additional details</h2>
                                <ul class="mt-3 space-y-2 text-sm text-slate-600 dark:text-slate-300">
                                    @foreach(array_filter($benefits) as $item)<li class="flex gap-2"><i class="fas fa-circle text-[6px] mt-2 text-slate-400"></i><span>{{ is_scalar($item) ? $item : json_encode($item) }}</span></li>@endforeach
                                </ul>
                            </section>
                        @endif
                    </div>
                </article>

                @auth
                    @if(auth()->id() === $job->user_id)
                        <section class="marketplace-card overflow-hidden" id="proposals">
                            <div class="border-b border-slate-200 p-5 dark:border-slate-800 sm:p-6">
                                <h2 class="text-xl font-semibold text-slate-950 dark:text-white">Proposals</h2>
                                <p class="mt-1 text-sm text-slate-500">Review applicants and hire into a protected contract workroom.</p>
                                @include('partials.applicant-unlock')
                            </div>
                            <div class="divide-y divide-slate-200 dark:divide-slate-800">
                                @forelse($job->applications->where('status', '!=', 'withdrawn')->sortBy([fn ($a, $b) => (int) (optional($b->user->pass_expires_at)->isFuture()) <=> (int) (optional($a->user->pass_expires_at)->isFuture()), ['created_at', 'desc']]) as $application)
                                    <div class="p-5 sm:p-6">
                                        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                            <div>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <h3 class="font-semibold text-slate-900 dark:text-white">{{ $application->user->name }} @include('partials.verified-badge', ['user' => $application->user])</h3>
                                                    @if(optional($application->user->pass_expires_at)->isFuture())<span class="marketplace-pill" title="SwiftKudi Pass member">Pass</span>@endif
                                                    <span class="marketplace-pill">{{ $application->status_label }}</span>
                                                </div>
                                                <p class="mt-1 text-sm font-medium text-slate-700 dark:text-slate-200">₦{{ number_format((float) $application->proposal_amount, 2) }} · {{ $application->estimated_duration }}</p>
                                                <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-600 dark:text-slate-300">{{ $application->cover_letter }}</p>
                                                @if($application->user->freelancerProfile?->slug)
                                                    <a class="mt-3 inline-flex text-sm font-semibold text-indigo-600 dark:text-indigo-300" href="{{ route('freelancers.show', $application->user->freelancerProfile->slug) }}">View freelancer profile</a>
                                                @endif
                                                @include('partials.applicant-contact', ['applicant' => $application->user, 'visible' => \App\Services\EmployerEarnings::canSeeApplicant($job, $loop->index)])
                                            </div>
                                            @if(in_array($application->status, ['pending','reviewing','shortlisted'], true) && !$job->is_fully_hired)
                                                <div class="flex shrink-0 flex-wrap gap-2">
                                                    @php $hireFee = \App\Services\PlatformFeePayments::only() ? \App\Services\PlatformFeeCheckout::hireFee((float) ($application->proposal_amount ?: $job->budget_max ?: $job->budget_min ?: 0)) : 0; @endphp<form method="POST" action="{{ route('jobs.hire', $application) }}" @if($hireFee) onsubmit="return confirm('Hire {{ e(addslashes($application->user->name ?? 'this applicant')) }}? You pay SwiftKudi a ₦{{ number_format($hireFee) }} hiring fee now, then pay the freelancer directly as you agree.')" @endif>@csrf<button class="marketplace-btn marketplace-btn-primary" type="submit">{{ $hireFee ? 'Hire · ₦' . number_format($hireFee) . ' fee' : 'Hire' }}</button></form>
                                                    <form method="POST" action="{{ route('jobs.reject', $application) }}">@csrf<button class="marketplace-btn marketplace-btn-secondary" type="submit">Decline</button></form>
                                                </div>
                                            @elseif($application->status === 'hired')
                                                <span class="marketplace-pill">Contract created</span>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <div class="p-8 text-center text-sm text-slate-500">No proposals yet.</div>
                                @endforelse
                            </div>
                        </section>
                    @endif
                @endauth

            </div>

            <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
                <div id="take-action" class="marketplace-card p-5 sm:p-6 scroll-mt-24">
                    @if($job->is_external && !$contacts && ($isGig || \App\Services\ListingContactExtractor::jobsNeedContact()))
                        <h2 class="marketplace-section-title">No direct contact for this listing</h2><p class="sf-contact-note">We only show partner listings where you can reach the poster directly. Browse current opportunities you can respond to on SwiftKudi.</p><a class="sf-button mt-4" href="{{ route('opportunities.index') }}">See current opportunities</a>
                    @elseif(!$isEligible && auth()->id() !== $job->user_id)
                        <h2 class="marketplace-section-title">Eligibility is not confirmed</h2><p class="sf-contact-note">This listing is outside the current country, freshness or eligibility rules. It is not recommended for you. Confirm your country to find current matches; no connection fee should be paid for this unconfirmed match.</p><a class="sf-button mt-4" href="{{ route('gigs.index') }}">Find eligible gigs</a>
                    @elseif($job->is_external && $contacts)
                        <h2 class="marketplace-section-title">Contact the project owner</h2><p class="sf-contact-note">Use the business contact supplied with this listing. You control the message; SwiftKudi does not send it automatically.</p>
                        @if(auth()->check() && !app(\App\Services\SwiftKudiPass::class)->mayReach(auth()->user(), 'job', $job->id))
                            @include('partials.pass-unlock', ['action' => 'apply', 'verb' => 'Contact this employer'])
                        @else
                        <a class="sf-button mt-4" href="{{ route('personal.contact',['job',$job->id]) }}">{{ auth()->check()?'Prepare a personal introduction →':'Sign in to contact' }}</a>
                            @include('partials.pass-free-hint', ['action' => 'apply', 'noun' => 'application'])
                        @endif
                    @elseif($job->is_external)
                        {{-- No published contact: the original listing is free to open for signed-in members. --}}
                        <h2 class="text-lg font-semibold text-slate-950 dark:text-white">Apply on the original site</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-500">This employer takes applications on the website where the job was posted. It's free: {{ auth()->check() ? 'open it and follow their steps.' : 'create a free account or sign in to open it.' }}</p>
                        <a href="{{ route('opportunities.go', ['job', $job->id]) }}" @auth target="_blank" rel="noopener nofollow" @endauth class="marketplace-btn marketplace-btn-primary mt-4 w-full justify-center">{{ auth()->check() ? 'Open the original listing' : 'Sign in to apply' }}</a>
                        <p class="sf-contact-note">Never pay anyone to apply.</p>
                    @else
                    @auth
                        @if(auth()->id() === $job->user_id)
                            <a href="{{ route('jobs.edit', $job) }}" class="marketplace-btn marketplace-btn-primary w-full justify-center">Edit job</a>
                            @if($job->status === 'active')<form class="mt-2" method="POST" action="{{ route('jobs.close', $job) }}">@csrf<button class="marketplace-btn marketplace-btn-secondary w-full justify-center" type="submit">Close job</button></form>@endif
                            @include('partials.boost-offer', ['type' => 'job', 'id' => $job->id])
                            @include('partials.urgent-offer')
                        @elseif($hasApplied)
                            <div class="rounded-xl bg-indigo-50 p-4 text-sm text-indigo-800 dark:bg-indigo-500/10 dark:text-indigo-200"><i class="fas fa-check-circle mr-1"></i> You already submitted a proposal for this job.</div>
                            <a href="{{ route('jobs.applications') }}" class="marketplace-btn marketplace-btn-secondary mt-3 w-full justify-center">View my proposals</a>
                        @elseif($job->is_fully_hired || $job->is_expired || $job->status !== 'active')
                            <div class="rounded-xl bg-slate-100 p-4 text-sm text-slate-600 dark:bg-slate-800 dark:text-slate-300">This job is no longer accepting proposals.</div>
                        @elseif(!app(\App\Services\SwiftKudiPass::class)->allows(auth()->user(), 'apply'))
                            <h2 class="text-lg font-semibold text-slate-950 dark:text-white">Apply to this {{ $isGig ? 'gig' : 'job' }}</h2>
                            @include('partials.pass-unlock', ['action' => 'apply', 'verb' => 'Apply to this ' . ($isGig ? 'gig' : 'job')])
                        @else
                            <h2 class="text-lg font-semibold text-slate-950 dark:text-white">Make your introduction.</h2><p class="sf-contact-note">Your account and linked professional profile accompany your proposal, and the employer can see your email and phone to contact you. Add your approach, price and timing; review before sending.</p>
                            <form action="{{ route('jobs.apply', $job) }}" method="POST" class="mt-4 space-y-4" data-quick-proposal>
                                @csrf
                                <div class="sq-proposal-tools">@if(auth()->user()->freelancerProfile?->bio)<button type="button" class="sf-text-link" data-use-profile>Use my profile intro</button><template data-profile-intro>{{ auth()->user()->freelancerProfile->bio }}</template>@endif @if($proposalTemplate)<button type="button" class="sf-text-link" data-use-saved-note>Use my saved starting note</button><template data-saved-note>{{ $proposalTemplate->intro }}</template>@endif</div>
                                <div><label class="marketplace-label" for="proposal_amount">Your price (₦)</label><input id="proposal_amount" class="marketplace-input" type="number" name="proposal_amount" min="0" step="100" value="{{ old('proposal_amount') }}" required></div>
                                <div><label class="marketplace-label" for="estimated_duration">Estimated duration</label><input id="estimated_duration" class="marketplace-input" type="text" name="estimated_duration" maxlength="100" value="{{ old('estimated_duration') }}" placeholder="e.g. 2 weeks" required></div>
                                <div><label class="marketplace-label" for="cover_letter">Your short introduction</label><textarea id="cover_letter" class="marketplace-input min-h-[150px]" name="cover_letter" required minlength="10" maxlength="5000" placeholder="How would you approach this project? Add one relevant example.">{{ old('cover_letter') }}</textarea></div>
                                <label class="sq-save-note"><input type="checkbox" name="save_template" value="1"> Remember this note as an editable starting point for future proposals</label>
                                <div class="sq-proposal-review" data-proposal-review hidden><strong>Ready to send?</strong><dl></dl><p data-note-review></p><small>Check the scope and amount. Sending this proposal does not fund a contract.</small></div>
                                <div class="sq-proposal-actions"><button type="button" class="marketplace-btn-secondary" data-proposal-edit hidden>Edit</button><button class="marketplace-btn marketplace-btn-primary w-full justify-center" type="submit" data-proposal-send>Submit proposal</button></div>
                                @include('partials.pass-free-hint', ['action' => 'apply', 'noun' => 'application'])
                            </form>
                            @if($proposalTemplate)<form method="POST" action="{{ route('matching.forget-application') }}">@csrf @method('DELETE')<button class="sf-text-link" style="font-size:11px;margin-top:12px">Forget my saved starting note</button></form>@endif
                        @endif
                    @else
                        <h2 class="text-lg font-semibold text-slate-950 dark:text-white">Interested in this {{ $isGig ? 'gig' : 'job' }}?</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-500">Create a free account to apply, save it, and get alerts for similar work. It takes under a minute.</p>
                        <a href="{{ \App\Support\SignupIntent::url('register') }}" class="marketplace-btn marketplace-btn-primary mt-4 w-full justify-center">Create a free account to apply</a>
                        <a href="{{ \App\Support\SignupIntent::url('login') }}" class="mt-3 block text-center text-sm font-medium text-indigo-500 hover:text-indigo-400">I already have an account</a>
                    @endauth
                    @endif
                </div>

                <div class="marketplace-card p-5 sm:p-6">
                    @if($job->is_external)
                        <h2 class="font-semibold text-slate-950 dark:text-white">Opportunity provider</h2>
                        <div class="mt-4 flex items-center gap-3"><div class="grid h-11 w-11 place-items-center rounded-full bg-indigo-500/15 font-bold text-indigo-200">{{ strtoupper(substr($job->provider_display_name ?: 'E', 0, 1)) }}</div><div><div class="font-medium text-slate-900 dark:text-white">{{ $job->provider_display_name ?: 'External provider' }}</div></div></div>
                        <p class="mt-4 text-sm leading-6 text-slate-500">Verify the employer and application terms before sharing personal information.</p>
                    @else
                        <h2 class="font-semibold text-slate-950 dark:text-white">About the client</h2>
                        <div class="mt-4 flex items-center gap-3"><div class="grid h-11 w-11 place-items-center rounded-full bg-indigo-100 font-bold text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-200">{{ strtoupper(substr($job->user->name, 0, 1)) }}</div><div><div class="font-medium text-slate-900 dark:text-white">{{ $job->user->name }} @include('partials.employer-badge', ['user' => $job->user])</div><div class="text-xs text-slate-500">Member since {{ $job->user->created_at->format('M Y') }}</div></div></div>
                        <dl class="mt-5 grid grid-cols-2 gap-3 text-sm"><div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-900"><dt class="text-xs text-slate-500">Jobs posted</dt><dd class="mt-1 font-semibold text-slate-900 dark:text-white">{{ $clientJobsPosted }}</dd></div><div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-900"><dt class="text-xs text-slate-500">Hires</dt><dd class="mt-1 font-semibold text-slate-900 dark:text-white">{{ $clientHires }}</dd></div></dl>
                        @if($job->user->freelancerProfile?->slug)<a href="{{ route('freelancers.show', $job->user->freelancerProfile->slug) }}" class="marketplace-btn marketplace-btn-secondary mt-4 w-full justify-center">View public profile</a>@endif
                    @endif
                </div>

                <div class="marketplace-card p-5 sm:p-6">
                    <h2 class="font-semibold text-slate-950 dark:text-white">{{ $isGig ? 'Gig details' : 'Job details' }}</h2>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Budget</dt><dd class="text-right font-medium text-slate-900 dark:text-white">{{ $displayPay }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Experience</dt><dd class="text-right font-medium text-slate-900 dark:text-white">{{ $job->level_label }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Expires</dt><dd class="text-right font-medium text-slate-900 dark:text-white">{{ $job->expires_at ? $job->expires_at->format('M j, Y') : 'Not specified' }}</dd></div>
                    </dl>
                </div>
            </aside>
        </div>

        <div class="mt-8">
        @if($relatedJobs->isNotEmpty())
            <section>
                <h2 class="mb-3 text-lg font-semibold text-slate-950 dark:text-white">Similar jobs</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach($relatedJobs as $relatedJob)
                        <a href="{{ route('jobs.show', $relatedJob) }}" class="marketplace-card marketplace-card-hover p-4">
                            <div class="font-semibold text-slate-900 dark:text-white">{{ $relatedJob->title }}</div>
                            <div class="mt-2 text-sm text-slate-500">{{ (float) $relatedJob->budget_max > 0 ? $relatedJob->budget_range : 'Pay not listed' }} · {{ $relatedJob->level_label }}</div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')<script src="{{ asset('js/quick-workflows.js') }}?v={{ filemtime(public_path('js/quick-workflows.js')) }}" defer></script>@endpush
