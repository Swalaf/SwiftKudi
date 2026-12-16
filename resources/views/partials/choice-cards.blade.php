{{--
    Every option visible at once, instead of a dropdown that hides the choices.
    @include('partials.choice-cards', ['name' => 'provider_kind', 'selected' => $value, 'options' => [
        'professional' => ['Professional', 'Office, digital or expert work', 'fa-briefcase'],   // or just 'Label'
    ], 'required' => true, 'compact' => false, 'label' => 'Provider type', 'onchange' => null])
--}}
@php
    $chosen = (string) ($selected ?? '');
    $compact = !empty($compact);
@endphp
<div class="sk-choices{{ $compact ? ' sk-choices--compact' : '' }}" role="radiogroup" @if(!empty($label)) aria-label="{{ $label }}" @endif @if(!empty($id)) id="{{ $id }}" @endif style="--sk-cols:{{ $columns ?? min(count($options), $compact ? 4 : 3) }}">
    @foreach($options as $value => $option)
        @php [$text, $hint, $icon] = array_pad((array) $option, 3, null); @endphp
        <label class="sk-choice">
            <input type="radio" name="{{ $name }}" value="{{ $value }}" @if($chosen === (string) $value) checked @endif @if(!empty($required)) required @endif @if(!empty($onchange)) onchange="{{ $onchange }}" @endif>
            @if($icon && !$compact)<i class="fas {{ $icon }}" aria-hidden="true"></i>@endif
            <span><strong>{{ $text }}</strong>@if($hint && !$compact)<small>{{ $hint }}</small>@endif</span>
        </label>
    @endforeach
</div>
