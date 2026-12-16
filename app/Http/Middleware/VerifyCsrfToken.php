<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        'webhooks/platform-fees/paystack',
        // RFC 8058 one-click unsubscribe: mail providers POST without a session. The URL carries a long secret token.
        'email/unsubscribe/*',
    ];
}
