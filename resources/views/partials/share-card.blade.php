@php
    $shareTitle = trim(strip_tags($shareTitle ?? 'SwiftKudi'));
    $shareUrl = $shareUrl ?? url()->current();
    $shareText = $shareTitle.' – on SwiftKudi';
    $u = rawurlencode($shareUrl);
    $t = rawurlencode($shareText);
    $cardTargets = [
        ['WhatsApp', 'fab fa-whatsapp', '#25d366', 'https://wa.me/?text='.rawurlencode($shareText.' '.$shareUrl)],
        ['Telegram', 'fab fa-telegram', '#229ed9', 'https://t.me/share/url?url='.$u.'&text='.$t],
        ['X', 'fab fa-x-twitter', 'currentColor', 'https://twitter.com/intent/tweet?url='.$u.'&text='.$t],
        ['Facebook', 'fab fa-facebook', '#1877f2', 'https://www.facebook.com/sharer/sharer.php?u='.$u],
        ['LinkedIn', 'fab fa-linkedin', '#0a66c2', 'https://www.linkedin.com/sharing/share-offsite/?url='.$u],
    ];
@endphp
@once
<style>
.sk-sc{display:flex;flex-wrap:wrap;align-items:center;gap:.35rem;margin-top:.7rem}
.sk-sc-label{font-size:.72rem;font-weight:700;opacity:.65;margin-right:.1rem}
.sk-sc a,.sk-sc button{display:inline-flex;align-items:center;justify-content:center;width:1.9rem;height:1.9rem;border-radius:999px;border:1px solid rgba(127,127,127,.35);background:rgba(127,127,127,.1);color:inherit;font-size:.9rem;cursor:pointer;text-decoration:none;padding:0}
.sk-sc a:hover,.sk-sc button:hover{background:rgba(127,127,127,.25)}
</style>
<script>
document.addEventListener('click',function(e){
  var b=e.target.closest('[data-sk-cc]');if(!b)return;
  var url=b.closest('.sk-sc').dataset.url,i=b.querySelector('i');
  var done=function(){i.className='fas fa-check';setTimeout(function(){i.className='fas fa-link';},1800);};
  if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(url).then(done,function(){});}
  else{var x=document.createElement('textarea');x.value=url;document.body.appendChild(x);x.select();try{document.execCommand('copy');done();}catch(_){}document.body.removeChild(x);}
});
</script>
@endonce
<div class="sk-sc" role="group" aria-label="Share" data-url="{{ $shareUrl }}">
    <span class="sk-sc-label">Share</span>
    @foreach($cardTargets as [$name, $icon, $color, $href])
        <a href="{{ $href }}" target="_blank" rel="noopener noreferrer" aria-label="Share on {{ $name }}" title="{{ $name }}">@if($name === 'X')<svg viewBox="0 0 24 24" width="1em" height="1em" fill="currentColor" aria-hidden="true" style="display:inline-block;vertical-align:-0.125em"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>@else<i class="{{ $icon }}" style="color:{{ $color }}" aria-hidden="true"></i>@endif</a>
    @endforeach
    <button type="button" data-sk-cc aria-label="Copy link" title="Copy link"><i class="fas fa-link" aria-hidden="true"></i></button>
</div>
