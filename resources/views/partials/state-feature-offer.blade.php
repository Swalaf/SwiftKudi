{{-- On the provider's own profile editor: pay to be shown first in their state. --}}
@php($fees = \App\Services\EmployerEarnings::class)
@if($fees::stateFeaturePrice() > 0 && $profile->exists)
    <div class="marketplace-card p-5">
        @if($fees::isFeatured($profile))
            <h2 class="font-semibold"><span class="sk-featured"><i class="fas fa-star" aria-hidden="true"></i> Featured</span></h2>
            <p class="mt-2 text-sm text-slate-500">You're shown first in {{ $profile->region }} until {{ $profile->featured_until->format('j M') }}.</p>
        @elseif(!$profile->region)
            <h2 class="font-semibold">Get featured in your state</h2>
            <p class="mt-2 text-sm text-slate-500">Add your state above and save, then you can be shown first to clients there.</p>
        @elseif(!$profile->isPublic())
            <h2 class="font-semibold">Get featured in {{ $profile->region }}</h2>
            <p class="mt-2 text-sm text-slate-500">Finish your profile first, so clients who see you first can also contact you.</p>
        @else
            <h2 class="font-semibold">Get featured in {{ $profile->region }}</h2>
            <p class="mt-2 text-sm text-slate-500">Be the first profile clients see when they search for help in {{ $profile->region }}.</p>
            <form method="POST" action="{{ route('fees.start') }}" class="mt-3">
                @csrf
                <input type="hidden" name="fee_key" value="feature_state:{{ $profile->id }}">
                <input type="hidden" name="return" value="{{ url()->full() }}">
                <button type="submit" class="marketplace-btn marketplace-btn-primary w-full justify-center">
                    <i class="fas fa-star" aria-hidden="true"></i> Feature me · ₦{{ number_format($fees::stateFeaturePrice()) }} for {{ $fees::stateFeatureDays() }} days
                </button>
            </form>
            <p class="sk-free-hint">Pay once with Paystack. Nothing renews by itself.</p>
        @endif
    </div>
@endif
