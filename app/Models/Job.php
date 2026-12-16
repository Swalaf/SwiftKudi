<?php

namespace App\Models;

use App\Models\Concerns\HasGlobalDiscovery;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Job extends Model
{
    use HasFactory, HasGlobalDiscovery;

    protected $fillable = [
        'slug',
        'user_id',
        'category_id',
        'title',
        'description',
        'requirements',
        'benefits',
        'job_type',
        'experience_level',
        'budget_min',
        'budget_max',
        'duration',
        'location',
        'status',
        'expires_at',
        'published_at',
        'views_count',
        'applications_count',
        'positions_available',
        'listing_origin', 'country_code', 'region', 'city', 'currency_code',
        'language_code', 'delivery_mode', 'source_name', 'source_url',
        'source_reference', 'source_checked_at', 'source_expires_at',
        'external_provider_name', 'external_contact_url', 'is_claimed',
        'claimed_at', 'affiliate_network', 'affiliate_url',
        'affiliate_disclosure', 'source_metadata',
    ];

    protected $casts = [
        'budget_min' => 'decimal:2',
        'budget_max' => 'decimal:2',
        'expires_at' => 'datetime',
        'urgent_until' => 'datetime',
        'applicants_unlocked_at' => 'datetime',
        'published_at' => 'datetime',
        'views_count' => 'integer',
        'applications_count' => 'integer',
        'positions_available' => 'integer',
        'requirements' => 'array',
        'benefits' => 'array',
        'source_checked_at' => 'datetime',
        'source_expires_at' => 'datetime',
        'claimed_at' => 'datetime',
        'is_claimed' => 'boolean',
        'affiliate_disclosure' => 'boolean',
        'source_metadata' => 'array',
        'has_contact' => 'boolean',
    ];


    protected static function booted(): void
    {
        // Indexed copy of "this listing publishes a business contact", so pages never scan JSON.
        static::saving(function (Job $job) {
            $job->has_contact = (($job->source_metadata['contact_policy'] ?? null) === 'public_business_contact');
        });
        static::created(function (Job $job) {
            if (!$job->slug) {
                $job->forceFill(['slug' => Str::limit(Str::slug($job->title) ?: 'job', 190, '') . '-' . $job->id])->saveQuietly();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function resolveRouteBinding($value, $field = null)
    {
        $query = $this->newQuery();
        return ctype_digit((string) $value)
            ? $query->whereKey((int) $value)->first()
            : $query->where($field ?: 'slug', $value)->first();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MarketplaceCategory::class, 'category_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class, 'job_id');
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(JobBookmark::class, 'job_id');
    }

    /** Select the gig lane before applying feed limits, so employment imports cannot bury member projects. */
    public function scopeGigListings($query)
    {
        return $query->where(function ($lane) {
            $lane->where('source_metadata->opportunity_kind', 'gig')
                ->orWhere(function ($native) {
                    $native->where(function ($kind) {
                        $kind->whereNull('source_metadata->opportunity_kind')->orWhere('source_metadata->opportunity_kind', '');
                    })->where(function ($origin) {
                        $origin->whereNull('listing_origin')->orWhereNotIn('listing_origin', ['external','affiliate','partner']);
                    })->where('job_type', 'contract');
                });
        });
    }

    /**
     * Rows a visitor could actually be shown: member posts, plus imported listings that are
     * recent and recently re-checked (the same rule DiscoveryFeed::eligible applies). Filtering
     * here keeps pages from loading thousands of stale imports only to discard them.
     */
    public function scopeDiscoverable($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('listing_origin')
                ->orWhereNotIn('listing_origin', [self::ORIGIN_EXTERNAL, self::ORIGIN_AFFILIATE, self::ORIGIN_PARTNER])
                ->orWhere(function ($e) {
                    $e->where('published_at', '>=', now()->subDays(7))
                        ->where('published_at', '<=', now()->addMinutes(5))
                        ->where('source_checked_at', '>=', now()->subHours(48));
                    // Contact-only mode shows imports only when they publish a business contact,
                    // unless work listings may link out to their source (members sign in first).
                    if (\App\Services\ListingContactExtractor::jobsNeedContact()) {
                        $e->where('has_contact', true);
                    }
                });
        });
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }

    public function scopeExpired($query)
    {
        return $query->where('expires_at', '<=', now());
    }

    public function getBudgetRangeAttribute()
    {
        if ($this->budget_min == $this->budget_max) {
            return $this->formatMoney($this->budget_min);
        }
        return $this->formatMoney($this->budget_min) . ' - ' . $this->formatMoney($this->budget_max);
    }

    public function getIsExpiredAttribute()
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    public function getTypeLabelAttribute()
    {
        $types = [
            'full-time' => 'Full Time',
            'full_time' => 'Full Time',
            'part-time' => 'Part Time',
            'part_time' => 'Part Time',
            'contract' => 'Contract',
            'internship' => 'Internship',
        ];
        return $types[$this->job_type] ?? ucfirst($this->job_type);
    }

    public function getLevelLabelAttribute()
    {
        $levels = [
            'entry' => 'Entry Level',
            'intermediate' => 'Intermediate',
            'expert' => 'Expert',
        ];
        return $levels[$this->experience_level] ?? ($this->experience_level ? ucfirst($this->experience_level) : 'Any level');
    }

    public function getHiredCountAttribute()
    {
        return $this->applications()->where('status', 'hired')->count();
    }

    public function getPositionsRemainingAttribute()
    {
        return max(0, $this->positions_available - $this->hired_count);
    }

    public function getIsFullyHiredAttribute()
    {
        return $this->positions_remaining <= 0;
    }

    public function hiredApplications()
    {
        return $this->hasMany(JobApplication::class, 'job_id')->where('status', 'hired');
    }

    /** Imported listings show only a short summary: the full text belongs to the original poster. */
    public const EXTERNAL_SUMMARY_LENGTH = 400;

    public function publicDescription(): string
    {
        $text = \App\Support\PlainText::from((string) $this->description);
        // An imported poster's email or phone is reached only through the contact button, never the text.
        if ($this->is_external) $text = \App\Services\ListingContactExtractor::redact($text);
        return $this->is_external ? \Illuminate\Support\Str::limit(preg_replace('/\s+/u', ' ', $text), self::EXTERNAL_SUMMARY_LENGTH) : $text;
    }

    /** Imported requirement and benefit lists are trimmed the same way. */
    public function publicList($items): array
    {
        $items = array_values(array_filter((array) $items, 'is_scalar'));
        if (!$this->is_external) return $items;
        return array_map(fn ($i) => \Illuminate\Support\Str::limit((string) $i, 140), array_slice($items, 0, 5));
    }
}
