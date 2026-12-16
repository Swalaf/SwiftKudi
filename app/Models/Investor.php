<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A venture capital firm, private equity firm, accelerator, incubator, sovereign wealth fund or
 * development bank, collected from Wikidata (CC0 open data) by InvestorCollector.
 */
class Investor extends Model
{
    public const TYPES = [
        'vc' => 'Venture capital',
        'pe' => 'Private equity',
        'accelerator' => 'Accelerator',
        'incubator' => 'Incubator',
        'development' => 'Development bank',
        'sovereign' => 'Sovereign wealth fund',
    ];

    protected $guarded = ['id'];

    protected $casts = ['last_seen_at' => 'datetime', 'founded' => 'integer', 'aum_usd' => 'integer'];

    public function scopeListed(Builder $query): Builder
    {
        return $query->where('status', 'active')->where('last_seen_at', '>=', now()->subDays(45));
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? 'Investor';
    }

    public function getWebsiteHostAttribute(): ?string
    {
        return $this->website ? preg_replace('/^www\./', '', (string) parse_url($this->website, PHP_URL_HOST)) : null;
    }
}
