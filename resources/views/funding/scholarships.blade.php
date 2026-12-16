@extends('layouts.app')
@php
    $audiences = config('funding.audiences');
    $types = config('funding.types');
    $wheres = config('funding.where');
    $regions = config('funding.regions');
@endphp
@section('title', 'Scholarships open now for Nigerians and Africans | SwiftKudi')
@section('meta_description', 'Open scholarships with deadlines and how to apply, plus the big yearly ones: Chevening, Commonwealth, DAAD, Erasmus Mundus, PTDF, MTN and more.')
@section('canonical', route('scholarships.index', array_filter(['where' => $where])))
@section('content')
<div class="marketplace-page">
    <div class="marketplace-container sk-fund">
        <header class="sk-fund-head">
            <div>
                <span class="marketplace-eyebrow">Scholarships</span>
                <h1 class="marketplace-title mt-2">Scholarships open now</h1>
                <p class="marketplace-subtitle">{{ number_format($total) }} scholarships with an open deadline, updated several times a day. Each one shows who can apply, how to apply and how to get picked.</p>
                <p class="mt-3"><a href="{{ route('funding.index') }}" class="font-semibold">See all funding: grants, fellowships and competitions →</a></p>
            </div>
        </header>

        <nav class="sk-fund-filters" aria-label="Who can apply">
            <a href="{{ route('scholarships.index') }}" class="sk-chip sk-chip-sm {{ !$where ? 'is-on' : '' }}">Anywhere</a>
            @foreach($wheres as $key => $place)
                <a href="{{ route('scholarships.index', ['where' => $key]) }}" class="sk-chip sk-chip-sm {{ $where === $key ? 'is-on' : '' }}">{{ $place['label'] }}</a>
            @endforeach
        </nav>

        @if($funding->isEmpty())
            <div class="marketplace-card p-6 mt-6">
                <h2 class="font-semibold">No open scholarships in this group right now.</h2>
                <p class="mt-2 text-sm"><a class="underline" href="{{ route('scholarships.index') }}">See all {{ $total }} scholarships</a>.</p>
            </div>
        @else
            @include('funding._list')
            <div class="mt-6">{{ $funding->links() }}</div>
        @endif

        @if($funding->currentPage() === 1)
            @include('partials.programmes', ['groups' => ['scholarship']])
        @endif

        <p class="sk-fund-safety"><i class="fas fa-shield-halved" aria-hidden="true"></i> {{ config('funding.safety') }}</p>
    </div>
</div>
@endsection
