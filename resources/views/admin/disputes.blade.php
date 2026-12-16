@extends('layouts.admin')

@section('title', 'Disputes')

@section('content')
<div class="py-6">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Disputes</h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Money stays in escrow until you decide. Read both sides in the contract and messages, then pay the freelancer or refund the client.</p>
            </div>
            <div class="flex gap-2 text-sm">
                <a href="{{ route('admin.disputes') }}" class="rounded-lg px-3 py-1.5 {{ $status === 'open' ? 'bg-indigo-600 text-white' : 'border border-gray-300 dark:border-dark-600' }}">Open</a>
                <a href="{{ route('admin.disputes', ['status' => 'settled']) }}" class="rounded-lg px-3 py-1.5 {{ $status === 'settled' ? 'bg-indigo-600 text-white' : 'border border-gray-300 dark:border-dark-600' }}">Settled</a>
            </div>
        </div>

        @if(session('success'))<div class="mb-4 rounded-lg border border-green-500/30 bg-green-500/10 p-4 text-sm text-green-700 dark:text-green-300">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="mb-4 rounded-lg border border-red-500/30 bg-red-500/10 p-4 text-sm text-red-700 dark:text-red-300">{{ $errors->first() }}</div>@endif

        <div class="space-y-4">
            @forelse($milestones as $milestone)
                @php $contract = $milestone->contract; @endphp
                <article class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-dark-700 dark:bg-dark-900">
                    <div class="flex flex-col gap-2 sm:flex-row sm:justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-indigo-500">{{ $contract->contract_no }} · disputed {{ optional($milestone->disputed_at)->diffForHumans() }}</p>
                            <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ $milestone->title }}</h2>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Client: {{ $contract->client->name ?? '—' }} · Freelancer: {{ $contract->freelancer->name ?? '—' }} · Opened by {{ (int) $milestone->disputed_by === (int) $contract->client_id ? 'client' : 'freelancer' }}</p>
                        </div>
                        <p class="text-xl font-bold text-gray-900 dark:text-gray-100">₦{{ number_format((float) $milestone->amount, 2) }}</p>
                    </div>
                    <p class="mt-3 whitespace-pre-line rounded-lg bg-gray-50 p-3 text-sm text-gray-700 dark:bg-dark-800 dark:text-gray-300">{{ $milestone->dispute_reason }}</p>
                    @if($milestone->submission_message)<p class="mt-2 text-sm text-gray-500 dark:text-gray-400"><strong>Latest submission:</strong> {{ \Illuminate\Support\Str::limit($milestone->submission_message, 300) }}</p>@endif
                    @if($milestone->status === 'disputed')
                        <form method="POST" action="{{ route('admin.disputes.resolve', $milestone) }}" class="mt-4 grid gap-3 sm:grid-cols-[1fr_auto_auto]">
                            @csrf
                            <input name="note" required minlength="10" placeholder="Reason for your decision (both sides will see it)" class="rounded-lg border-gray-300 dark:border-dark-600 dark:bg-dark-800 dark:text-gray-100">
                            <button name="decision" value="release" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white" onclick="return confirm('Pay the freelancer (less commission)?')">Pay freelancer</button>
                            <button name="decision" value="refund" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white" onclick="return confirm('Refund the client in full?')">Refund client</button>
                        </form>
                    @else
                        <p class="mt-3 text-sm text-gray-600 dark:text-gray-300"><strong>Outcome:</strong> {{ str_replace('_', ' ', $milestone->status) }}. {{ $milestone->resolution_note }}</p>
                    @endif
                    <a href="{{ route('contracts.show', $contract) }}" class="mt-3 inline-block text-sm font-semibold text-indigo-600 dark:text-indigo-300">Open contract ↗</a>
                </article>
            @empty
                <p class="rounded-2xl border border-gray-200 bg-white p-8 text-center text-sm text-gray-500 dark:border-dark-700 dark:bg-dark-900">No {{ $status }} disputes.</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $milestones->links() }}</div>
    </div>
</div>
@endsection
