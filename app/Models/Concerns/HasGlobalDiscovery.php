<?php

namespace App\Models\Concerns;

trait HasGlobalDiscovery
{
    public const ORIGIN_NATIVE = 'native';
    public const ORIGIN_EXTERNAL = 'external';
    public const ORIGIN_AFFILIATE = 'affiliate';
    public const ORIGIN_PARTNER = 'partner';

    public function scopeInCountry($query, ?string $countryCode)
    {
        if (!$countryCode) {
            return $query;
        }

        return $query->where('country_code', strtoupper($countryCode));
    }

    public function scopeOfOrigin($query, ?string $origin)
    {
        return $origin ? $query->where('listing_origin', $origin) : $query;
    }

    public function scopeRemote($query)
    {
        return $query->whereIn('delivery_mode', ['remote', 'global']);
    }

    public function getIsExternalAttribute(): bool
    {
        return in_array($this->listing_origin, [self::ORIGIN_EXTERNAL, self::ORIGIN_AFFILIATE, self::ORIGIN_PARTNER], true);
    }

    public function getProviderDisplayNameAttribute(): ?string
    {
        return $this->external_provider_name ?: ($this->seller->name ?? $this->user->name ?? null);
    }

    public function formatMoney($amount, int $decimals = 0): string
    {
        $currency = strtoupper($this->currency_code ?: 'NGN');
        $symbols = ['NGN' => '₦', 'USD' => '$', 'EUR' => '€', 'GBP' => '£', 'JPY' => '¥'];

        return ($symbols[$currency] ?? $currency . ' ') . number_format((float) $amount, $decimals);
    }

    public function getLocationLabelAttribute(): string
    {
        if (in_array($this->delivery_mode, ['remote', 'global'], true)) {
            return $this->delivery_mode === 'global' ? 'Available worldwide' : 'Remote';
        }

        return implode(', ', array_filter([$this->city, $this->region, $this->country_code])) ?: 'Location not specified';
    }

    public function getOriginLabelAttribute(): string
    {
        return [
            self::ORIGIN_NATIVE => 'SwiftKudi listing',
            self::ORIGIN_EXTERNAL => 'External listing',
            self::ORIGIN_AFFILIATE => 'Affiliate offer',
            self::ORIGIN_PARTNER => 'Partner listing',
        ][$this->listing_origin ?: self::ORIGIN_NATIVE] ?? 'Listing';
    }
}
