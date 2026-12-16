{{-- ✓ Verified pill. Params: user (User|null), force (show regardless, for the explainer page) --}}
@if(!empty($force) || (isset($user) && $user && $user->verified_at))
    <span class="sk-verified" title="ID checked by SwiftKudi"><i class="fas fa-circle-check" aria-hidden="true"></i> Verified</span>
@endif
