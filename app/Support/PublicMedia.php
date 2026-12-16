<?php
namespace App\Support;

use Illuminate\Support\Facades\Storage;

final class PublicMedia
{
    public static function url(?string $path, string $kind = 'digital'): string
    {
        $fallback = asset('images/fallbacks/'.(in_array($kind, ['digital', 'physical', 'service', 'person'], true) ? $kind : 'digital').'.svg');
        $path = trim((string) $path);
        if ($path === '') return $fallback;
        if (preg_match('~^https?://~i', $path)) {
            $parts = parse_url($path);
            if (!$parts || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) return $fallback;
            // Normalise same-site storage URLs, including old host names.
            if (str_starts_with($parts['path'] ?? '', '/storage/')) $path = $parts['path'];
            else return filter_var($path, FILTER_VALIDATE_URL) ? $path : $fallback;
        }
        $path = ltrim($path, '/');
        foreach (['storage/app/public/', 'storage/', 'public/'] as $prefix) {
            if (str_starts_with($path, $prefix)) { $path = substr($path, strlen($prefix)); break; }
        }
        if ($path === '' || preg_match('~(^|/)\.\.(/|$)|[\\\\\x00-\x1f]|^[a-z]+:~i', $path)) return $fallback;
        return Storage::disk('public')->exists($path) ? Storage::disk('public')->url($path) : $fallback;
    }
}
