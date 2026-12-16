<?php

namespace App\Services;

use App\Models\SystemSetting;
use Throwable;

class GoogleMeasurement
{
    public static function analyticsId(): ?string
    {
        $value = self::setting('google_analytics_measurement_id', config('services.google.analytics_measurement_id'));

        return is_string($value) && preg_match('/^G-[A-Z0-9]{6,20}$/', trim($value))
            ? strtoupper(trim($value))
            : null;
    }

    public static function siteVerification(): ?string
    {
        $value = self::setting('google_site_verification', config('services.google.site_verification'));

        return is_string($value) && preg_match('/^[A-Za-z0-9_-]{20,200}$/', trim($value))
            ? trim($value)
            : null;
    }

    private static function setting(string $key, $fallback)
    {
        try {
            return SystemSetting::get($key, $fallback);
        } catch (Throwable $exception) {
            return $fallback;
        }
    }
}
