{{-- Prints a plain-text description and drops a promo banner into the middle of it. Params: text, class, tag (div|p), promoIndex. --}}
@php
    $text = trim((string) ($text ?? ''));
    $cls = $class ?? '';
    $t = ($tag ?? 'div') === 'p' ? 'p' : 'div';
    $parts = preg_split('/\R\s*\R/u', $text) ?: [$text];
    $glue = "\n\n";
    if (count($parts) < 2) {
        $parts = preg_split('/\R/u', $text) ?: [$text];
        $glue = "\n";
    }
    if (count($parts) < 2 && mb_strlen($text) > 360) {
        $parts = preg_split('/(?<=[.!?])\s+/u', $text) ?: [$text];
        $glue = ' ';
    }
    $k = count($parts) >= 2 ? max(1, intdiv(count($parts), 2)) : 0;
    $first = $k ? implode($glue, array_slice($parts, 0, $k)) : $text;
    $rest = $k ? implode($glue, array_slice($parts, $k)) : '';
@endphp
<{{ $t }} class="{{ $cls }}">{{ $first }}</{{ $t }}>
@include('partials.promo-banner', ['promoIndex' => $promoIndex ?? null])
@if($rest !== '')<{{ $t }} class="{{ $cls }}">{{ $rest }}</{{ $t }}>@endif
