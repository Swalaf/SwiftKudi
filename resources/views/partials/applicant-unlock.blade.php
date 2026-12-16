{{-- Above the employer's proposals: unlock every applicant's contacts for this job, or take the Business plan. --}}
@php
    $fees = \App\Services\EmployerEarnings::class;
    $count = $job->applications->where('status', '!=', 'withdrawn')->count();
    $hidden = $fees::applicantUnlockPrice() > 0 && !$job->applicants_unlocked_at && !$fees::isBusiness($job->user) ? max(0, $count - $fees::applicantFreeContacts()) : 0;
@endphp
@if($hidden > 0)
    <div class="sk-unlock">
        <p class="sk-unlock-note">You can see the first {{ $fees::applicantFreeContacts() }} applicants' phone and email. {{ $hidden }} more {{ $hidden === 1 ? 'is' : 'are' }} hidden.</p>
        <form method="POST" action="{{ route('fees.start') }}">
            @csrf
            <input type="hidden" name="fee_key" value="applicants:{{ $job->id }}">
            <input type="hidden" name="return" value="{{ route('jobs.show', $job) }}#proposals">
            <button type="submit" class="marketplace-btn marketplace-btn-primary sk-unlock-btn">
                <span><i class="fas fa-lock-open" aria-hidden="true"></i> Show every applicant's contacts</span>
                <small>₦{{ number_format($fees::applicantUnlockPrice()) }} for this job</small>
            </button>
        </form>
        @if($fees::businessPrice() > 0)
            <p class="sk-free-hint">Hiring often? The <a class="underline" href="{{ route('business.show') }}">Business plan</a> shows every applicant on all your jobs.</p>
        @endif
    </div>
@endif
