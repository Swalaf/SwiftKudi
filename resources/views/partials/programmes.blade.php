{{-- Big yearly programmes. $groups limits which ones are listed. --}}
@php($list = collect(config('programmes'))->filter(fn ($p) => in_array($p[1], $groups, true)))
<section class="mt-8" aria-labelledby="sk-programmes">
    <h2 id="sk-programmes" class="text-xl font-bold">Big programmes that open every year</h2>
    <p class="mt-1 text-sm text-slate-500">Dates change from year to year, so confirm them on the official page. Applying to these is done on the organiser's own website.</p>
    <ul class="sk-fund-list">
        @foreach($list as [$name, $group, $who, $what, $window, $url])
            <li class="marketplace-card sk-fund-card">
                <div class="sk-fund-tags"><span class="sk-tag sk-tag-soft"><i class="fas fa-earth-africa" aria-hidden="true"></i> {{ $who }}</span></div>
                <h3 class="font-semibold"><a href="{{ $url }}" target="_blank" rel="noopener">{{ $name }} <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i></a></h3>
                <p>{{ $what }}</p>
                <p class="sk-fund-meta"><span><i class="far fa-calendar" aria-hidden="true"></i> {{ $window }}</span></p>
            </li>
        @endforeach
    </ul>
</section>
