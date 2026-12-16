@extends('layouts.app')
@php
    $url = route('investors.show', [$investor->id, $investor->slug]);
    $where = trim(($investor->city ? $investor->city.', ' : '').($investor->country ?? ''));
    $org = array_filter(['@context' => 'https://schema.org', '@type' => 'Organization', 'name' => $investor->name, 'url' => $investor->website,
        'description' => $investor->description, 'foundingDate' => $investor->founded ? (string) $investor->founded : null,
        'address' => $where ? ['@type' => 'PostalAddress', 'addressLocality' => $investor->city, 'addressCountry' => $investor->country_code ?: $investor->country] : null,
        'sameAs' => array_values(array_filter([$investor->linkedin ? 'https://www.linkedin.com/company/'.$investor->linkedin : null, $investor->x_handle ? 'https://x.com/'.$investor->x_handle : null, 'https://www.wikidata.org/wiki/'.$investor->source_id]))]);
    $crumbs = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'SwiftKudi', 'item' => route('home')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Investors', 'item' => route('investors.index')],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $investor->name, 'item' => $url],
    ]];
@endphp
@section('title', $investor->name.' – '.$investor->type_label.($where ? ' in '.$where : '').' | SwiftKudi')
@section('meta_description', \Illuminate\Support\Str::limit($investor->name.' is a '.\Illuminate\Support\Str::lower($investor->type_label).' investor'.($where ? ' based in '.$where : '').'. '.($investor->description ? $investor->description.'. ' : '').'Website, location and how to approach them.', 158))
@section('canonical', $url)
@push('meta')
<script type="application/ld+json">{!! json_encode($org, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG) !!}</script>
<script type="application/ld+json">{!! json_encode($crumbs, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG) !!}</script>
@endpush
@section('content')
<article class="marketplace-page">
    <div class="marketplace-container max-w-3xl sk-guide sk-fund sk-inv">
        <a href="{{ route('investors.index', array_filter(['type' => $investor->type, 'country' => $investor->country_code])) }}" class="text-sm font-semibold">← {{ $investor->type_label }}{{ $investor->country ? ' in '.$investor->country : '' }}</a>
        <div class="sk-inv-head mt-3">
            <span class="sk-inv-mark sk-inv-mark-lg" aria-hidden="true">{{ mb_strtoupper(mb_substr($investor->name, 0, 1)) }}</span>
            <div>
                <h1 class="marketplace-title">{{ $investor->name }}</h1>
                <p class="sk-fund-tags"><span class="sk-tag">{{ $investor->type_label }}</span></p>
@include('partials.share-buttons', ['shareTitle' => $investor->name])
            </div>
        </div>

        @if($investor->description)<p class="mt-4">{{ $investor->description }}.</p>@endif
        @include('partials.promo-banner')

        <dl class="sk-fund-facts marketplace-card">
            <div><dt>Based in</dt><dd>{{ $where ?: 'Not listed' }}</dd></div>
            <div><dt>Founded</dt><dd>{{ $investor->founded ?: 'Not listed' }}</dd></div>
            <div><dt>Type</dt><dd>{{ $investor->type_label }}</dd></div>
        </dl>

        @if($investor->website || $investor->linkedin || $investor->x_handle)
            <div class="sk-inv-links">
                @auth
                    @if($investor->website)<a class="marketplace-btn-primary" href="{{ $investor->website }}" rel="nofollow noopener" target="_blank"><i class="fas fa-globe" aria-hidden="true"></i> Visit {{ $investor->website_host }}</a>@endif
                    @if($investor->linkedin)<a class="marketplace-btn-secondary" href="https://www.linkedin.com/company/{{ $investor->linkedin }}" rel="nofollow noopener" target="_blank"><i class="fab fa-linkedin" aria-hidden="true"></i> LinkedIn</a>@endif
                    @if($investor->x_handle)<a class="marketplace-btn-secondary" href="https://x.com/{{ $investor->x_handle }}" rel="nofollow noopener" target="_blank"><svg viewBox="0 0 24 24" width="1em" height="1em" fill="currentColor" aria-hidden="true" style="display:inline-block;vertical-align:-0.125em"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg> X</a>@endif
                @else
                    <a class="marketplace-btn-primary" href="{{ \App\Support\SignupIntent::url('register') }}">Sign up free to get their website and social links</a>
                @endauth
            </div>
        @endif

        <section class="mt-7">
            <h2>How to approach {{ $investor->name }}</h2>
            <ol class="sk-fund-steps">
                <li>Read their website: which sectors, stages and countries they invest in, and the usual cheque size. Only pitch if you fit.</li>
                <li>Look for their own "submit your pitch" or contact page. A warm introduction from a founder they backed works even better.</li>
                <li>Send a short email: one line on what you do, your traction in numbers, how much you are raising and a 10-slide deck.</li>
                <li>Follow up once after about two weeks. Keep building meanwhile; progress is the best follow-up.</li>
            </ol>
        </section>

        <p class="sk-fund-safety"><i class="fas fa-shield-halved" aria-hidden="true"></i> Real investors never charge founders a fee to review a pitch. Check that any email really comes from {{ $investor->website_host ?: 'the firm' }}.</p>

        @if($similar->isNotEmpty())
            <section class="mt-10">
                <h2>Similar investors</h2>
                <ul>@foreach($similar as $other)<li><a href="{{ route('investors.show', [$other->id, $other->slug]) }}">{{ $other->name }}</a> <small>· {{ $other->country }}</small></li>@endforeach</ul>
            </section>
        @endif
        <p class="mt-6 text-xs text-slate-500">Details from <a href="https://www.wikidata.org/wiki/{{ $investor->source_id }}" rel="nofollow noopener" target="_blank">Wikidata</a> (CC0), refreshed weekly. Always confirm on the firm's own website.</p>
    </div>
</article>
@endsection
