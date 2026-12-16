{{-- Cross-promotion banner. Pure CSS animation (no image files). Pass 'promoIndex' to pick one, 'as' => 'li' inside a <ul>. --}}
@php
    $promos = [
        ['key' => 'wa', 'icon' => 'fab fa-whatsapp', 'kicker' => 'Free · updated daily', 'title' => 'Join our WhatsApp Channel',
         'text' => 'Jobs, scholarships, grants, internships and career tips, delivered daily.', 'cta' => 'Join the channel',
         'href' => 'https://whatsapp.com/channel/0029VabHgLZ7oQhdM44bQt14', 'floats' => ['fa-briefcase', 'fa-graduation-cap', 'fa-coins']],
        ['key' => 'az', 'icon' => 'fas fa-wallet', 'kicker' => 'SwiftAza', 'title' => 'Your crypto. Your keys.',
         'text' => 'A self-custody wallet with no sign-up and no KYC. Bitcoin, Ethereum, Solana and more.', 'cta' => 'Open SwiftAza',
         'href' => 'https://swiftaza.top/?utm_source=swiftkudi&utm_medium=banner&utm_campaign=crosspromo', 'floats' => ['fa-bitcoin-sign', 'fa-lock', 'fa-bolt']],
        ['key' => 'sp', 'icon' => 'fas fa-car', 'kicker' => 'SpringHire', 'title' => 'Hire verified drivers in Nigeria',
         'text' => 'Drivers screened for integrity, reliability and professionalism.', 'cta' => 'Find a driver',
         'href' => 'https://springhire.ng/?utm_source=swiftkudi&utm_medium=banner&utm_campaign=crosspromo', 'floats' => ['fa-id-card', 'fa-road', 'fa-bolt']],
        ['key' => 'fx', 'icon' => 'fas fa-chart-line', 'kicker' => 'Forex Signals Live', 'title' => 'Free forex and gold signals',
         'text' => 'Entry, stop loss and take profit on every signal, with results tracked openly.', 'cta' => 'See live signals',
         'href' => 'https://forexsignalive.top/?utm_source=swiftkudi&utm_medium=banner&utm_campaign=crosspromo', 'floats' => ['fa-arrow-trend-up', 'fa-coins', 'fa-chart-simple']],
        ['key' => 'sf', 'icon' => 'fas fa-code', 'kicker' => 'SwiftForge', 'title' => 'PHP and Laravel scripts you can ship this week',
         'text' => 'Production-ready scripts with genuine licence keys, free updates and developer support.', 'cta' => 'Browse scripts',
         'href' => 'https://swiftforge.top/?utm_source=swiftkudi&utm_medium=banner&utm_campaign=crosspromo', 'floats' => ['fa-terminal', 'fa-puzzle-piece', 'fa-key']],
        ['key' => 'iq', 'icon' => 'fas fa-star-and-crescent', 'kicker' => 'IqraQuest', 'title' => 'Learn the Quran with qualified teachers',
         'text' => 'Live one-to-one video classes with verified Quran teachers, for students and families worldwide.', 'cta' => 'Find a teacher',
         'href' => 'https://iqraquest.com/?utm_source=swiftkudi&utm_medium=banner&utm_campaign=crosspromo', 'floats' => ['fa-book-quran', 'fa-chalkboard-user', 'fa-video']],
    ];
    $pk = isset($promoIndex) ? ((int) $promoIndex % count($promos)) : (crc32(request()->path()) % count($promos));
    $promo = $promos[$pk];
    $tag = ($as ?? 'aside') === 'li' ? 'li' : 'aside';
@endphp
@once
<style>
.sk-promo{grid-column:1/-1;position:relative;overflow:hidden;display:flex;align-items:center;gap:1rem;flex-wrap:wrap;margin:1.1rem 0;padding:1.1rem 1.3rem;border-radius:1.1rem;color:#fff;list-style:none;isolation:isolate;background-size:220% 220%;animation:skp-bg 9s ease-in-out infinite;box-shadow:0 10px 30px rgba(0,0,0,.18)}
.sk-promo-wa{--ac:#fff;--at:#075e54;background-image:linear-gradient(120deg,#075e54,#128c7e,#25d366,#128c7e,#075e54)}
.sk-promo-az{--ac:#20bf99;--at:#000b07;background-image:linear-gradient(120deg,#000b07,#0b2a1e,#1c3d2e,#0b2a1e,#000b07);box-shadow:0 10px 30px rgba(32,191,153,.18)}
.sk-promo-sp{--ac:#ffd41d;--at:#1b1400;background-image:linear-gradient(120deg,#0a2bc4,#0f3bff,#3d63ff,#0f3bff,#0a2bc4)}
.sk-promo-fx{--ac:#f5b942;--at:#1a1204;background-image:linear-gradient(120deg,#070b14,#0f1626,#131c2f,#0f1626,#070b14);box-shadow:0 10px 30px rgba(245,185,66,.15)}
.sk-promo-sf{--ac:#818cf8;--at:#0b0f19;background-image:linear-gradient(120deg,#0b0f19,#1e1b4b,#3730a3,#1e1b4b,#0b0f19)}
.sk-promo-iq{--ac:#e2ba63;--at:#20160a;background-image:linear-gradient(120deg,#061f18,#0b3a2c,#0f5a43,#0b3a2c,#061f18);box-shadow:0 10px 30px rgba(226,186,99,.15)}
.sk-promo-kicker{color:var(--ac)}
.sk-promo::before{content:"";position:absolute;inset:0;z-index:-1;background:linear-gradient(105deg,transparent 35%,rgba(255,255,255,.22) 50%,transparent 65%);transform:translateX(-120%);animation:skp-shine 4.5s ease-in-out infinite}
.sk-promo-badge{flex:none;width:3.4rem;height:3.4rem;border-radius:1rem;background:rgba(255,255,255,.16);display:grid;place-items:center;font-size:1.7rem;animation:skp-bob 3s ease-in-out infinite}
.sk-promo-body{flex:1 1 16rem;min-width:0}
.sk-promo-kicker{font-size:.7rem;font-weight:800;letter-spacing:.1em;text-transform:uppercase;opacity:.85}
.sk-promo-title{margin:.1rem 0;font-size:1.2rem;font-weight:800;line-height:1.25;color:#fff}
.sk-promo-text{margin:0;font-size:.88rem;line-height:1.45;opacity:.92;color:#fff}
.sk-promo-cta{flex:none;display:inline-flex;align-items:center;gap:.5rem;padding:.7rem 1.2rem;border-radius:999px;background:var(--ac,#fff);color:var(--at,#111827)!important;font-weight:800;font-size:.9rem;text-decoration:none!important;animation:skp-pulse 2.2s ease-in-out infinite}
.sk-promo-cta:hover{transform:scale(1.04)}
.sk-promo-fl{position:absolute;z-index:-1;font-size:1.4rem;opacity:.22;animation:skp-float 7s ease-in-out infinite}
.sk-promo-fl:nth-of-type(1){right:34%;bottom:-.4rem}
.sk-promo-fl:nth-of-type(2){right:20%;top:-.3rem;animation-delay:-2s}
.sk-promo-fl:nth-of-type(3){right:6%;bottom:-.3rem;animation-delay:-4s}
.sk-promo-tag{position:absolute;top:.4rem;right:.7rem;font-size:.6rem;letter-spacing:.08em;text-transform:uppercase;opacity:.55}
@keyframes skp-bg{0%,100%{background-position:0 50%}50%{background-position:100% 50%}}
@keyframes skp-shine{0%{transform:translateX(-120%)}55%,100%{transform:translateX(120%)}}
@keyframes skp-bob{0%,100%{transform:translateY(0) rotate(-4deg)}50%{transform:translateY(-6px) rotate(4deg)}}
@keyframes skp-pulse{0%,100%{box-shadow:0 0 0 0 rgba(255,255,255,.5)}50%{box-shadow:0 0 0 10px rgba(255,255,255,0)}}
@keyframes skp-float{0%,100%{transform:translateY(0) rotate(0)}50%{transform:translateY(-14px) rotate(12deg)}}
@media(max-width:640px){.sk-promo{flex-wrap:nowrap;gap:.6rem;margin:.8rem 0;padding:.6rem .7rem;border-radius:.8rem;background-size:300% 300%}
.sk-promo-badge{width:2.3rem;height:2.3rem;border-radius:.65rem;font-size:1.15rem}
.sk-promo-body{flex:1 1 0}
.sk-promo-kicker,.sk-promo-text,.sk-promo-fl,.sk-promo-tag{display:none}
.sk-promo-title{margin:0;font-size:.88rem;line-height:1.25}
.sk-promo-cta{padding:.45rem .75rem;font-size:.76rem;gap:.3rem}
.sk-promo-cta .fa-arrow-right{display:none}}
@media(prefers-reduced-motion:reduce){.sk-promo,.sk-promo::before,.sk-promo-badge,.sk-promo-cta,.sk-promo-fl{animation:none}}
</style>
@endonce
<{{ $tag }} class="sk-promo sk-promo-{{ $promo['key'] }}" aria-label="{{ $promo['title'] }}">
    <span class="sk-promo-badge" aria-hidden="true"><i class="{{ $promo['icon'] }}"></i></span>
    <div class="sk-promo-body">
        <div class="sk-promo-kicker">{{ $promo['kicker'] }}</div>
        <p class="sk-promo-title">{{ $promo['title'] }}</p>
        <p class="sk-promo-text">{{ $promo['text'] }}</p>
    </div>
    <a class="sk-promo-cta" href="{{ $promo['href'] }}" target="_blank" rel="noopener">{{ $promo['cta'] }} <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
    @foreach($promo['floats'] as $f)<i class="sk-promo-fl fas {{ $f }}" aria-hidden="true"></i>@endforeach
    <span class="sk-promo-tag">Our network</span>
</{{ $tag }}>
