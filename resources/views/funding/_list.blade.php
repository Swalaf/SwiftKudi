<ul class="sk-fund-list">
    @foreach($funding as $item)
        @php $days = now()->startOfDay()->diffInDays(\Illuminate\Support\Carbon::parse($item['deadline']), false); @endphp
        <li class="marketplace-card sk-fund-card">
            <div class="sk-fund-tags">
                <span class="sk-tag">{{ $types[$item['type']]['label'] }}</span>
                <span class="sk-tag sk-tag-soft">{{ $audiences[$item['audience']]['label'] }}</span>
                @if($item['fully_funded'])<span class="sk-tag sk-tag-good">Fully funded</span>@endif
                @if(!empty($item['region']))<span class="sk-tag sk-tag-soft"><i class="fas fa-earth-africa" aria-hidden="true"></i> {{ $regions[$item['region']] }}</span>@endif
            </div>
            <h2><a href="{{ route('funding.show', [$item['id'], $item['slug']]) }}">{{ $item['title'] }}</a></h2>
            <p>{{ \Illuminate\Support\Str::limit($item['summary'], 170) }}</p>
            <p class="sk-fund-meta">
                <span class="{{ $days <= 7 ? 'sk-soon' : '' }}"><i class="far fa-clock" aria-hidden="true"></i> Deadline {{ \Illuminate\Support\Carbon::parse($item['deadline'])->format('j M Y') }} ({{ $days === 0 ? 'today' : ($days === 1 ? 'tomorrow' : $days.' days left') }})</span>
                @if($item['amount'])<span><i class="fas fa-coins" aria-hidden="true"></i> {{ $item['amount'] }}</span>@endif
            </p>
            @include('partials.share-card', ['shareTitle' => $item['title'], 'shareUrl' => route('funding.show', [$item['id'], $item['slug']])])
        </li>
        @if($loop->iteration % 6 === 0 && !$loop->last)@include('partials.promo-banner', ['as' => 'li', 'promoIndex' => intdiv($loop->iteration, 6) - 1])@endif
    @endforeach
</ul>
