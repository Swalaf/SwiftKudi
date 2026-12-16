@extends('layouts.app')

@section('title', 'Paid Tasks and Micro Opportunities | SwiftKudi')
@section('meta_description', 'Browse active paid tasks worldwide on SwiftKudi. Compare rewards, platforms and requirements before joining to participate.')
@section('canonical', route('tasks.index'))
@section('robots', request()->query() ? 'noindex,follow' : 'index,follow')

@section('content')
<div class="marketplace-page">
    <div class="marketplace-container">
        <section class="marketplace-panel overflow-hidden p-6 sm:p-8 lg:p-10">
            <div class="grid gap-7 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
                <div class="max-w-3xl">
                    <span class="marketplace-eyebrow">Paid tasks</span>
                    <h1 class="mt-3 text-3xl font-bold tracking-tight text-white sm:text-5xl">Small tasks. Clear rewards. A simple path to earn.</h1>
                    <p class="mt-4 max-w-2xl text-base leading-7 text-slate-400">Explore available micro tasks, creator work, referrals and premium opportunities. Review the requirements publicly and join only when you are ready to participate.</p>
                    <div class="mt-5 flex flex-wrap gap-4 text-xs font-semibold text-slate-400">
                        <span><i class="fas fa-eye mr-1.5 text-indigo-400"></i>Public details</span>
                        <span><i class="fas fa-wallet mr-1.5 text-indigo-400"></i>Reward shown upfront</span>
                        <span><i class="fas fa-shield-halved mr-1.5 text-indigo-400"></i>Source labelled</span>
                    </div>
                </div>
                @auth
                    <a href="{{ route('tasks.create.new') }}" class="marketplace-btn-primary"><i class="fas fa-plus"></i> Post a task</a>
                @else
                    <a href="{{ route('register') }}" class="marketplace-btn-primary">Join to participate <i class="fas fa-arrow-right"></i></a>
                @endauth
            </div>
        </section>

        <nav class="mt-5 flex gap-2 overflow-x-auto pb-1" aria-label="Task categories">
            @foreach(['' => ['All tasks','fa-border-all'], 'micro' => ['Micro tasks','fa-bolt'], 'ugc' => ['Creator tasks','fa-video'], 'referral' => ['Referral tasks','fa-user-group'], 'premium' => ['Premium tasks','fa-crown']] as $key => [$label,$icon])
                <a href="{{ route('tasks.index', $key ? ['task_group' => $key] : []) }}" class="marketplace-chip whitespace-nowrap {{ request('task_group','') === $key ? 'marketplace-chip-active' : '' }}"><i class="fas {{ $icon }}"></i>{{ $label }}</a>
            @endforeach
        </nav>

        @include('marketplace.partials.global-filters', ['action' => route('tasks.index')])

        <form action="{{ route('tasks.index') }}" method="GET" class="marketplace-panel mt-5 grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto] lg:items-end">
                @foreach(['country','delivery','origin'] as $keep)@if(request()->filled($keep))<input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">@endif @endforeach
            @if(request('task_group'))<input type="hidden" name="task_group" value="{{ request('task_group') }}">@endif
            <div><label class="marketplace-label" for="task_type">Task type</label><select id="task_type" name="task_type" class="marketplace-input"><option value="">All task types</option>@foreach($categoriesByGroup as $group => $groupCategories)<optgroup label="{{ ucfirst($group) }}">@foreach($groupCategories as $category)<option value="{{ $category->id }}" {{ (string)request('task_type') === (string)$category->id ? 'selected' : '' }}>{{ $category->name }}</option>@endforeach</optgroup>@endforeach</select></div>
            <div><label class="marketplace-label" for="platform">Platform</label><select id="platform" name="platform" class="marketplace-input"><option value="">Every platform</option>@foreach(['instagram'=>'Instagram','twitter'=>'X / Twitter','tiktok'=>'TikTok','facebook'=>'Facebook','youtube'=>'YouTube','whatsapp'=>'WhatsApp','telegram'=>'Telegram','linkedin'=>'LinkedIn'] as $value=>$label)<option value="{{ $value }}" {{ request('platform') === $value ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
            <div><label class="marketplace-label" for="min_reward">Minimum reward</label><select id="min_reward" name="min_reward" class="marketplace-input"><option value="">Any reward</option>@foreach([50,100,250,500,1000] as $amount)<option value="{{ $amount }}" {{ (string)request('min_reward') === (string)$amount ? 'selected' : '' }}>₦{{ number_format($amount) }}+</option>@endforeach</select></div>
            <div class="flex gap-2"><button type="submit" class="marketplace-btn-primary flex-1"><i class="fas fa-sliders"></i> Apply</button>@if(request()->hasAny(['task_group','task_type','platform','min_reward','country','delivery','origin']))<a href="{{ route('tasks.index') }}" class="marketplace-btn-secondary" aria-label="Clear filters"><i class="fas fa-xmark"></i></a>@endif</div>
        </form>

        <div class="mb-4 mt-8 flex items-center justify-between gap-4">
            <div><span class="marketplace-eyebrow">Available now</span><h2 class="mt-1 text-2xl font-bold text-white">{{ number_format($tasks->total()) }} {{ \Illuminate\Support\Str::plural('opportunity', $tasks->total()) }}</h2></div>
            <p class="hidden text-sm text-slate-500 sm:block">Choose a task to review the full instructions</p>
        </div>

        <div class="grid gap-4">
            @forelse($tasks as $task)
                <article class="marketplace-card-hover p-5 sm:p-6">
                    <div class="grid gap-5 md:grid-cols-[minmax(0,1fr)_auto] md:items-center">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="marketplace-pill"><i class="fas {{ $task->task_group === 'ugc' ? 'fa-video' : ($task->task_group === 'referral' ? 'fa-user-group' : ($task->task_group === 'premium' ? 'fa-crown' : 'fa-bolt')) }}"></i>{{ ucfirst($task->task_group) }}</span>
                                <span class="marketplace-pill">{{ ucfirst($task->platform) }}</span>
                                <span class="marketplace-pill">{{ $task->location_label }}</span>
                                @if($task->is_featured)<span class="marketplace-status marketplace-status-warning"><i class="fas fa-star"></i> Featured</span>@endif
                                @if($task->is_external)<span class="sk-source-badge">{{ $task->source_name ?: $task->origin_label }}</span>@endif
                            </div>
                            <h3 class="mt-4 text-xl font-bold leading-7 text-white"><a href="{{ route('tasks.show', $task) }}" class="hover:text-indigo-300">{{ $task->title }}</a></h3>
                            <p class="mt-2 line-clamp-2 max-w-3xl text-sm leading-6 text-slate-400">{{ $task->description }}</p>
                            @include('partials.share-card', ['shareTitle' => $task->title, 'shareUrl' => route('tasks.show', $task)])
                            <div class="mt-4 flex flex-wrap gap-x-5 gap-y-2 text-xs text-slate-500"><span><i class="far fa-clock mr-1.5"></i>Posted {{ $task->created_at->diffForHumans() }}</span>@if($task->quantity > 0)<span><i class="fas fa-clipboard-check mr-1.5"></i>{{ $task->task_completions_count }} of {{ $task->quantity }} completed</span><span><i class="fas fa-users mr-1.5"></i>{{ max(0, $task->quantity - $task->completed_slots) }} places left</span>@else<span><i class="fas fa-arrows-rotate mr-1.5"></i>Ongoing opportunity</span><span><i class="fas fa-users mr-1.5"></i>Open participation</span>@endif</div>
                        </div>
                        <div class="flex items-center justify-between gap-5 border-t border-slate-800 pt-4 md:min-w-[220px] md:flex-col md:items-end md:border-l md:border-t-0 md:pl-6 md:pt-0">
                            <div class="md:text-right"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Reward per task</p><p class="mt-1 text-2xl font-bold text-white">{{ $task->formatMoney($task->worker_reward_per_task) }}</p></div>
                            <a href="{{ route('tasks.show', $task) }}" class="marketplace-btn-primary whitespace-nowrap">View details <i class="fas fa-arrow-right"></i></a>
                        </div>
                    </div>
                </article>
                @if($loop->iteration % 6 === 0 && !$loop->last)@include('partials.promo-banner', ['promoIndex' => intdiv($loop->iteration, 6) - 1])@endif
            @empty
                @include('partials.empty-invite', ['emoji' => '💰', 'title' => \App\Services\PlatformFeePayments::only() ? 'Paid tasks are paused' : 'New paid tasks are on the way', 'text' => \App\Services\PlatformFeePayments::only() ? 'Find gigs and jobs instead, or offer your skills so clients can hire you directly.' : 'Businesses post new tasks every day. Turn on alerts so you can grab them first, or post a task to grow your own page.', 'action' => \App\Services\PlatformFeePayments::only() ? [route('gigs.create'), 'Post a gig free'] : [route('tasks.create.new'), 'Post a task'], 'filtered' => collect(request()->except('page'))->filter()->isNotEmpty(), 'clearUrl' => route('tasks.index')])
            @endforelse
        </div>
        @if($tasks->hasPages())<div class="mt-8">{{ $tasks->appends(request()->query())->links() }}</div>@endif
    </div>
</div>
@endsection
