@extends('layouts.app')
@php
    $audiences = config('funding.audiences');
    $types = config('funding.types');
    $wheres = config('funding.where');
    $regions = config('funding.regions');
    $heading = $for ? 'Funding for '.\Illuminate\Support\Str::lower($audiences[$for]['label']) : 'Funding opportunities';
@endphp
@section('title', $heading.' open now | SwiftKudi')
@section('meta_description', 'Open grants, fellowships, scholarships, competitions and accelerators from around the world, with deadlines, who can apply, how to apply and how to get picked.')
@section('canonical', route('funding.index', array_filter(['for' => $for, 'type' => $type, 'where' => $where])))
@section('content')
<div class="marketplace-page">
    <div class="marketplace-container sk-fund">
        <header class="sk-fund-head has-art">
            <div>
                <span class="marketplace-eyebrow">Funding</span>
                <h1 class="marketplace-title mt-2">{{ $heading }}</h1>
                <p class="marketplace-subtitle">{{ number_format($total) }} grants, fellowships, scholarships, competitions and accelerators open now around the world. Each one shows the deadline, who can apply, how to apply and how to get picked.</p>
                <p class="mt-3"><a href="{{ route('investors.index') }}" class="font-semibold">Looking for investors? Browse VC firms and accelerators →</a> · <a href="{{ route('scholarships.index') }}" class="font-semibold">Scholarships only →</a></p>
            </div>
            @include('illustrations.funding')
        </header>

        <nav class="sk-fund-filters" aria-label="Who the funding is for">
            <a href="{{ route('funding.index', array_filter(['type' => $type, 'where' => $where])) }}" class="sk-chip {{ !$for ? 'is-on' : '' }}">Everyone</a>
            @foreach($audiences as $key => $audience)
                <a href="{{ route('funding.index', array_filter(['for' => $key, 'type' => $type, 'where' => $where])) }}" class="sk-chip {{ $for === $key ? 'is-on' : '' }}">{{ $audience['label'] }}</a>
            @endforeach
        </nav>
        <nav class="sk-fund-filters" aria-label="Kind of funding">
            <a href="{{ route('funding.index', array_filter(['for' => $for, 'where' => $where])) }}" class="sk-chip sk-chip-sm {{ !$type ? 'is-on' : '' }}">All kinds</a>
            @foreach($types as $key => $kind)
                <a href="{{ route('funding.index', array_filter(['for' => $for, 'type' => $key, 'where' => $where])) }}" class="sk-chip sk-chip-sm {{ $type === $key ? 'is-on' : '' }}">{{ $kind['label'] }}</a>
            @endforeach
        </nav>

        <nav class="sk-fund-filters" aria-label="Who can apply">
            <a href="{{ route('funding.index', array_filter(['for' => $for, 'type' => $type])) }}" class="sk-chip sk-chip-sm {{ !$where ? 'is-on' : '' }}">Anywhere</a>
            @foreach($wheres as $key => $place)
                <a href="{{ route('funding.index', array_filter(['for' => $for, 'type' => $type, 'where' => $key])) }}" class="sk-chip sk-chip-sm {{ $where === $key ? 'is-on' : '' }}">{{ $place['label'] }}</a>
            @endforeach
        </nav>

        @if($funding->isEmpty())
            <div class="marketplace-card p-6 mt-6">
                <h2 class="font-semibold">Nothing open in this group right now.</h2>
                <p class="mt-2 text-sm text-slate-500">New funding is added several times a day. <a class="underline" href="{{ route('funding.index') }}">See all {{ $total }} open opportunities</a>.</p>
            </div>
        @else
            @include('funding._list')
            <div class="mt-6">{{ $funding->links() }}</div>
        @endif

        @if(!$type && !$where && $funding->currentPage() === 1)
            @includeWhen($for !== 'ngo', 'partials.programmes', ['groups' => $for === 'startup' ? ['startup'] : ($for === 'individual' ? ['scholarship', 'fellowship'] : ($for ? [] : ['startup', 'fellowship', 'scholarship']))])
        @endif

        <p class="sk-fund-safety"><i class="fas fa-shield-halved" aria-hidden="true"></i> {{ config('funding.safety') }}</p>
    </div>
</div>
@endsection
