<?php

namespace App\Support;

/** Turns listing HTML into plain text without gluing words together where tags or line breaks were. */
class PlainText
{
    public static function from(?string $html): string
    {
        $html = preg_replace('~<\s*br\s*/?>|</\s*(p|div|li|h[1-6]|tr|td|th|ul|ol|section|article|blockquote|dt|dd)\s*>~i', "\n", (string) $html) ?? '';
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[ \t\x{00A0}]+/u', ' ', $text) ?? '';
        $text = preg_replace('/ *\n[\s]*/u', "\n", $text) ?? '';

        return trim($text);
    }
}
