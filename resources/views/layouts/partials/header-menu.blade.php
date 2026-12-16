{{-- Desktop dropdown under a header link. Same list as the mobile menu: config/site-navigation.php. --}}
<ul class="skt-menu">
    @foreach(config('site-navigation.'.$menu.'.items') as [$navRoute, $navLabel, $navHint, $navIcon])
        <li><a href="{{ route(...(array) $navRoute) }}"><i class="fas {{ $navIcon }}" aria-hidden="true"></i><span><b>{{ $navLabel }}</b><small>{{ $navHint }}</small></span></a></li>
    @endforeach
</ul>
