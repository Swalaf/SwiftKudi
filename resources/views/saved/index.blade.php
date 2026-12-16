@extends('layouts.app')
@section('title', 'Saved | SwiftKudi')
@section('robots', 'noindex,nofollow')
@section('content')
@php $labels = ['job' => 'Job', 'task' => 'Paid task', 'service' => 'Service', 'opportunity' => 'Opportunity']; @endphp
<div class="skx-page">
    <header class="skx-heading">
        <div>
            <p class="skx-eyebrow">Saved</p>
            <h1>Things you saved</h1>
            <p>Come back to them when you are ready. We email you if a saved job is about to close.</p>
        </div>
        <a class="skx-link" href="{{ route('opportunities.index') }}">Find more <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
    </header>

    <section class="skx-list" aria-label="Saved listings">
        @forelse($items as $item)
            <article class="skx-card">
                <div class="skx-card-meta">
                    <span class="skx-badge">{{ $labels[$item['type']] }}</span>
                    <span>{{ $item['status'] }}</span>
                    <span>Saved {{ $item['saved_at']->diffForHumans() }}</span>
                </div>
                <h2><a href="{{ $item['url'] }}" @if($item['external']) target="_blank" rel="noopener noreferrer" @endif>{{ $item['title'] }}</a></h2>
                <div class="skx-actions">
                    <a class="skx-button skx-button-small" href="{{ $item['url'] }}" @if($item['external']) target="_blank" rel="noopener noreferrer" @endif>Open</a>
                    <form method="POST" action="{{ route('saved.toggle', [$item['type'], $item['id']]) }}">
                        @csrf
                        <button type="submit" class="skx-save is-saved" aria-pressed="true"><i class="fas fa-bookmark" aria-hidden="true"></i> Remove</button>
                    </form>
                </div>
            </article>
        @empty
            <div class="skx-empty">
                <h2>Nothing saved yet.</h2>
                <p>Tap <strong>Save</strong> on any job, gig, task or opportunity to keep it here.</p>
                <a class="skx-button" href="{{ route('opportunities.index') }}">Find work</a>
            </div>
        @endforelse
    </section>
</div>
@endsection
