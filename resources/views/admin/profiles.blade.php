@extends('layouts.admin')
@section('title', 'Member profiles')
@section('content')
<div class="py-6">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Member profiles</h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Freelancers and artisans clients can find. Hide a profile that breaks the rules; the member keeps their account.</p>
            </div>
            <form method="GET" class="flex gap-2">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Name, email or title" class="rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-dark-600 dark:bg-dark-800">
                <input type="hidden" name="kind" value="{{ $kind }}"><button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Search</button>
            </form>
        </div>
        <div class="mb-4 flex gap-2 text-sm">
            @foreach(['' => 'All', 'professional' => 'Professionals', 'artisan' => 'Artisans'] as $key => $label)
                <a href="{{ route('admin.profiles', array_filter(['kind' => $key, 'q' => request('q')])) }}" class="rounded-lg px-3 py-1.5 {{ (string) $kind === $key ? 'bg-indigo-600 text-white' : 'border border-gray-300 dark:border-dark-600' }}">{{ $label }}</a>
            @endforeach
        </div>
        @if(session('success'))<div class="mb-4 rounded-lg border border-green-500/30 bg-green-500/10 p-4 text-sm text-green-700 dark:text-green-300">{{ session('success') }}</div>@endif
        <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-dark-700 dark:bg-dark-900">
            <table class="min-w-full text-sm">
                <thead class="text-left text-xs uppercase text-gray-500"><tr><th class="p-3">Member</th><th class="p-3">Type</th><th class="p-3">Location</th><th class="p-3">Profile</th><th class="p-3">Views</th><th class="p-3"></th></tr></thead>
                <tbody class="divide-y divide-gray-100 dark:divide-dark-700">
                    @forelse($profiles as $profile)
                        @php
                            $gaps = array_keys(array_filter(['photo' => !$profile->user->photoUrl(), 'bio' => !$profile->bio, 'skills' => empty($profile->skills), 'rate' => !$profile->rateLabel(), 'location' => !$profile->place()]));
                        @endphp
                        <tr class="{{ $profile->hidden_at ? 'opacity-60' : '' }}">
                            <td class="p-3"><div class="flex items-center gap-3">@include('partials.avatar', ['user' => $profile->user, 'class' => 'h-10 w-10 rounded-full'])<div><a class="font-semibold hover:underline" href="{{ route('freelancers.show', $profile->slug ?: 'x') }}" target="_blank">{{ $profile->user->name }}</a> @include('partials.verified-badge', ['user' => $profile->user])<div class="text-xs text-gray-500">{{ $profile->professional_title ?: 'No title' }} · {{ $profile->user->email }}</div></div></div></td>
                            <td class="p-3">{{ ucfirst($profile->provider_kind ?: 'professional') }}</td>
                            <td class="p-3">{{ $profile->place() ?: '—' }}</td>
                            <td class="p-3">@if($profile->isPublic())<span class="font-semibold text-emerald-600 dark:text-emerald-400">Public</span>@else<span class="font-semibold text-amber-600 dark:text-amber-400">Not public</span>@endif @if($gaps)<div class="text-xs text-gray-500">Missing {{ implode(', ', $gaps) }}</div>@endif @if($profile->hidden_at)<div class="text-xs text-red-500">Hidden {{ $profile->hidden_at->diffForHumans() }}</div>@endif</td>
                            <td class="p-3">{{ number_format((int) $profile->profile_views) }}</td>
                            <td class="p-3 text-right"><form method="POST" action="{{ route('admin.profiles.toggle', $profile) }}" onsubmit="return {{ $profile->hidden_at ? 'true' : "confirm('Hide this profile from listings and search?')" }}">@csrf<button class="rounded-lg border px-3 py-1.5 text-xs font-semibold {{ $profile->hidden_at ? 'border-emerald-500 text-emerald-600' : 'border-red-400 text-red-500' }}">{{ $profile->hidden_at ? 'Show again' : 'Hide' }}</button></form></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-6 text-center text-gray-500">No profiles yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $profiles->links() }}</div>
    </div>
</div>
@endsection
