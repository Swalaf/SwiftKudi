@extends('layouts.admin')
@section('title', 'Verifications')
@section('content')
<div class="py-6">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Verifications</h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Check that the photo ID and the selfie show the same person and the name matches the account. Images are deleted once you decide.</p>
            </div>
            <div class="flex gap-2 text-sm">
                @foreach(['pending' => 'To review', 'submitted' => 'Unpaid', 'verified' => 'Approved', 'rejected' => 'Rejected'] as $key => $label)
                    <a href="{{ route('admin.verifications', ['status' => $key]) }}" class="rounded-lg px-3 py-1.5 {{ $status === $key ? 'bg-indigo-600 text-white' : 'border border-gray-300 dark:border-dark-600' }}">{{ $label }}</a>
                @endforeach
            </div>
        </div>
        @if(session('success'))<div class="mb-4 rounded-lg border border-green-500/30 bg-green-500/10 p-4 text-sm text-green-700 dark:text-green-300">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="mb-4 rounded-lg border border-red-500/30 bg-red-500/10 p-4 text-sm text-red-700 dark:text-red-300">{{ $errors->first() }}</div>@endif
        <div class="space-y-4">
            @forelse($items as $item)
                <article class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-dark-700 dark:bg-dark-900">
                    <div class="flex flex-col gap-1 sm:flex-row sm:justify-between">
                        <div>
                            <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ $item->name }} @if(($item->kind ?? 'person') === 'employer')<span class="ml-1 rounded-full bg-indigo-600 px-2 py-0.5 text-xs text-white">Business: {{ $item->business_name }}</span>@endif</h2>
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $item->email }} · {{ $item->primary_trade ?: 'No trade set' }}{{ $item->city ? ' · ' . $item->city : '' }}{{ $item->state ? ', ' . $item->state : '' }}</p>
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $idTypes[$item->id_type] ?? $businessTypes[$item->id_type] ?? $item->id_type }} ending {{ \Illuminate\Support\Str::after((string) $item->id_number, '••••') }} · sent {{ \Illuminate\Support\Carbon::parse($item->created_at)->diffForHumans() }}</p>
                        </div>
                    </div>
                    @if($item->id_document_path)
                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            <a href="{{ route('admin.verifications.document', [$item->id, 'id']) }}" target="_blank"><img src="{{ route('admin.verifications.document', [$item->id, 'id']) }}" alt="{{ ($item->kind ?? 'person') === 'employer' ? 'Registration certificate' : 'ID photo' }}" class="h-48 w-full rounded-lg object-cover"></a>
                            <a href="{{ route('admin.verifications.document', [$item->id, 'selfie']) }}" target="_blank"><img src="{{ route('admin.verifications.document', [$item->id, 'selfie']) }}" alt="{{ ($item->kind ?? 'person') === 'employer' ? 'Owner ID' : 'Selfie with ID' }}" class="h-48 w-full rounded-lg object-cover"></a>
                        </div>
                    @endif
                    @if($item->status === 'pending')
                        <form method="POST" action="{{ route('admin.verifications.decide', $item->id) }}" class="mt-4 grid gap-3 sm:grid-cols-[1fr_auto_auto]">
                            @csrf
                            <input name="reason" placeholder="Reason if rejecting (the member sees this)" class="rounded-lg border-gray-300 dark:border-dark-600 dark:bg-dark-800 dark:text-gray-100">
                            <button name="decision" value="approve" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Approve</button>
                            <button name="decision" value="reject" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white">Reject</button>
                        </form>
                    @elseif($item->rejection_reason)
                        <p class="mt-3 text-sm text-gray-600 dark:text-gray-300">Reason: {{ $item->rejection_reason }}</p>
                    @endif
                </article>
            @empty
                <p class="rounded-2xl border border-gray-200 bg-white p-8 text-center text-sm text-gray-500 dark:border-dark-700 dark:bg-dark-900">Nothing here.</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $items->links() }}</div>
    </div>
</div>
@endsection
