@extends('layouts.app')

@section('title', 'Unlock to continue | SwiftKudi')

@section('content')
{{-- Shown instead of a listing's contact details once the member's free try for the month is used. --}}
<div class="marketplace-page">
    <div class="marketplace-container max-w-lg">
        <div class="marketplace-card p-6">
            <p class="marketplace-eyebrow">{{ $action === 'apply' ? 'Apply' : 'Contact' }}</p>
            <h1 class="text-xl font-semibold text-slate-950 dark:text-white">{{ \Illuminate\Support\Str::limit($title, 90) }}</h1>
            @include('partials.pass-unlock', ['action' => $action, 'verb' => $action === 'apply' ? 'Message this employer' : 'Contact this provider'])
            <a href="{{ url()->previous() }}" class="mt-4 block text-center text-sm text-slate-500 hover:underline">Go back</a>
        </div>
    </div>
</div>
@endsection
