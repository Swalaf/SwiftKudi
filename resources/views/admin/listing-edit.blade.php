@extends('layouts.admin')

@section('title', 'Edit listing')

@section('content')
@php
    $visible = $listing instanceof \App\Models\DigitalProduct ? (bool) $listing->is_active : $listing->status === 'active';
    $publicUrl = match ($kind) { 'job' => route('jobs.show', $listing), 'service' => route('professional-services.show', $listing), default => route('digital-products.show', $listing) };
@endphp
<div class="py-6">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-indigo-500">{{ ucfirst($kind) }} #{{ $listing->id }} · {{ $listing->is_external ? 'Crawled from '.($listing->source_name ?: 'a partner') : 'Posted by a member' }}</p>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Edit listing</h1>
            </div>
            <a href="{{ $publicUrl }}" target="_blank" class="text-sm font-semibold text-indigo-600 dark:text-indigo-300">View on site ↗</a>
        </div>

        @if(session('success'))<div class="mb-4 rounded-lg border border-green-500/30 bg-green-500/10 p-4 text-sm text-green-700 dark:text-green-300">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="mb-4 rounded-lg border border-red-500/30 bg-red-500/10 p-4 text-sm text-red-700 dark:text-red-300">{{ $errors->first() }}</div>@endif

        <form method="POST" action="{{ route('admin.listings.update', [$kind, $listing->id]) }}" class="space-y-4 rounded-2xl border border-gray-200 bg-white p-6 dark:border-dark-700 dark:bg-dark-900">
            @csrf
            @method('PUT')
            <label class="block"><span class="font-semibold text-gray-900 dark:text-gray-100">Title</span>
                <input name="title" value="{{ old('title', $listing->title) }}" class="mt-1 w-full rounded-lg border-gray-300 dark:border-dark-600 dark:bg-dark-800 dark:text-gray-100"></label>
            <label class="block"><span class="font-semibold text-gray-900 dark:text-gray-100">Description</span>
                <textarea name="description" rows="10" class="mt-1 w-full rounded-lg border-gray-300 dark:border-dark-600 dark:bg-dark-800 dark:text-gray-100">{{ old('description', $listing->description) }}</textarea></label>
            <fieldset class="rounded-xl border border-gray-200 p-4 dark:border-dark-700">
                <legend class="px-1 font-semibold text-gray-900 dark:text-gray-100">Direct contact</legend>
                <p class="text-sm text-gray-500 dark:text-gray-400">Crawled listings appear only when at least one is filled in. Members reach the poster from SwiftKudi.</p>
                <div class="mt-3 grid gap-3 sm:grid-cols-3">
                    <input name="contact_email" placeholder="Email" value="{{ old('contact_email', $meta['contact_email'] ?? '') }}" class="rounded-lg border-gray-300 dark:border-dark-600 dark:bg-dark-800 dark:text-gray-100">
                    <input name="contact_phone" placeholder="Phone" value="{{ old('contact_phone', $meta['contact_phone'] ?? '') }}" class="rounded-lg border-gray-300 dark:border-dark-600 dark:bg-dark-800 dark:text-gray-100">
                    <input name="contact_whatsapp" placeholder="WhatsApp" value="{{ old('contact_whatsapp', $meta['contact_whatsapp'] ?? '') }}" class="rounded-lg border-gray-300 dark:border-dark-600 dark:bg-dark-800 dark:text-gray-100">
                </div>
            </fieldset>
            <label class="block"><span class="font-semibold text-gray-900 dark:text-gray-100">Visibility</span>
                <select name="visible" class="mt-1 w-full rounded-lg border-gray-300 dark:border-dark-600 dark:bg-dark-800 dark:text-gray-100">
                    <option value="1" {{ $visible ? 'selected' : '' }}>Visible on the site</option>
                    <option value="0" {{ $visible ? '' : 'selected' }}>Hidden</option>
                </select></label>
            <button class="rounded-lg bg-indigo-600 px-5 py-2.5 font-semibold text-white hover:bg-indigo-700">Save listing</button>
        </form>
    </div>
</div>
@endsection
