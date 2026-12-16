{{-- "Verified employer" pill. Params: user (User|null), force (show regardless, for the explainer page) --}}
@if(!empty($force) || (isset($user) && $user && $user->employer_verified_at))
    <span class="sk-verified" title="Business documents checked by SwiftKudi"><i class="fas fa-building-circle-check" aria-hidden="true"></i> Verified employer</span>
@endif
