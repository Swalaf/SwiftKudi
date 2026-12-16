@extends('layouts.app')
@section('title','Your dashboard | SwiftKudi')
@section('robots','noindex,nofollow')
@section('content')
@php
$member = auth()->user();
$clientDesk = in_array($member->account_type, ['buyer','task_creator']);
$money = $wallet ? (float) $wallet->withdrawable_balance : 0;
$unread = (int) ($marketplaceStats['unreadMessages'] ?? 0);
$toReview = (int) ($marketplaceStats['submittedForReviewCount'] ?? 0);
$revisions = (int) ($marketplaceStats['revisionRequestedCount'] ?? 0);
$progress = app(\App\Services\MemberProgress::class);
$steps = $progress->steps($member);
$stepsDone = collect($steps)->where('done', true)->count();
$tiles = [
    [route('chat.index'), 'fa-comments', 'Messages', $unread ? $unread . ' unread' : 'All read'],
    [route('my-work.index'), 'fa-layer-group', 'My work', ($marketplaceStats['activeContractsCount'] ?? 0) . ' active'],
    $clientDesk
        ? [route('jobs.my-jobs'), 'fa-file-lines', 'My posts', ($marketplaceStats['proposalsReceivedCount'] ?? 0) . ' proposals']
        : [route('jobs.applications'), 'fa-paper-plane', 'My proposals', ($marketplaceStats['proposalsSentCount'] ?? 0) . ' sent'],
    [route('dashboard.profile'), 'fa-circle-user', 'Profile', $member->photoUrl() ? 'Photo, services, settings' : 'Add your photo'],
];
if ($money > 0) {
    $tiles[] = [route('wallet.index'), 'fa-wallet', 'Balance', '₦' . number_format($money, 2) . ' to withdraw'];
}
@endphp
<div class="skd">
    <header class="skd-head">
        <div>
            <h1>Hi {{ explode(' ', $member->name)[0] }} 👋</h1>
            <p>{{ $clientDesk ? 'Find the right person and get your work done.' : 'Find work, follow your proposals and get paid directly.' }}</p>
        </div>
        <a class="marketplace-btn-primary" href="{{ route($clientDesk ? 'gigs.create' : 'opportunities.index') }}">{{ $clientDesk ? 'Post a job' : 'Find work' }} <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
    </header>

    @if($unread || $toReview || $revisions)
        <section class="skd-card skd-attention" aria-label="Needs your attention">
            <h2>Needs you</h2>
            @if($unread)<a href="{{ route('chat.index') }}"><i class="fas fa-comment-dots" aria-hidden="true"></i>{{ $unread }} unread {{ \Illuminate\Support\Str::plural('message', $unread) }}<b>→</b></a>@endif
            @if($toReview)<a href="{{ route('my-work.index') }}"><i class="fas fa-check-double" aria-hidden="true"></i>{{ $toReview }} {{ \Illuminate\Support\Str::plural('delivery', $toReview) }} to review<b>→</b></a>@endif
            @if($revisions)<a href="{{ route('my-work.index') }}"><i class="fas fa-rotate-left" aria-hidden="true"></i>{{ $revisions }} revision {{ \Illuminate\Support\Str::plural('request', $revisions) }}<b>→</b></a>@endif
        </section>
    @endif

    @if(!empty($setupNudge))
        <a class="skd-card skd-next skd-attention" href="{{ route($setupNudge['route']) }}"><span><strong>{{ $setupNudge['message'] }}</strong><small>Takes a couple of minutes.</small></span><b>→</b></a>
    @elseif($stepsDone < count($steps))
        <section class="skd-card" aria-labelledby="skd-setup">
            <div class="skd-row"><h2 id="skd-setup">Finish setting up</h2><span class="skd-muted">{{ $stepsDone }} of {{ count($steps) }} done</span></div>
            <div class="skx-progress" role="progressbar" aria-valuemin="0" aria-valuemax="{{ count($steps) }}" aria-valuenow="{{ $stepsDone }}"><span style="width: {{ round($stepsDone / max(1, count($steps)) * 100) }}%"></span></div>
            @php $next = collect($steps)->firstWhere('done', false); @endphp
            <a class="skd-next" href="{{ $next['url'] }}"><span><strong>Next: {{ $next['label'] }}</strong><small>{{ $next['hint'] }}</small></span><b>→</b></a>
        </section>
    @endif

    <nav class="skd-tiles" aria-label="Your shortcuts">
        @foreach($tiles as [$url, $icon, $label, $sub])
            <a href="{{ $url }}"><i class="fas {{ $icon }}" aria-hidden="true"></i><strong>{{ $label }}</strong><small>{{ $sub }}</small></a>
        @endforeach
    </nav>

    <section class="skd-card" aria-labelledby="skd-list">
        <div class="skd-row"><h2 id="skd-list">{{ $clientDesk ? 'Your posts' : 'Gigs for you' }}</h2><a class="sf-text-link" href="{{ route($clientDesk ? 'jobs.my-jobs' : 'gigs.index') }}">See all →</a></div>
        @if($clientDesk)
            @forelse($recentClientJobs->take(3) as $brief)
                <a class="skd-item" href="{{ route('jobs.show', $brief) }}"><span><strong>{{ $brief->title }}</strong><small>{{ ucfirst($brief->status) }} · {{ $brief->applications_count ?? 0 }} {{ \Illuminate\Support\Str::plural('proposal', $brief->applications_count ?? 0) }}</small></span><b>→</b></a>
            @empty
                <p class="skd-muted">Nothing posted yet. <a class="sf-text-link" href="{{ route('gigs.create') }}">Post what you need, it's free →</a></p>
            @endforelse
        @else
            @forelse(collect($recommendedJobs)->take(3) as $job)
                <a class="skd-item" href="{{ route('jobs.show', $job->slug ?: $job->id) }}"><span><strong>{{ $job->title }}</strong><small>{{ $job->external_provider_name ?: optional($job->user)->name ?: 'SwiftKudi client' }} · {{ ($job->published_at ?: $job->created_at)->diffForHumans() }}</small></span><b>→</b></a>
            @empty
                <p class="skd-muted">No new gigs for your country right now. <a class="sf-text-link" href="{{ route('opportunities.index') }}">See all work →</a></p>
            @endforelse
        @endif
    </section>
    @include('partials.promotions', ['placement' => 'dashboard', 'limit' => 2])
</div>
@endsection
