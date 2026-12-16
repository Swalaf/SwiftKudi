@php
    $progress = app(\App\Services\MemberProgress::class);
    $steps = $progress->steps(auth()->user());
    $done = collect($steps)->where('done', true)->count();
    $ways = $progress->waysToEarn(auth()->user());
@endphp
<div class="skx-dash-grid">
    @if($done < count($steps))
        <section class="skx-panel" aria-labelledby="next-steps-heading">
            <div class="skx-panel-head">
                <h2 id="next-steps-heading">Get more from SwiftKudi</h2>
                <span class="skx-progress-label">{{ $done }} of {{ count($steps) }} done</span>
            </div>
            <div class="skx-progress" role="progressbar" aria-valuemin="0" aria-valuemax="{{ count($steps) }}" aria-valuenow="{{ $done }}"><span style="width: {{ round($done / count($steps) * 100) }}%"></span></div>
            <ol class="skx-steps">
                @foreach($steps as $step)
                    <li class="{{ $step['done'] ? 'is-done' : '' }}">
                        <i class="fas {{ $step['done'] ? 'fa-circle-check' : 'fa-circle' }}" aria-hidden="true"></i>
                        @if($step['done'])
                            <span><strong>{{ $step['label'] }}</strong><small>Done</small></span>
                        @else
                            <a href="{{ $step['url'] }}"><strong>{{ $step['label'] }}</strong><small>{{ $step['hint'] }}</small></a>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    <section class="skx-panel" aria-labelledby="ways-heading">
        <div class="skx-panel-head"><h2 id="ways-heading">Ways to earn</h2></div>
        <ul class="skx-ways">
            @foreach($ways as [$title, $text, $url, $icon])
                <li><a href="{{ $url }}"><i class="fas {{ $icon }}" aria-hidden="true"></i><span><strong>{{ $title }}</strong><small>{{ $text }}</small></span></a></li>
            @endforeach
        </ul>
        <p class="skx-note">Withdrawals start from ₦{{ number_format($progress->minimumWithdrawal()) }}. Any fee is shown before you confirm. Earnings depend on the work you complete; nothing here is guaranteed income.</p>
    </section>
</div>
