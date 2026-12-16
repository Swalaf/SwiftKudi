@extends('layouts.app')
@section('robots','noindex,nofollow')
@push('styles')<link rel="stylesheet" href="{{ asset('css/personal.css') }}?v={{ filemtime(public_path('css/personal.css')) }}">@endpush
@section('content')
<div class="marketplace-container pe-wrap"><nav class="pe-nav" aria-label="Personal workspace"><a href="{{ route('personal.index') }}" @if(request()->routeIs('personal.index')) aria-current="page" @endif>✦ For You</a><a href="{{ route('personal.desk') }}" @if(request()->routeIs('personal.desk')) aria-current="page" @endif>Application desk</a><a href="{{ route('features.public') }}">Explore everything ↗</a></nav>
@yield('personal_content')</div>
@endsection

@push('scripts')<script src="{{ asset('js/personal.js') }}?v={{ filemtime(public_path('js/personal.js')) }}" defer></script>@endpush
