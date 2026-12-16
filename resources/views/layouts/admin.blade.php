<!DOCTYPE html>
<html lang="en" data-theme="dark" data-force-theme="dark" class="dark"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><meta name="robots" content="noindex,nofollow"><title>@yield('title','Administration · SwiftKudi')</title><link rel="icon" href="{{ asset('favicon.svg') }}?v={{ filemtime(public_path('favicon.svg')) }}"><link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"><link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}"><script src="{{ mix('js/app.js') }}" defer></script>@stack('styles') @yield('styles')<link rel="stylesheet" href="{{ asset('css/brand-system.css') }}?v={{ filemtime(public_path('css/brand-system.css')) }}"><script src="{{ asset('js/discovery-theme.js') }}?v={{ filemtime(public_path('js/discovery-theme.js')) }}" defer></script><script src="{{ asset('js/media-fallbacks.js') }}?v={{ filemtime(public_path('js/media-fallbacks.js')) }}" defer></script></head>
<body class="admin-shell"><a href="#admin-main" class="admin-skip">Skip to content</a>
<div class="admin-overlay" id="admin-overlay" hidden></div>
<aside class="admin-sidebar" id="admin-sidebar" aria-label="Administration navigation"><a class="admin-brand" href="{{ route('admin.index') }}"><span><i class="fas fa-coins" aria-hidden="true"></i></span><div>SwiftKudi<small>ADMINISTRATION</small></div></a><button type="button" class="admin-close" id="admin-close" aria-label="Close navigation">×</button><div class="admin-environment"><span></span> Website operations <small>Administrator access</small></div>
<label class="admin-nav-search"><i class="fas fa-search" aria-hidden="true"></i><input type="search" id="admin-nav-search" placeholder="Find a management tool" aria-label="Find a management tool"></label>
<nav>@foreach(config('admin-navigation') as $group=>$items)<section class="admin-nav-group"><h2>{{ $group }}</h2>@foreach($items as [$name,$label,$icon])<a href="{{ route($name) }}" class="admin-nav-link {{ request()->routeIs($name) ? 'is-active' : '' }}" @if(request()->routeIs($name)) aria-current="page" @endif><i class="fas {{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span></a>@endforeach</section>@endforeach</nav><footer><a href="{{ route('home') }}" target="_blank" rel="noopener"><i class="fas fa-arrow-up-right-from-square"></i> Open public website</a><form action="{{ route('logout') }}" method="POST">@csrf<button type="submit"><i class="fas fa-arrow-right-from-bracket"></i> Sign out</button></form></footer></aside>
<div class="admin-workspace"><header class="admin-topbar"><button type="button" id="admin-open" class="admin-menu" aria-label="Open navigation" aria-controls="admin-sidebar" aria-expanded="false"><i class="fas fa-bars"></i></button><div><span>CONTROL CENTRE</span><strong>@yield('page_title','Website administration')</strong></div><div class="admin-identity"><span class="admin-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name,0,1)) }}</span><div>{{ auth()->user()->name }}<small>Administrator</small></div></div></header><main id="admin-main" tabindex="-1" class="admin-main">
@if(session('success'))<div role="status" class="ac-notice">{{ session('success') }}</div>@endif
@if(session('error'))<div role="alert" class="ac-notice ac-danger">{{ session('error') }}</div>@endif
@if(session('warning'))<div role="status" class="ac-notice">{{ session('warning') }}</div>@endif
@if(session('info'))<div role="status" class="ac-notice">{{ session('info') }}</div>@endif

@if($errors->any())<div role="alert" class="ac-notice ac-danger"><strong>Please check the following:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('content')</main><footer class="admin-page-footer">SwiftKudi administration · {{ now()->format('d M Y, H:i') }} {{ config('app.timezone') }} · <a href="{{ route('admin.control.guide') }}">Definitions & help</a></footer></div>
<script>
const side=document.getElementById('admin-sidebar'),overlay=document.getElementById('admin-overlay'),openBtn=document.getElementById('admin-open');
function toggleAdmin(open){side.classList.toggle('is-open',open);overlay.hidden=!open;openBtn.setAttribute('aria-expanded',String(open));document.body.classList.toggle('admin-nav-open',open);if(open)document.getElementById('admin-close').focus();else openBtn.focus();}
openBtn.addEventListener('click',()=>toggleAdmin(true));document.getElementById('admin-close').addEventListener('click',()=>toggleAdmin(false));overlay.addEventListener('click',()=>toggleAdmin(false));document.addEventListener('keydown',e=>{if(e.key==='Escape'&&side.classList.contains('is-open'))toggleAdmin(false);if(e.key==='Tab'&&side.classList.contains('is-open')){const links=Array.from(side.querySelectorAll('a,button,input')).filter(el=>el.offsetParent!==null);const first=links[0],last=links[links.length-1];if(e.shiftKey&&document.activeElement===first){e.preventDefault();last.focus();}else if(!e.shiftKey&&document.activeElement===last){e.preventDefault();first.focus();}}});
document.getElementById('admin-nav-search').addEventListener('input',e=>{const term=e.target.value.toLowerCase();document.querySelectorAll('.admin-nav-group').forEach(group=>{group.querySelectorAll('a').forEach(a=>a.hidden=!a.textContent.toLowerCase().includes(term));group.hidden=!Array.from(group.querySelectorAll('a')).some(a=>!a.hidden);});});
document.querySelectorAll('form[data-confirm]').forEach(form=>form.addEventListener('submit',e=>{if(!confirm(form.dataset.confirm))e.preventDefault();}));
    function submitBulkDelete(entity) {
        var checked = document.querySelectorAll('.bulk-cb-' + entity + ':checked');
        if (checked.length === 0) { alert('Select at least one item to delete.'); return; }
        if (!confirm('Delete ' + checked.length + ' selected item(s)? This cannot be undone.')) return;
        var form = document.getElementById('bulk-form-' + entity);
        form.querySelectorAll('input[name="ids[]"]').forEach(function(el){ el.remove(); });
        checked.forEach(function(cb) {
            var inp = document.createElement('input');
            inp.type = 'hidden'; inp.name = 'ids[]'; inp.value = cb.value;
            form.appendChild(inp);
        });
        form.submit();
    }
    function updateBulkToolbar(entity) {
        var all = document.querySelectorAll('.bulk-cb-' + entity);
        var count = document.querySelectorAll('.bulk-cb-' + entity + ':checked').length;
        var toolbar = document.getElementById('bulk-toolbar-' + entity);
        var countEl = document.getElementById('bulk-count-' + entity);
        var sa = document.getElementById('select-all-' + entity);
        if (toolbar) toolbar.classList.toggle('hidden', count === 0);
        if (countEl) countEl.textContent = count;
        if (sa) { sa.indeterminate = count > 0 && count < all.length; sa.checked = all.length > 0 && count === all.length; }
    }
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.bulk-select-all').forEach(function(sa) {
            var target = sa.dataset.target;
            sa.addEventListener('change', function() {
                document.querySelectorAll('.' + target).forEach(function(cb){ cb.checked = sa.checked; });
                updateBulkToolbar(target.replace('bulk-cb-', ''));
            });
        });
        document.querySelectorAll('[class*="bulk-cb-"]').forEach(function(cb) {
            cb.addEventListener('change', function() {
                var m = cb.className.match(/bulk-cb-([\w-]+)/);
                if (m) updateBulkToolbar(m[1]);
            });
        });
    });

</script>@stack('scripts') @yield('scripts')<script src="{{ asset('js/ui-feedback.js') }}?v={{ @filemtime(public_path('js/ui-feedback.js')) }}" defer></script>
</body></html>
