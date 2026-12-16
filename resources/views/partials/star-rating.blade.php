{{-- Tap-a-star rating (1–5). @include('partials.star-rating', ['name' => 'rating', 'selected' => 5]) --}}
@php $chosen = (int) ($selected ?? 0); $words = [1 => 'Very poor', 2 => 'Poor', 3 => 'Okay', 4 => 'Good', 5 => 'Excellent']; @endphp
<fieldset class="sk-stars">
    <legend class="sr-only">{{ $label ?? 'Rating' }}</legend>
    @for($i = 5; $i >= 1; $i--)
        <input type="radio" id="{{ $uid = ($id ?? $name) . '-' . $i . '-' . substr(md5(uniqid('', true)), 0, 6) }}" name="{{ $name }}" value="{{ $i }}" @if($chosen === $i) checked @endif required>
        <label for="{{ $uid }}" title="{{ $i }} · {{ $words[$i] }}"><span class="sr-only">{{ $i }} stars, {{ $words[$i] }}</span>★</label>
    @endfor
    <output class="sk-stars-word" aria-hidden="true"></output>
</fieldset>
