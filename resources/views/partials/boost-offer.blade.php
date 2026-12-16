@php
    $boostPackages = \App\Models\BoostPackage::where('is_active', true)->orderBy('position')->get();
    $activeBoost = \App\Models\UserBoost::where('target_type', $type)->where('target_id', $id)->where('is_active', true)->where('expires_at', '>', now())->latest('expires_at')->first();
@endphp
@if($boostPackages->isNotEmpty())
    <div class="mt-5 rounded-xl border border-indigo-500/30 bg-indigo-500/10 p-4">
        @if($activeBoost)
            <p class="text-sm font-semibold text-indigo-200"><i class="fas fa-bolt mr-1" aria-hidden="true"></i> Boosted until {{ $activeBoost->expires_at->format('j M, g:ia') }}</p>
            <p class="mt-1 text-xs text-gray-400">It appears at the top of searches and feeds, marked Featured.</p>
        @elseif($freeBoost = \App\Http\Controllers\BoostController::freeFirstBoostPackage(auth()->user()))
            <p class="text-sm font-semibold text-white">🎁 Your first Boost is free</p>
            <p class="mt-1 text-xs text-gray-400">Launch offer: show this at the top of searches and feeds for {{ $freeBoost->duration_days }} days, marked Featured. No payment.</p>
            <form method="POST" action="{{ route('boost.activate') }}" class="mt-3">
                @csrf
                <input type="hidden" name="target_type" value="{{ $type }}">
                <input type="hidden" name="target_id" value="{{ $id }}">
                <input type="hidden" name="package_id" value="{{ $freeBoost->id }}">
                <button type="submit" class="marketplace-btn-primary w-full">Boost free for {{ $freeBoost->duration_days }} days</button>
            </form>
        @else
            <p class="text-sm font-semibold text-white">Get seen first</p>
            <p class="mt-1 text-xs text-gray-400">Boosted listings show at the top of searches and feeds, marked Featured. {{ \App\Services\PlatformFeePayments::only() ? 'Pay once through Paystack; no subscription.' : 'Paid from your wallet; no subscription.' }}</p>
            <form method="POST" action="{{ route('boost.activate') }}" class="mt-3 space-y-2">
                @csrf
                <input type="hidden" name="target_type" value="{{ $type }}">
                <input type="hidden" name="target_id" value="{{ $id }}">
                <label class="sr-only" for="boost-package-{{ $type }}-{{ $id }}">Boost length</label>
                <select id="boost-package-{{ $type }}-{{ $id }}" name="package_id" class="marketplace-input w-full">
                    @foreach($boostPackages as $package)
                        <option value="{{ $package->id }}">{{ $package->duration_days }} days · ₦{{ number_format((float) $package->price) }}</option>
                    @endforeach
                </select>
                <button type="submit" class="marketplace-btn-primary w-full">Boost from ₦{{ number_format((float) $boostPackages->min('price')) }}</button>
            </form>
        @endif
    </div>
@endif
