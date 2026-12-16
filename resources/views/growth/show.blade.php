@extends('layouts.app')

@section('title', $growthListing->title . ' - Growth Marketplace')

@section('content')
<div class="py-4 lg:py-8">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-6">
            <a href="{{ route('growth.index') }}" class="inline-flex items-center text-indigo-400 hover:text-indigo-300 text-sm">
                <i class="fas fa-arrow-left mr-2"></i> Back to Marketplace
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2">
                <div class="bg-dark-900 rounded-2xl shadow-lg border border-dark-700 p-4 lg:p-6">
                    <span class="px-3 py-1 text-xs rounded-full mb-4 inline-block font-medium
                        @switch($growthListing->type)
                            @case('backlinks') bg-blue-500/20 text-blue-400 @break
                            @case('influencer') bg-pink-500/20 text-pink-400 @break
                            @case('newsletter') bg-purple-500/20 text-purple-400 @break
                            @case('leads') bg-green-500/20 text-green-400 @break
                            @default bg-gray-500/20 text-gray-400 @break
                        @endswitch">
                        <i class="fas 
                            @switch($growthListing->type)
                                @case('backlinks') fa-link @break
                                @case('influencer') fa-user-check @break
                                @case('newsletter') fa-envelope @break
                                @case('leads') fa-users @break
                                @default fa-tag @break
                            @endswitch mr-1"></i>
                        {{ ucfirst($growthListing->type) }}
                    </span>

                    <h1 class="text-xl lg:text-2xl font-bold text-white mb-4">{{ $growthListing->title }}</h1>
@include('partials.share-buttons', ['shareTitle' => $growthListing->title])
                    @include('partials.promo-description', ['text' => $growthListing->description, 'class' => 'text-gray-400 mb-6 text-sm lg:text-base whitespace-pre-line', 'tag' => 'p'])

                    @if($growthListing->specs)
                        @php
                            $specs = is_string($growthListing->specs)
                                ? json_decode($growthListing->specs, true)
                                : $growthListing->specs;
                        @endphp

                        @if(is_array($specs) && count($specs) > 0)
                            <div class="mb-6">
                                <h3 class="font-semibold text-white mb-3">Specifications</h3>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    @foreach($specs as $key => $value)
                                        <div class="p-3 lg:p-4 bg-dark-800 rounded-xl">
                                            <div class="text-xs text-gray-500 mb-1">
                                                {{ ucwords(str_replace('_', ' ', $key)) }}
                                            </div>

                                            <div class="font-medium text-white text-sm lg:text-base">
                                                {{ is_array($value) ? json_encode($value) : $value }}
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endif

                    <!-- Seller Info -->
                    <div class="border-t border-dark-700 pt-6 mt-6">
                        <h3 class="font-semibold text-white mb-3">Seller Information</h3>

                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-full bg-indigo-600 flex items-center justify-center text-white font-bold">
                                {{ strtoupper(substr($growthListing->seller->name ?? 'U', 0, 2)) }}
                            </div>

                            <div>
                                <p class="font-medium text-white">
                                    {{ $growthListing->seller->name ?? 'Unknown' }}
                                </p>

                                <p class="text-sm text-gray-400">
                                    Member since {{ $growthListing->seller && $growthListing->seller->created_at ? $growthListing->seller->created_at->format('M Y') : 'N/A' }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <div class="bg-dark-900 rounded-2xl shadow-lg border border-dark-700 p-4 lg:p-6 sticky top-20">
                    <div class="text-center mb-6">
                        <div class="text-3xl lg:text-4xl font-bold text-green-400 mb-1">
                            {{ $growthListing->formatMoney($growthListing->price, 2) }}
                        </div>

                        <div class="flex items-center justify-center gap-2 text-sm text-gray-400">
                            <i class="fas fa-clock"></i>
                            <span>{{ $growthListing->delivery_days }} days delivery</span>
                        </div>
                    </div>

                    @if($growthListing->is_external)
                        <div class="mb-4 rounded-lg border border-indigo-500/30 bg-indigo-500/10 p-3 text-sm text-gray-300"><strong class="text-white">{{ $growthListing->origin_label }}</strong><br>Provided by {{ $growthListing->source_name ?: $growthListing->external_provider_name ?: 'an external provider' }}.</div>
                        @if($growthListing->affiliate_disclosure)<p class="mb-3 text-xs text-amber-300">SwiftKudi may receive a commission if you continue.</p>@endif
                        <a href="{{ route('marketplace.outbound', ['type' => 'growth', 'listing' => $growthListing->id]) }}" target="_blank" rel="nofollow sponsored" class="flex w-full items-center justify-center rounded-xl bg-indigo-600 py-3 font-semibold text-white">{{ auth()->check() || $growthListing->affiliate_url ? 'Continue to provider' : 'Log in to connect' }}</a>
                    @elseif($growthListing->status === 'active')
                        @if(\App\Services\PlatformFeePayments::only()) @include('payments.direct-notice',['kind'=>'growth','record'=>$growthListing]) @else
                        <button onclick="createOrder()" class="w-full bg-indigo-600 text-white py-3 rounded-xl font-semibold hover:bg-indigo-700 transition-all shadow-lg shadow-green-500/30">
                            <i class="fas fa-shopping-cart mr-2"></i> Order Now
                        </button>
                        @endif
                    @else
                        <div class="w-full bg-dark-800 text-gray-400 py-3 rounded-xl text-center">
                            <i class="fas fa-ban mr-2"></i> Not Available
                        </div>
                    @endif

                    @if(!$growthListing->is_external)
                    @auth
                        <button onclick="showContactModal()" class="mt-3 w-full py-3 border-2 border-indigo-500/30 text-indigo-400 font-medium rounded-xl flex items-center justify-center gap-2 hover:bg-indigo-500/10 transition-colors">
                            <i class="fas fa-comment-dots"></i>
                            Contact Seller
                        </button>

                        @if(auth()->id() !== $growthListing->user_id)
                            <a href="{{ route('chat.open', ['type' => 'growth_service', 'referenceId' => $growthListing->id, 'participantId' => $growthListing->user_id]) }}" class="mt-3 w-full py-3 border-2 border-purple-500/30 text-purple-400 font-medium rounded-xl flex items-center justify-center gap-2 hover:bg-purple-500/10 transition-colors">
                                <i class="fas fa-comments"></i>
                                Open Chat
                            </a>
                        @else
                            <a href="{{ route('chat.index') }}" class="mt-3 w-full py-3 border-2 border-purple-500/30 text-purple-400 font-medium rounded-xl flex items-center justify-center gap-2 hover:bg-purple-500/10 transition-colors">
                                <i class="fas fa-comments"></i>
                                Open Messages
                            </a>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="mt-3 w-full py-3 border-2 border-indigo-500/30 text-indigo-400 font-medium rounded-xl flex items-center justify-center gap-2 hover:bg-indigo-500/10 transition-colors">
                            <i class="fas fa-sign-in-alt"></i>
                            Login to Contact
                        </a>
                    @endauth
                    @endif

                    @if(!$growthListing->is_external)<div class="mt-6 pt-6 border-t border-dark-700">
                        <div class="flex items-center gap-2 text-sm text-gray-400 mb-3">
                            <i class="fas fa-shield-alt text-green-400"></i>
                            <span>{{ \App\Services\PlatformFeePayments::only() ? 'Payment agreed directly with provider' : 'Payment via escrow' }}</span>
                        </div>

                        <div class="flex items-center gap-2 text-sm text-gray-400">
                            <i class="fas fa-undo text-blue-400"></i>
                            <span>Money-back guarantee</span>
                        </div>
                    </div>@endif
                </div>
            </div>
        </div>
    </div>
</div>

@auth
<div id="contact-modal" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center z-50 p-4">
    <div class="bg-dark-900 rounded-3xl max-w-lg w-full max-h-[90vh] overflow-y-auto shadow-2xl border border-dark-700">
        <div class="bg-indigo-600 p-6 rounded-t-3xl">
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-bold text-white">Contact Seller</h2>

                <button onclick="hideContactModal()" class="text-white/80 hover:text-white transition-colors">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>

            <p class="text-indigo-200 mt-1">
                Send a message to {{ $growthListing->seller->name ?? 'the seller' }}
            </p>
        </div>

        <form id="contact-form" class="p-6 space-y-6">
            @csrf

            <input type="hidden" name="recipient_id" value="{{ $growthListing->user_id }}">
            <input type="hidden" name="listing_id" value="{{ $growthListing->id }}">

            <div>
                <label class="block text-sm font-semibold text-gray-300 mb-2">Subject</label>
                <input type="text" name="subject"
                       class="w-full px-4 py-3 bg-dark-800 border border-dark-600 rounded-xl text-white focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                       placeholder="What's this about?" required>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-300 mb-2">Message</label>
                <textarea name="message" rows="5"
                          class="w-full px-4 py-3 bg-dark-800 border border-dark-600 rounded-xl text-white focus:ring-2 focus:ring-indigo-500 focus:border-transparent resize-none"
                          placeholder="Write your message here..." required></textarea>
            </div>

            <div class="flex gap-3">
                <button type="button" onclick="hideContactModal()"
                        class="flex-1 py-3 bg-dark-700 text-gray-300 rounded-xl font-medium hover:bg-dark-600 transition-colors">
                    Cancel
                </button>

                <button type="submit"
                        class="flex-1 py-3 bg-indigo-600 text-white rounded-xl font-bold hover:bg-indigo-700 transition-all shadow-lg shadow-indigo-500/30">
                    <i class="fas fa-paper-plane mr-2"></i>Send
                </button>
            </div>
        </form>
    </div>
</div>
@endauth

<div
    id="growth-show-config"
    data-order-url="{{ route('growth.order', $growthListing->id) }}"
    data-contact-url="{{ route('growth.contact') }}"
></div>

<script>
const growthConfig = document.getElementById('growth-show-config');
const growthOrderUrl = growthConfig?.dataset?.orderUrl || '';
const growthContactUrl = growthConfig?.dataset?.contactUrl || '';
const canContactSeller = !!document.getElementById('contact-modal');

async function createOrder() {
    const form = document.querySelector('form');

    try {
        const response = await fetch(growthOrderUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });

        const data = await response.json();

        if (!data.success && data.redirect) {
            window.location.href = data.redirect;
            return;
        }

        if (data.success) {
            alert('Order placed successfully!');
            window.location.href = data.redirect;
        } else {
            if (data.message && data.message.toLowerCase().includes('insufficient')) {
                alert(data.message);
            } else {
                if ((response.status === 422 || data.errors || data.error_list) && window.SwiftkudiFormFeedback && form) {
                    window.SwiftkudiFormFeedback.showValidationErrors(form, data, {
                        boxId: 'growth-order-error-box',
                    });
                } else {
                    alert(data.message || 'Failed to place order');
                }
            }
        }
    } catch (err) {
        if (window.SwiftkudiFormFeedback && form) {
            window.SwiftkudiFormFeedback.showValidationErrors(form, {
                message: 'An error occurred while placing your order. Please try again.',
            }, {
                boxId: 'growth-order-error-box',
            });
        } else {
            alert('An error occurred. Please try again.');
        }
    }
}

function showContactModal() {
    const modal = document.getElementById('contact-modal');
    if (!modal) return;

    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function hideContactModal() {
    const modal = document.getElementById('contact-modal');
    if (!modal) return;

    modal.classList.add('hidden');
    document.body.style.overflow = '';
}

if (canContactSeller) {
    document.getElementById('contact-form')?.addEventListener('submit', function(e) {
        e.preventDefault();

        const form = this;
        const formData = new FormData(form);

        fetch(growthContactUrl, {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (!data.success && (data.errors || data.error_list) && window.SwiftkudiFormFeedback) {
                window.SwiftkudiFormFeedback.showValidationErrors(form, data, {
                    boxId: 'growth-contact-error-box',
                });
                return;
            }

            alert(data.message);

            if (data.success) {
                hideContactModal();
                document.getElementById('contact-form').reset();

                if (data.chat_url) {
                    window.location.href = data.chat_url;
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);

            if (window.SwiftkudiFormFeedback) {
                window.SwiftkudiFormFeedback.showValidationErrors(form, {
                    message: 'An error occurred while sending your message. Please try again.',
                }, {
                    boxId: 'growth-contact-error-box',
                });
            } else {
                alert('An error occurred. Please try again.');
            }
        });
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            hideContactModal();
        }
    });

    document.getElementById('contact-modal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            hideContactModal();
        }
    });
}
</script>
@endsection
