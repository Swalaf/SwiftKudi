<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketplaceOutboundClick extends Model
{
    protected $fillable = [
        'listing_type', 'listing_id', 'user_id', 'session_hash', 'ip_hash',
        'referrer_host', 'user_agent', 'is_affiliate',
    ];

    protected $casts = ['is_affiliate' => 'boolean'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
