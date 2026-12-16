@extends('layouts.admin')
@section('title', 'Sponsored & affiliate')
@section('content')
<div class="py-6">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-bold text-gray-900">Sponsored & affiliate</h1>
        <p class="mt-1 text-sm text-gray-500">Sponsored cards are slots a business pays SwiftKudi for directly. Affiliate links earn a commission on purchases. Both are always labelled for members, and clicks are counted here.</p>

        <form method="POST" action="{{ route('admin.promotions.store') }}" class="ac-card mt-6 grid gap-3 p-5 sm:grid-cols-2">
            @csrf
            <label class="sm:col-span-2">Title<input name="title" maxlength="120" required value="{{ old('title') }}" class="mt-1 w-full rounded-lg" placeholder="e.g. Learn Excel in 2 weeks"></label>
            <label class="sm:col-span-2">Short description<input name="description" maxlength="300" value="{{ old('description') }}" class="mt-1 w-full rounded-lg"></label>
            <label class="sm:col-span-2">Link (https://…)<input name="url" type="url" required value="{{ old('url') }}" class="mt-1 w-full rounded-lg" placeholder="https://"></label>
            <label>Type<select name="kind" class="mt-1 w-full rounded-lg">@foreach(\App\Models\Promotion::KINDS as $key => $label)<option value="{{ $key }}" @selected(old('kind') === $key)>{{ $label }}</option>@endforeach</select></label>
            <label>Where it shows<select name="placement" class="mt-1 w-full rounded-lg">@foreach(\App\Models\Promotion::PLACEMENTS as $key => $label)<option value="{{ $key }}" @selected(old('placement') === $key)>{{ $label }}</option>@endforeach</select></label>
            <label>Sponsor name (sponsored only)<input name="sponsor_name" maxlength="120" value="{{ old('sponsor_name') }}" class="mt-1 w-full rounded-lg"></label>
            <span></span>
            <label>Starts (optional)<input name="starts_at" type="date" value="{{ old('starts_at') }}" class="mt-1 w-full rounded-lg"></label>
            <label>Ends (optional)<input name="ends_at" type="date" value="{{ old('ends_at') }}" class="mt-1 w-full rounded-lg"></label>
            @if($errors->any())<p class="sm:col-span-2 text-sm text-red-600">{{ $errors->first() }}</p>@endif
            <button class="sm:col-span-2 rounded-lg bg-indigo-600 px-4 py-2 font-semibold text-white">Add promotion</button>
        </form>

        <div class="mt-6 space-y-3">
            @forelse($promotions as $promotion)
                <article class="ac-card flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-xs uppercase tracking-wide text-gray-500">{{ $promotion->kind === 'affiliate' ? 'Affiliate' : 'Sponsored' }} · {{ \App\Models\Promotion::PLACEMENTS[$promotion->placement] ?? $promotion->placement }}{{ $promotion->sponsor_name ? ' · ' . $promotion->sponsor_name : '' }}</p>
                        <h2 class="font-semibold text-gray-900">{{ $promotion->title }}</h2>
                        <p class="text-sm text-gray-500">{{ number_format($promotion->clicks) }} {{ \Illuminate\Support\Str::plural('click', $promotion->clicks) }}{{ $promotion->ends_at ? ' · ends ' . $promotion->ends_at->format('j M Y') : '' }} · {{ $promotion->is_active ? 'Live' : 'Paused' }}</p>
                    </div>
                    <div class="flex gap-2">
                        <form method="POST" action="{{ route('admin.promotions.toggle', $promotion) }}">@csrf<button class="rounded-lg border px-3 py-1.5 text-sm">{{ $promotion->is_active ? 'Pause' : 'Resume' }}</button></form>
                        <form method="POST" action="{{ route('admin.promotions.destroy', $promotion) }}" onsubmit="return confirm('Remove this promotion?')">@csrf @method('DELETE')<button class="rounded-lg border px-3 py-1.5 text-sm text-red-600">Remove</button></form>
                    </div>
                </article>
            @empty
                <p class="ac-card p-6 text-center text-sm text-gray-500">No promotions yet. Add an affiliate link or a sponsor's card above.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $promotions->links() }}</div>
    </div>
</div>
@endsection
