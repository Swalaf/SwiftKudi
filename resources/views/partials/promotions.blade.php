{{-- Owner-run promotions for one slot: always labelled Sponsored or Affiliate, clicks counted via /go. --}}
@php($promotions = \App\Models\Promotion::live($placement)->latest()->limit($limit ?? 2)->get())
@if($promotions->isNotEmpty())
    <div class="sk-promos" aria-label="{{ $placement === 'affiliate_page' ? 'Recommended' : 'Sponsored' }}">
        @foreach($promotions as $promotion)
            <a href="{{ route('promotions.go', $promotion) }}" target="_blank" rel="sponsored nofollow noopener" class="sk-promo">
                <span class="sk-sponsored">{{ $promotion->kind === 'affiliate' ? 'Recommended · we may earn a commission' : 'Sponsored' . ($promotion->sponsor_name ? ' by ' . $promotion->sponsor_name : '') }}</span>
                <strong>{{ $promotion->title }}</strong>
                @if($promotion->description)<span>{{ $promotion->description }}</span>@endif
            </a>
        @endforeach
    </div>
@endif
