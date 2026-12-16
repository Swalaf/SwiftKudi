@extends('layouts.app')

@section('title', 'Post a Job - SwiftKudi')

@section('content')
<div class="marketplace-page">
    <div class="marketplace-container max-w-6xl">
        <div class="marketplace-page-header">
            <div>
                <p class="marketplace-eyebrow">Hire talent</p>
                <h1 class="marketplace-title">{{ ($gigs ?? false) ? 'Post a freelance gig' : 'Post a job vacancy' }}</h1>
                <p class="marketplace-subtitle">Create a clear opportunity that qualified freelancers can understand and evaluate quickly.</p>
            </div>
            <a href="{{ route('jobs.index') }}" class="marketplace-btn-secondary"><i class="fas fa-arrow-left"></i> Find Work</a>
        </div>

        @if(!app(\App\Services\SwiftKudiPass::class)->allows(auth()->user(), 'post_job'))
        <div class="marketplace-card mx-auto max-w-lg p-6">
            <h2 class="text-lg font-semibold text-slate-950 dark:text-white">Post another {{ ($gigs ?? false) ? 'gig' : 'vacancy' }}</h2>
            @if(\App\Services\EmployerEarnings::postPrice() > 0)
                @include('partials.post-unlock', ['verb' => ($gigs ?? false) ? 'Post another gig' : 'Post another vacancy'])
            @else
                @include('partials.pass-unlock', ['action' => 'post_job', 'verb' => ($gigs ?? false) ? 'Post this gig' : 'Post this vacancy'])
            @endif
        </div>
        @else
        <form action="{{ route('jobs.store') }}" method="POST" class="space-y-6" data-quick-hire novalidate>
            @csrf
            <div class="sq-hire-toolbar"><div><strong data-hire-step-label>Build your brief</strong><span data-hire-progress></span></div><button type="button" class="sf-text-link" data-hire-toggle hidden>Show the full form</button></div>
            @include('jobs.partials.job-form-fields')
            <div class="sq-hire-navigation" hidden><button type="button" class="marketplace-btn-secondary" data-hire-back>← Back</button><button type="button" class="marketplace-btn-primary" data-hire-next>Continue →</button></div>

            <div class="marketplace-card flex flex-col-reverse gap-3 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                <p class="text-sm text-slate-500">Your job will use the existing SwiftKudi proposal and hiring workflow.</p>
                <div class="flex flex-col-reverse gap-3 sm:flex-row">
                    <a href="{{ route('jobs.index') }}" class="marketplace-btn-secondary">Cancel</a>
                    <button type="submit" class="marketplace-btn-primary" data-hire-publish><i class="fas fa-paper-plane"></i> {{ ($gigs ?? false) ? 'Publish gig' : 'Publish vacancy' }}</button>
                </div>
            </div>
            @include('partials.pass-free-hint', ['action' => 'post_job', 'noun' => 'job post'])
        </form>
        @endif
    </div>
</div>
@endsection

@push('scripts')<script src="{{ asset('js/quick-workflows.js') }}?v={{ filemtime(public_path('js/quick-workflows.js')) }}" defer></script>@endpush
