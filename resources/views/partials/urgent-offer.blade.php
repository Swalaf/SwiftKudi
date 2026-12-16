{{-- On the owner's own job: mark it "Urgent hiring" (a paid tag that lists it first). --}}
@php($fees = \App\Services\EmployerEarnings::class)
@if($job->status === 'active' && $fees::urgentPrice() > 0)
    @if($fees::isUrgent($job))
        <p class="sk-free-hint"><span class="sk-urgent"><i class="fas fa-bolt" aria-hidden="true"></i> Urgent</span> until {{ $job->urgent_until->format('j M') }}</p>
    @else
        <form method="POST" action="{{ route('fees.start') }}" class="mt-2">
            @csrf
            <input type="hidden" name="fee_key" value="urgent:{{ $job->id }}">
            <input type="hidden" name="return" value="{{ url()->full() }}">
            <button type="submit" class="marketplace-btn marketplace-btn-secondary w-full justify-center">
                <i class="fas fa-bolt" aria-hidden="true"></i> Mark as Urgent hiring · ₦{{ number_format($fees::urgentPrice()) }}
            </button>
        </form>
        <p class="sk-free-hint">Listed first with an Urgent label for {{ $fees::urgentDays() }} days.</p>
    @endif
@endif
