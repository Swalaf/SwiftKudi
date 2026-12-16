<form method="GET" action="{{ $action }}" class="sk-global-filters" aria-label="Worldwide listing filters">
    @foreach(request()->except(['country','delivery','origin','page']) as $key => $value)
        @if(is_scalar($value) && $value !== '')<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
    @endforeach
    <div class="sk-filter-label"><i class="fas fa-earth-africa"></i><span>Worldwide filters</span></div>
    <label><span>Country</span><input name="country" value="{{ request('country') }}" maxlength="2" placeholder="Any country" class="uppercase"></label>
    @if($showDelivery ?? true)<label><span>Delivery</span><select name="delivery"><option value="">Any delivery</option>@foreach(['remote'=>'Remote','local'=>'Local','hybrid'=>'Hybrid','global'=>'Worldwide'] as $value=>$label)<option value="{{ $value }}" {{ request('delivery') === $value ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></label>@endif
    @if($showOrigin ?? true)<label><span>Source</span><select name="origin"><option value="">Any source</option>@foreach(['native'=>'SwiftKudi','partner'=>'Partner','affiliate'=>'Affiliate','external'=>'External'] as $value=>$label)<option value="{{ $value }}" {{ request('origin') === $value ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></label>@endif
    <button type="submit">Apply filters</button>
    @if(request()->filled('country') || request()->filled('delivery') || request()->filled('origin'))<a href="{{ $action }}">Reset</a>@endif
</form>
