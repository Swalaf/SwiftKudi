@extends('layouts.app')
@section('title','Explore every SwiftKudi feature')
@section('content')
<div class="marketplace-page"><div class="marketplace-container"><div class="marketplace-page-header"><div><span class="marketplace-eyebrow">Your marketplace</span><h1 class="marketplace-title">What would you like to explore?</h1><p class="marketplace-subtitle">Every feature has its own space. Browse first, then choose your next step.</p></div></div><div class="brand-feature-grid">@foreach(config('public-features') as [$featureRoute,$featureTitle,$featureDescription,$featureIcon])<a href="{{ route($featureRoute) }}" class="marketplace-card brand-feature-card"><span class="brand-feature-icon"><i class="fas {{ $featureIcon }}" aria-hidden="true"></i></span><h2>{{ $featureTitle }} ↗</h2><p>{{ $featureDescription }}</p></a>@endforeach</div></div></div>
@endsection
