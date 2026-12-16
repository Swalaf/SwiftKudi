{{--
    "Be the first" invitation for an empty section, plus other useful things to do here.
    Params: emoji, title, text, action [url, label], filtered (bool), clearUrl, span (grid classes)
--}}
@php
    $filtered = $filtered ?? false;
    $others = collect([
        ['funding.index', '🌱', 'Apply for funding', 'Grants, fellowships and scholarships open now.'],
        ['opportunities.index', '🔎', 'Find work near you', 'Jobs and gigs open to you, newest first.'],
        ['professional-services.create', '🛠️', 'List your skill free', 'Artisans and freelancers: get found by customers.'],
        ['gigs.create', '📝', 'Post a job free', 'Describe what you need and get offers.'],
        ['referrals.public', '🎁', 'Invite friends', 'Earn when people you invite pay their first SwiftKudi fee.'],
    ])->reject(fn ($o) => request()->routeIs($o[0]) || !Route::has($o[0]) || (str_starts_with($o[0], 'tasks.') && \App\Services\PlatformFeePayments::only()))->take(3);
@endphp
<div class="sk-empty-invite {{ $span ?? '' }}">
    <div class="sk-empty-emoji" aria-hidden="true">{{ $emoji }}</div>
    <h2>{{ $filtered ? 'Nothing matches those filters yet' : $title }}</h2>
    <p>{{ $filtered ? 'Try fewer filters, or be the first to list here.' : $text }}</p>
    <div class="sk-empty-actions">
        @if(!empty($action))<a href="{{ $action[0] }}" class="marketplace-btn-primary">{{ $action[1] }}</a>@endif
        @if($filtered && !empty($clearUrl))<a href="{{ $clearUrl }}" class="marketplace-btn-secondary">Clear filters</a>@endif
    </div>
    <p class="sk-empty-or">Meanwhile, you might like:</p>
    <div class="sk-empty-others">
        @foreach($others as [$route, $icon, $label, $hint])
            <a href="{{ route($route) }}"><span aria-hidden="true">{{ $icon }}</span><strong>{{ $label }}</strong><small>{{ $hint }}</small></a>
        @endforeach
    </div>
</div>
