{{-- Phone-only bar that keeps the page's main action in reach (sits above the tab bar). --}}
<div class="skx-actionbar lg:hidden">
    @if(!empty($note))<span class="skx-actionbar-note">{{ $note }}</span>@endif
    <a href="{{ $href }}" class="skx-button">{{ $label }}</a>
</div>
