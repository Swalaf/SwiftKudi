{{-- A member's profile at a glance: who, where, how experienced, what they cost. --}}
@php
    $skillList = collect($profile->skills ?? [])->map(fn ($s) => is_array($s) ? ($s['name'] ?? '') : $s)->filter()->values();
    $profileUrl = $profile->slug ? route('freelancers.show', $profile->slug) : route('professional-services.provider-profile', $profile->user_id);
@endphp
<a href="{{ $profileUrl }}" class="sk-member-card">
    <span class="flex items-center gap-3">
        @include('partials.avatar', ['user' => $profile->user, 'class' => 'h-14 w-14 rounded-2xl text-xl'])
        <span class="min-w-0">
            <strong class="block truncate text-base">{{ $profile->user->name }} @include('partials.verified-badge', ['user' => $profile->user])</strong>
            <small class="block truncate text-indigo-500 dark:text-indigo-300">{{ $profile->professional_title ?: ucfirst($profile->provider_kind ?: 'professional') }}</small>
            @if(\App\Services\EmployerEarnings::isFeatured($profile))<span class="sk-featured mt-1"><i class="fas fa-star" aria-hidden="true"></i> Featured{{ $profile->region ? ' in ' . $profile->region : '' }}</span>@endif
        </span>
    </span>
    <span class="mt-3 flex flex-wrap gap-1.5 text-xs">
        @if($profile->place())<span class="sk-chip"><i class="fas fa-location-dot" aria-hidden="true"></i>{{ $profile->place() }}</span>@endif
        @if($profile->experience_level)<span class="sk-chip">{{ \App\Models\ServiceProviderProfile::LEVELS[$profile->experience_level] ?? '' }}</span>@endif
        @if($profile->years_experience)<span class="sk-chip">{{ \App\Models\ServiceProviderProfile::YEARS[$profile->years_experience] ?? '' }}</span>@endif
        @if($profile->is_available)<span class="sk-chip sk-chip-ok"><span class="sk-dot" aria-hidden="true"></span>Available</span>@endif
    </span>
    @if($skillList->isNotEmpty())
        <span class="mt-3 block text-sm text-gray-500 dark:text-gray-400">{{ $skillList->take(3)->implode(' · ') }}@if($skillList->count() > 3) · +{{ $skillList->count() - 3 }}@endif</span>
    @endif
    <span class="mt-4 flex items-center justify-between border-t pt-3 text-sm" style="border-color:var(--brand-line)">
        <span>@if($profile->rateLabel())<small class="block text-[11px] uppercase tracking-wide text-gray-500">Starting rate</small><b>{{ $profile->rateLabel() }}</b>@else<span class="text-gray-500">Ask for a quote</span>@endif</span>
        <span class="font-semibold text-indigo-500 dark:text-indigo-300">View profile →</span>
    </span>
</a>
