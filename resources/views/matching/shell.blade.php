@extends('layouts.app')
@section('robots','noindex,nofollow')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/matching.css') }}?v={{ filemtime(public_path('css/matching.css')) }}">
<style>.mx-results,.mx-journey{color:var(--mx-ink)}.classic-matching-nav{display:flex;justify-content:space-between;align-items:center;gap:15px;padding:22px 0;border-bottom:1px solid var(--sf-line);font-size:12px}.classic-matching-nav a{color:var(--sf-green)}.mx-journey{padding-inline:0}.mx-results{padding-inline:0}html[data-theme=dark] .mx-results,html[data-theme=dark] .mx-guide{--mx-ink:#f6efff;--mx-muted:#c7b8d8;color:var(--mx-ink)}html[data-theme=dark] .mx-match-card,html[data-theme=dark] .mx-question-card{--mx-ink:#2e1944;--mx-muted:#82738d;color:#2e1944}</style>
@endpush
@section('content')
<div class="marketplace-container"><nav class="classic-matching-nav" aria-label="Matching navigation"><span>Find your next move</span><a href="{{ route('home') }}">Browse everything ↗</a></nav><div id="match-main">@yield('matching_content')</div></div>
@endsection
@push('scripts')<script src="{{ asset('js/matching.js') }}?v={{ filemtime(public_path('js/matching.js')) }}" defer></script>@endpush
