{{-- Shown in place of an action button once the member's free try for the month is used.
     One tap pays for a short Pass via Paystack and brings them straight back to this page.
     $action: apply | contact | post_job   $verb: what the button would have done, e.g. "Apply to this job" --}}
@php
    $pass = app(\App\Services\SwiftKudiPass::class);
    $offer = $pass->quickOffer();
    $freeUsed = [
        'apply' => 'your free application',
        'contact' => 'your free new conversation',
        'post_job' => 'your free job post',
    ][$action] ?? 'your free try';
    $newThisWeek = $action === 'apply'
        ? \Illuminate\Support\Facades\Cache::remember('pass-unlock.new-this-week', 600, fn () => \App\Models\Job::discoverable()->where('created_at', '>=', now()->subDays(7))->count())
        : 0;
@endphp
@if($offer)
<div class="sk-unlock" data-pass-unlock="{{ $action }}">
    <p class="sk-unlock-note">You've used {{ $freeUsed }} for {{ now()->format('F') }}.</p>
    <form method="POST" action="{{ route('pass.purchase') }}">
        @csrf
        <input type="hidden" name="plan" value="{{ $offer['plan'] }}">
        <input type="hidden" name="return" value="{{ url()->full() }}">
        <button type="submit" class="marketplace-btn marketplace-btn-primary sk-unlock-btn">
            <span><i class="fas fa-lock-open" aria-hidden="true"></i> {{ $verb }}</span>
            <small>Unlock {{ $offer['days'] }} days for ₦{{ number_format($offer['naira']) }}</small>
        </button>
    </form>
    <ul class="sk-unlock-value">
        @if($newThisWeek > 0)<li><strong>{{ number_format($newThisWeek) }}</strong> new jobs and gigs were added this week</li>@endif
        <li>Unlimited applications{{ \App\Services\EmployerEarnings::postPrice() > 0 ? ' and new conversations' : ', new conversations and job posts' }} for {{ $offer['days'] }} days</li>
        <li>Pay once with Paystack. No subscription, nothing renews by itself</li>
    </ul>
</div>
@endif
