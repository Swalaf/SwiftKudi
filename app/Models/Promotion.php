<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * An owner-run promotion: an affiliate link (SwiftKudi may earn a commission) or a sponsored card
 * a business paid SwiftKudi for directly. Shown in fixed slots, always labelled, clicks counted.
 */
class Promotion extends Model
{
    public const KINDS = ['sponsored' => 'Sponsored (a business paid for the slot)', 'affiliate' => 'Affiliate (commission on purchases)'];
    public const PLACEMENTS = ['find_work' => 'Top of Find work', 'dashboard' => 'Member dashboard', 'affiliate_page' => 'Affiliate marketplace page'];

    protected $fillable = ['kind', 'title', 'description', 'url', 'sponsor_name', 'placement', 'is_active', 'starts_at', 'ends_at'];

    protected $casts = ['is_active' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];

    /** Active, within its dates, for one slot. */
    public function scopeLive($query, string $placement)
    {
        return $query->where('placement', $placement)->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }
}
