@extends('layouts.app')
@section('title', 'This funding has closed | SwiftKudi')
@section('content')
<div class="marketplace-page"><div class="marketplace-container max-w-2xl">
    <h1 class="marketplace-title">This funding has closed</h1>
    <p class="marketplace-subtitle">The deadline has passed or the programme is no longer listed.</p>
    <a href="{{ route('funding.index') }}" class="marketplace-btn marketplace-btn-primary mt-4">See funding open now</a>
</div></div>
@endsection
