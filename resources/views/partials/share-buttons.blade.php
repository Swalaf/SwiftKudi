@php
    $shareUrl = $shareUrl ?? url()->current();
    $shareTitle = trim(strip_tags($shareTitle ?? 'SwiftKudi'));
    $shareText = $shareTitle.' – on SwiftKudi';
    $u = rawurlencode($shareUrl);
    $t = rawurlencode($shareText);
    $targets = [
        ['WhatsApp', 'fab fa-whatsapp', '#25d366', 'https://wa.me/?text='.rawurlencode($shareText.' '.$shareUrl)],
        ['Telegram', 'fab fa-telegram', '#229ed9', 'https://t.me/share/url?url='.$u.'&text='.$t],
        ['X', 'fab fa-x-twitter', 'currentColor', 'https://twitter.com/intent/tweet?url='.$u.'&text='.$t],
        ['Facebook', 'fab fa-facebook', '#1877f2', 'https://www.facebook.com/sharer/sharer.php?u='.$u],
        ['LinkedIn', 'fab fa-linkedin', '#0a66c2', 'https://www.linkedin.com/sharing/share-offsite/?url='.$u],
        ['Email', 'fas fa-envelope', 'currentColor', 'mailto:?subject='.$t.'&body='.rawurlencode($shareText."\n".$shareUrl)],
    ];
@endphp
@once
<style>
.sk-share{display:flex;flex-wrap:wrap;align-items:center;gap:.5rem;margin:1rem 0}
.sk-share-label{font-size:.8rem;font-weight:700;opacity:.75;margin-right:.25rem}
.sk-share a,.sk-share button{display:inline-flex;align-items:center;gap:.4rem;padding:.45rem .8rem;border-radius:999px;border:1px solid rgba(127,127,127,.35);background:rgba(127,127,127,.1);color:inherit;font-size:.82rem;font-weight:600;line-height:1;cursor:pointer;text-decoration:none}
.sk-share a:hover,.sk-share button:hover{background:rgba(127,127,127,.22)}
.sk-share i{font-size:1rem}
@media(max-width:480px){.sk-share a span,.sk-share button span{display:none}.sk-share a,.sk-share button{padding:.6rem .75rem}}
</style>
<script>
document.addEventListener('click',function(e){
  var b=e.target.closest('[data-sk-copy],[data-sk-native]');if(!b)return;
  var box=b.closest('.sk-share');var url=box.dataset.url,title=box.dataset.title;
  if(b.hasAttribute('data-sk-native')){navigator.share({title:title,url:url}).catch(function(){});return;}
  var done=function(){var s=b.querySelector('span');var o=s.textContent;s.textContent='Copied!';b.querySelector('i').className='fas fa-check';setTimeout(function(){s.textContent=o;b.querySelector('i').className='fas fa-link';},1800);};
  if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(url).then(done,function(){});}
  else{var x=document.createElement('textarea');x.value=url;document.body.appendChild(x);x.select();try{document.execCommand('copy');done();}catch(_){}document.body.removeChild(x);}
});
document.addEventListener('DOMContentLoaded',function(){if(navigator.share){document.querySelectorAll('[data-sk-native]').forEach(function(n){n.hidden=false;});}});
</script>
@endonce
<div class="sk-share" role="group" aria-label="Share" data-url="{{ $shareUrl }}" data-title="{{ $shareText }}">
    <span class="sk-share-label">Share</span>
    <button type="button" data-sk-native hidden aria-label="Share"><i class="fas fa-share-nodes" aria-hidden="true"></i><span>Share</span></button>
    @foreach($targets as [$name, $icon, $color, $href])
        <a href="{{ $href }}" target="_blank" rel="noopener noreferrer" aria-label="Share on {{ $name }}">@if($name === 'X')<svg viewBox="0 0 24 24" width="1em" height="1em" fill="currentColor" aria-hidden="true" style="display:inline-block;vertical-align:-0.125em"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>@else<i class="{{ $icon }}" style="color:{{ $color }}" aria-hidden="true"></i>@endif<span>{{ $name }}</span></a>
    @endforeach
    <button type="button" data-sk-copy aria-label="Copy link"><i class="fas fa-link" aria-hidden="true"></i><span>Copy link</span></button>
</div>
