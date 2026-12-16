{{-- "This is your free application for October." under an action button, while the free try is unused. --}}
@php($pass = app(\App\Services\SwiftKudiPass::class))
@if($pass->enabled() && auth()->check() && !auth()->user()->isAdmin() && !$pass->isActive(auth()->user()) && $pass->remaining(auth()->user(), $action) === 1)
    <p class="sk-free-hint">This is your free {{ $noun }} for {{ now()->format('F') }}.</p>
@endif
