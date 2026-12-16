{{-- Shown on "Post a job" once the free post for the month is used: buy one post, or the Business plan. --}}
@php($fees = \App\Services\EmployerEarnings::class)
<div class="sk-unlock" data-post-unlock>
    <p class="sk-unlock-note">You've used your free job post for {{ now()->format('F') }}.</p>
    <form method="POST" action="{{ route('fees.start') }}">
        @csrf
        <input type="hidden" name="fee_key" value="post_credit">
        <input type="hidden" name="return" value="{{ url()->full() }}">
        <button type="submit" class="marketplace-btn marketplace-btn-primary sk-unlock-btn">
            <span><i class="fas fa-lock-open" aria-hidden="true"></i> {{ $verb }}</span>
            <small>₦{{ number_format($fees::postPrice()) }} for one more post</small>
        </button>
    </form>
    @if($fees::businessPrice() > 0)
        <form method="POST" action="{{ route('fees.start') }}" class="mt-2">
            @csrf
            <input type="hidden" name="fee_key" value="business">
            <input type="hidden" name="return" value="{{ url()->full() }}">
            <button type="submit" class="marketplace-btn marketplace-btn-secondary sk-unlock-btn">
                <span>Hiring often? Business plan</span>
                <small>{{ $fees::businessPosts() }} posts + every applicant's phone and email · ₦{{ number_format($fees::businessPrice()) }} for {{ $fees::businessDays() }} days</small>
            </button>
        </form>
    @endif
    <ul class="sk-unlock-value">
        <li>Your post reaches members looking for work across Nigeria</li>
        <li>Pay once with Paystack. Nothing renews by itself</li>
    </ul>
</div>
