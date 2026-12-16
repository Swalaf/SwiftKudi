@extends('layouts.app')

@section('title', $profile->user->name . ' - ' . ($profile->professional_title ?: 'Professional') . ' | SwiftKudi')

@if(!$profile->isPublic())
@section('robots', 'noindex,nofollow')
@endif

@section('content')
@php
    $person = $profile->user;
    $first = \Illuminate\Support\Str::before($person->name, ' ');
    $isOwner = auth()->check() && auth()->id() === $profile->user_id;
    $skills = collect($profile->skills ?? [])->filter()->values();
    $languages = collect($profile->languages ?? [])->filter()->values();
    $experience = collect($profile->work_experience ?? [])->filter()->values();
    $education = collect($profile->education ?? [])->filter()->values();
    $links = collect($profile->portfolio_links ?? [])->filter(fn ($l) => is_string($l) && preg_match('~^https?://~i', $l))->values();
    $rate = $profile->rateLabel();
    $chips = array_filter([
        $profile->place() ? ['fa-location-dot', $profile->place()] : null,
        $profile->works_remotely ? ['fa-globe', 'Works remotely'] : null,
        $profile->experience_level ? ['fa-signal', \App\Models\ServiceProviderProfile::LEVELS[$profile->experience_level] ?? null] : null,
        $profile->years_experience ? ['fa-briefcase', \App\Models\ServiceProviderProfile::YEARS[$profile->years_experience] ?? null] : null,
        ['fa-' . ($profile->provider_kind === 'artisan' ? 'screwdriver-wrench' : 'user-tie'), $profile->provider_kind === 'artisan' ? 'Artisan' : 'Professional'],
    ]);
    $missing = $isOwner ? array_keys(array_filter([
        'a photo' => !$person->photoUrl(), 'a short bio' => !$profile->bio, 'your skills' => $skills->isEmpty(),
        'your location' => !$profile->place(), 'a starting rate' => !$rate,
    ])) : [];
    $whatsapp = auth()->check() && !$isOwner ? $profile->whatsappUrl("Hi {$first}, I found your profile on SwiftKudi.") : null;
@endphp
<div class="sk-profile py-6 sm:py-8">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <nav class="mb-5 flex items-center gap-2 text-sm" aria-label="Breadcrumb">
            <a href="{{ route($profile->provider_kind === 'artisan' ? 'artisans.index' : 'professionals.index') }}" class="text-gray-500 dark:text-gray-400 hover:text-indigo-500">{{ $profile->provider_kind === 'artisan' ? 'Artisans' : 'Professionals' }}</a>
            <i class="fas fa-chevron-right text-[10px] text-gray-500" aria-hidden="true"></i>
            <span class="truncate font-medium">{{ $person->name }}</span>
        </nav>

        @if($isOwner && !$profile->isPublic())
            <div class="mb-5 rounded-2xl border border-amber-400/50 bg-amber-400/10 p-4 text-sm">
                <p class="font-semibold"><i class="fas fa-eye-slash mr-1" aria-hidden="true"></i> Only you can see this page right now.</p>
                @if($profile->missingForPublic())
                    <p class="mt-1">Clients can find you as soon as you add:</p>
                    <ul class="mt-2 list-disc pl-5">@foreach($profile->missingForPublic() as $need)<li>{{ $need }}</li>@endforeach</ul>
                @elseif(!$profile->is_available)
                    <p class="mt-1">You've marked yourself as not available. Turn "Available for work" back on to be listed.</p>
                @elseif($profile->hidden_at)
                    <p class="mt-1">An admin has hidden this profile. Contact support if you think that's a mistake.</p>
                @endif
                <a href="{{ route('professional-services.edit-profile') }}" class="marketplace-btn-primary mt-3 inline-flex px-4 py-2 text-sm">Finish my profile</a>
            </div>
        @elseif($missing)
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-indigo-400/40 bg-indigo-400/10 p-4 text-sm">
                <span><strong>Your profile is public.</strong> Add {{ implode(', ', $missing) }} to get more messages.</span>
                <a href="{{ route('professional-services.edit-profile') }}" class="marketplace-btn-primary px-4 py-2 text-sm">Edit profile</a>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <section class="sk-profile-card overflow-hidden">
                    <div class="sk-profile-banner" aria-hidden="true"></div>
                    <div class="px-5 pb-6 sm:px-7">
                        <div class="-mt-12 mb-4 flex items-end justify-between gap-3">
                            @include('partials.avatar', ['user' => $person, 'class' => 'h-24 w-24 rounded-2xl text-4xl ring-4 ring-black/10'])
                            <button type="button" class="sk-share-btn" data-share-url="{{ url()->current() }}" data-share-title="{{ $person->name }} on SwiftKudi"><i class="fas fa-share-nodes" aria-hidden="true"></i> Share</button>
                        </div>
                        <h1 class="text-2xl font-bold sm:text-3xl">{{ $person->name }} @include('partials.verified-badge', ['user' => $person])</h1>
                        <p class="mt-1 text-base font-medium text-indigo-500 dark:text-indigo-300">{{ $profile->professional_title ?: ($profile->provider_kind === 'artisan' ? 'Artisan on SwiftKudi' : 'Professional on SwiftKudi') }}</p>
                        <div class="mt-4 flex flex-wrap gap-2">
                            @foreach($chips as [$icon, $text])
                                @if($text)<span class="sk-chip"><i class="fas {{ $icon }}" aria-hidden="true"></i>{{ $text }}</span>@endif
                            @endforeach
                            <span class="sk-chip {{ $profile->is_available ? 'sk-chip-ok' : '' }}"><span class="sk-dot" aria-hidden="true"></span>{{ $profile->is_available ? 'Available' : 'Busy right now' }}</span>
                        </div>
                    </div>
                </section>

                <section class="sk-profile-card p-5 sm:p-7">
                    <h2 class="sk-h2">About</h2>
                    @if($profile->bio)
                        <p class="mt-3 whitespace-pre-line leading-7 text-gray-600 dark:text-gray-300">{{ $profile->bio }}</p>
                    @else
                        <p class="mt-3 text-gray-500">{{ $first }} hasn't written an introduction yet. Send a message to ask about their work.</p>
                    @endif
                    @if($skills->isNotEmpty())
                        <h3 class="sk-h3 mt-6">Skills</h3>
                        <div class="mt-3 flex flex-wrap gap-2">@foreach($skills as $skill)<span class="sk-chip">{{ is_array($skill) ? ($skill['name'] ?? '') : $skill }}</span>@endforeach</div>
                    @endif
                    @if($languages->isNotEmpty())
                        <h3 class="sk-h3 mt-6">Languages</h3>
                        <p class="mt-2 text-gray-600 dark:text-gray-300">{{ $languages->map(fn ($l) => is_array($l) ? ($l['name'] ?? '') : $l)->implode(', ') }}</p>
                    @endif
                </section>

                @if($experience->isNotEmpty() || $education->isNotEmpty() || $links->isNotEmpty())
                <section class="sk-profile-card p-5 sm:p-7">
                    @if($experience->isNotEmpty())
                        <h2 class="sk-h2">Experience</h2>
                        <ul class="mt-3 space-y-2">@foreach($experience as $item)<li class="flex gap-3"><i class="fas fa-circle text-[6px] mt-2.5 text-indigo-400" aria-hidden="true"></i><span>{{ is_array($item) ? implode(' · ', array_filter(array_map('strval', $item))) : $item }}</span></li>@endforeach</ul>
                    @endif
                    @if($education->isNotEmpty())
                        <h2 class="sk-h2 {{ $experience->isNotEmpty() ? 'mt-6' : '' }}">Education &amp; training</h2>
                        <ul class="mt-3 space-y-2">@foreach($education as $item)<li class="flex gap-3"><i class="fas fa-graduation-cap mt-1 text-indigo-400" aria-hidden="true"></i><span>{{ is_array($item) ? implode(' · ', array_filter(array_map('strval', $item))) : $item }}</span></li>@endforeach</ul>
                    @endif
                    @if($links->isNotEmpty())
                        <h2 class="sk-h2 {{ $experience->isNotEmpty() || $education->isNotEmpty() ? 'mt-6' : '' }}">Portfolio</h2>
                        <ul class="mt-3 space-y-2">@foreach($links as $link)<li><a href="{{ $link }}" target="_blank" rel="noopener nofollow" class="sf-text-link break-all"><i class="fas fa-arrow-up-right-from-square mr-1 text-xs" aria-hidden="true"></i>{{ preg_replace('~^https?://(www\.)?~i', '', $link) }}</a></li>@endforeach</ul>
                    @endif
                </section>
                @endif

                <section class="sk-profile-card p-5 sm:p-7">
                    <h2 class="sk-h2">Services by {{ $first }}</h2>
                    @if($services->count() > 0)
                        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                            @foreach($services as $service)
                                <a href="{{ route('professional-services.show', $service->id) }}" class="sk-service-tile">
                                    <img src="{{ \App\Support\PublicMedia::url(($service->portfolio_images ?? [])[0] ?? null, 'service') }}" alt="" loading="lazy">
                                    <span class="block p-4">
                                        <strong class="block">{{ $service->title }}</strong>
                                        @if($service->category)<small class="text-indigo-500 dark:text-indigo-300">{{ $service->category->name }}</small>@endif
                                        <span class="mt-2 flex items-center justify-between text-sm"><b class="text-emerald-600 dark:text-emerald-400">₦{{ number_format($service->price) }}</b><span class="text-gray-500">{{ $service->delivery_days }} {{ \Illuminate\Support\Str::plural('day', $service->delivery_days) }}</span></span>
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-3 text-gray-500">No packaged services yet. You can still message {{ $first }} about your project.</p>
                    @endif
                </section>

                @if(isset($reviews) && $reviews->count())
                <section class="sk-profile-card p-5 sm:p-7">
                    <h2 class="sk-h2">Reviews</h2>
                    <div class="mt-4 space-y-4">
                        @foreach($reviews as $review)
                            <div class="border-b border-gray-200 pb-4 last:border-0 dark:border-dark-700">
                                <div class="flex items-center gap-2 text-amber-400">@for($i = 1; $i <= 5; $i++)<i class="{{ $i <= (int) $review->rating ? 'fas' : 'far' }} fa-star text-sm" aria-hidden="true"></i>@endfor <span class="sr-only">{{ $review->rating }} out of 5</span></div>
                                @if($review->comment)<p class="mt-2 text-gray-600 dark:text-gray-300">{{ $review->comment }}</p>@endif
                                <p class="mt-1 text-xs text-gray-500">{{ optional($review->reviewer)->name ?: 'Client' }} · {{ $review->created_at->diffForHumans() }}</p>
                            </div>
                        @endforeach
                    </div>
                </section>
                @endif
            </div>

            <aside class="lg:col-span-1">
                <div class="space-y-5 lg:sticky lg:top-24">
                    <section class="sk-profile-card p-5 sm:p-6">
                        @if($rate)
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Starting rate</p>
                            <p class="mt-1 text-xl font-bold">{{ $rate }}</p>
                            <hr style="margin:1rem 0;border-color:var(--brand-line)">
                        @endif
                        <h2 id="take-action" class="scroll-mt-24 mb-3 font-bold">Contact {{ $first }}</h2>
                        @auth
                            @if($isOwner)
                                <a href="{{ route('professional-services.edit-profile') }}" class="marketplace-btn-primary w-full justify-center"><i class="fas fa-pen" aria-hidden="true"></i> Edit my profile</a>
                            @elseif(\App\Support\SignupIntent::mustVerify(auth()->user()))
                            <div class="rounded-xl border border-amber-400/40 bg-amber-400/10 p-4 text-sm">
                                <p class="font-semibold">One quick step: confirm your email</p>
                                <p class="mt-1 text-gray-500 dark:text-gray-400">We sent a link to {{ auth()->user()->email }}. Tap it and you'll come straight back here to message {{ $first }}. Can't see it? Check your Spam or Promotions folder and mark it "Not spam".</p>
                                <form method="POST" action="{{ route('verification.send') }}" class="mt-3">@csrf<button class="text-sm font-semibold text-indigo-500 underline">Send the link again</button></form>
                            </div>
                            @elseif(!app(\App\Services\SwiftKudiPass::class)->mayContact(auth()->user(), 'professional_service', 0, (int) $profile->user->id))
                            @include('partials.pass-unlock', ['action' => 'contact', 'verb' => 'Message ' . $first])
                            @else
                            <button onclick="showContactModal()" class="marketplace-btn-primary w-full justify-center py-3"><i class="fas fa-comment-dots" aria-hidden="true"></i> Send Message</button>
                            @include('partials.pass-free-hint', ['action' => 'contact', 'noun' => 'new conversation'])
                            <div class="mt-2 grid gap-2">
                                @if($whatsapp)<a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="sk-contact-btn sk-contact-wa"><i class="fab fa-whatsapp" aria-hidden="true"></i> Chat on WhatsApp</a>@endif
                                @if($profile->public_email)<a href="mailto:{{ $profile->public_email }}?subject={{ rawurlencode('Enquiry from SwiftKudi') }}" class="sk-contact-btn"><i class="far fa-envelope" aria-hidden="true"></i> Send an email</a>@endif
                                @if($profile->linkedin_url)<a href="{{ $profile->linkedin_url }}" target="_blank" rel="noopener nofollow" class="sk-contact-btn"><i class="fab fa-linkedin" aria-hidden="true"></i> LinkedIn</a>@endif
                            </div>
                            @endif
                        @else
                            <a href="{{ \App\Support\SignupIntent::url('register', 'hire', '#take-action') }}" class="marketplace-btn-primary w-full justify-center py-3">Create a free account to message</a>
                            <a href="{{ \App\Support\SignupIntent::url('login', 'hire', '#take-action') }}" class="mt-3 block text-center text-sm font-medium text-indigo-500 hover:text-indigo-400">I already have an account</a>
                            @if($profile->whatsapp || $profile->public_email)<p class="mt-2 text-center text-xs text-gray-500">Sign in to see WhatsApp and email.</p>@endif
                        @endauth
                        <p class="mt-4 rounded-lg bg-gray-100 p-3 text-xs leading-5 text-gray-600 dark:bg-dark-800 dark:text-gray-400"><i class="fas fa-shield-halved mr-1 text-emerald-500" aria-hidden="true"></i>Agree the work and price in writing before paying. Never pay everything up front to someone new.</p>
                    </section>

                    <section class="sk-profile-card p-5 sm:p-6">
                        <dl class="grid grid-cols-2 gap-4 text-sm">
                            <div><dt class="text-gray-500">Member since</dt><dd class="mt-1 font-semibold">{{ $person->created_at->format('M Y') }}</dd></div>
                            <div><dt class="text-gray-500">Profile views</dt><dd class="mt-1 font-semibold">{{ number_format((int) $profile->profile_views) }}</dd></div>
                            <div><dt class="text-gray-500">Services</dt><dd class="mt-1 font-semibold">{{ $services->count() }}</dd></div>
                            <div><dt class="text-gray-500">Rating</dt><dd class="mt-1 font-semibold">{{ (float) $profile->average_rating > 0 ? number_format((float) $profile->average_rating, 1) . ' ★' : 'New' }}</dd></div>
                            @if($person->verified_at)<div class="col-span-2"><dt class="text-gray-500">Verified since</dt><dd class="mt-1 font-semibold">{{ $person->verified_at->format('j M Y') }}</dd></div>@endif
                        </dl>
                    </section>

                    @if(!auth()->check() || !$isOwner)
                    <section class="sk-profile-card p-5 sm:p-6">
                        <h2 class="font-bold">{{ $profile->provider_kind === 'artisan' ? 'Are you an artisan too?' : 'Are you a professional too?' }}</h2>
                        <p class="mt-1 text-sm text-gray-500">List your skill free and let clients contact you directly.</p>
                        <a href="{{ route('professional-services.edit-profile') }}" class="sf-text-link mt-3 inline-block text-sm">Create your profile →</a>
                    </section>
                    @endif
                </div>
            </aside>
        </div>

        @if(!empty($moreProfiles) && $moreProfiles->count())
        <section style="margin-top:2.5rem">
            <div class="mb-4 flex items-center justify-between"><h2 class="sk-h2">More {{ $profile->provider_kind === 'artisan' ? 'artisans' : 'professionals' }}</h2><a class="sf-text-link text-sm" href="{{ route($profile->provider_kind === 'artisan' ? 'artisans.index' : 'professionals.index') }}">See all →</a></div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                @foreach($moreProfiles as $other)
                    <a href="{{ route('freelancers.show', $other->slug) }}" class="sk-profile-card flex items-center gap-3 p-4 hover:border-indigo-400">
                        @include('partials.avatar', ['user' => $other->user, 'class' => 'h-12 w-12 rounded-full text-lg'])
                        <span class="min-w-0"><strong class="block truncate">{{ $other->user->name }}</strong><small class="block truncate text-gray-500">{{ $other->professional_title ?: ucfirst($other->provider_kind ?: 'professional') }}</small></span>
                    </a>
                @endforeach
            </div>
        </section>
        @endif
    </div>
</div>

<!-- Contact Modal -->
@auth
<div id="contact-modal" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center z-50 p-4">
    <div class="bg-white dark:bg-dark-900 rounded-3xl max-w-lg w-full max-h-[90vh] overflow-y-auto shadow-2xl">
        <!-- Modal Header -->
        <div class="bg-gradient-to-r from-indigo-600 to-purple-600 p-6 rounded-t-3xl">
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-bold text-white">Send Message</h2>
                <button onclick="hideContactModal()" class="text-white/80 hover:text-white transition-colors">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <p class="text-indigo-200 mt-1">To: {{ $profile->user->name }}</p>
        </div>

        <!-- Modal Body -->
        <form id="contact-form" class="p-6 space-y-6">
            <input type="hidden" name="recipient_id" value="{{ $profile->user->id }}">
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                    Subject
                </label>
                <input type="text" name="subject" 
                       class="w-full px-4 py-3 bg-gray-50 dark:bg-dark-800 border border-gray-200 dark:border-dark-600 rounded-xl text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                       placeholder="What's this about?" required>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                    Message
                </label>
                <textarea name="message" rows="5" 
                          class="w-full px-4 py-3 bg-gray-50 dark:bg-dark-800 border border-gray-200 dark:border-dark-600 rounded-xl text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-transparent resize-none"
                          placeholder="Write your message here..." required></textarea>
            </div>

            <div class="flex gap-3">
                <button type="button" onclick="hideContactModal()" 
                        class="flex-1 py-3 bg-gray-200 dark:bg-dark-700 text-gray-700 dark:text-gray-300 rounded-xl font-medium hover:bg-gray-300 dark:hover:bg-dark-600 transition-colors">
                    Cancel
                </button>
                <button type="submit" 
                        class="flex-1 py-3 bg-gradient-to-r from-indigo-600 to-purple-600 text-white rounded-xl font-bold hover:from-indigo-700 hover:to-purple-700 transition-all shadow-lg shadow-indigo-500/30">
                    <i class="fas fa-paper-plane mr-2"></i>Send
                </button>
            </div>
        </form>
    </div>
</div>
@endif

<div
    id="provider-profile-config"
    class="hidden"
    data-contact-url="{{ route('professional-services.contact') }}"
    data-can-contact="{{ auth()->check() ? '1' : '0' }}"
></div>

@push('scripts')
<script>
    const providerProfileConfig = document.getElementById('provider-profile-config');
    const contactUrl = providerProfileConfig?.dataset.contactUrl || '';
    const canContact = providerProfileConfig?.dataset.canContact === '1';

    function showContactModal() {
        if (!canContact) {
            return;
        }

        document.getElementById('contact-modal')?.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function hideContactModal() {
        document.getElementById('contact-modal')?.classList.add('hidden');
        document.body.style.overflow = '';
    }

    // Handle form submission
    document.getElementById('contact-form')?.addEventListener('submit', function(e) {
        if (!canContact || !contactUrl) {
            return;
        }

        e.preventDefault();
        const form = this;
        const formData = new FormData(form);
        
        fetch(contactUrl, {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (!data.success && data.redirect) {
                window.location.href = data.redirect;
                return;
            }
            if (data.success) {
                alert(data.message);
                hideContactModal();
                document.getElementById('contact-form').reset();
            } else {
                if ((data.errors || data.error_list) && window.SwiftkudiFormFeedback) {
                    window.SwiftkudiFormFeedback.showValidationErrors(form, data, {
                        boxId: 'provider-contact-error-box',
                    });
                } else {
                    alert(data.message || 'Failed to send message');
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            if (window.SwiftkudiFormFeedback) {
                window.SwiftkudiFormFeedback.showValidationErrors(form, {
                    message: 'An error occurred while sending your message. Please try again.',
                }, {
                    boxId: 'provider-contact-error-box',
                });
            } else {
                alert('An error occurred. Please try again.');
            }
        });
    });

    // Share this profile: the phone's share sheet, or copy the link.
    document.querySelectorAll('[data-share-url]').forEach(function (button) {
        button.addEventListener('click', async function () {
            const url = button.dataset.shareUrl;
            try {
                if (navigator.share) { await navigator.share({ title: button.dataset.shareTitle, url: url }); return; }
                await navigator.clipboard.writeText(url);
                button.innerHTML = '<i class="fas fa-check" aria-hidden="true"></i> Link copied';
            } catch (e) {}
        });
    });

    // Close modal on escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            hideContactModal();
        }
    });

    // Close modal on backdrop click
    document.getElementById('contact-modal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            hideContactModal();
        }
    });
</script>
@endpush
@unless(auth()->check() && auth()->id() === $profile->user_id)@include('partials.mobile-action', ['label' => auth()->guest() ? 'Message free' : 'Message '.\Illuminate\Support\Str::before($profile->user->name, ' '), 'href' => '#take-action', 'note' => $profile->rateShortLabel()])@endunless
@endsection
