<dialog class="sf-welcome" aria-labelledby="welcome-match-title" data-welcome-match>
<button type="button" class="sf-welcome-close" aria-label="Browse without matching" data-welcome-close>×</button>
<div class="sf-welcome-spark" aria-hidden="true">✦</div><span class="sf-eyebrow">LET’S MAKE THIS ABOUT YOU</span>
<h2 id="welcome-match-title">What would make today a win?</h2><p>Pick your next move. We’ll help you find a match.</p>
<div class="sf-welcome-options">
@foreach([['gigs','fa-bolt','Get a gig','Find a project I can do'],['jobs','fa-briefcase','Find a job','Explore employment'],['hire','fa-user-group','Hire someone','Find expertise or local help'],['shop','fa-bag-shopping','Find a product','Discover something useful']] as [$goal,$icon,$label,$hint])
<a href="{{ route('personal.index',['goal'=>$goal]) }}"><i class="fas {{ $icon }}" aria-hidden="true"></i><span><strong>{{ $label }}</strong><small>{{ $hint }}</small></span><b aria-hidden="true">↗</b></a>
@endforeach
</div><button type="button" class="sf-text-link sf-welcome-browse" data-welcome-close>I’d like to browse first →</button><small class="sf-welcome-note">No sign-up or payment to find your matches.</small>
</dialog>
@push('scripts')<script src="{{ asset('js/welcome-match.js') }}?v={{ filemtime(public_path('js/welcome-match.js')) }}" defer></script>@endpush
