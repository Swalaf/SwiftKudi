<?php

namespace App\Support;

/**
 * The server later POSTs to every saved endpoint, so only the real browser push services are accepted.
 * Without this, anyone could save an internal address and make the server call it.
 */
class PushEndpoint
{
    private const HOSTS = [
        'fcm.googleapis.com',                 // Chrome, Edge, Opera, Samsung, Android
        'updates.push.services.mozilla.com',  // Firefox
        'push.services.mozilla.com',
        'web.push.apple.com',                 // Safari
        'notify.windows.com',                 // legacy Edge (suffix match)
    ];

    public static function allowed(?string $endpoint): bool
    {
        $parts = parse_url((string) $endpoint);
        if (($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['port']) || isset($parts['user'])) {
            return false;
        }
        $host = strtolower($parts['host']);
        foreach (self::HOSTS as $allowed) {
            if ($host === $allowed || str_ends_with($host, '.'.$allowed)) {
                return true;
            }
        }
        return false;
    }
}
