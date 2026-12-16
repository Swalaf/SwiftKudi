<?php

namespace App\Models;

use App\Models\Concerns\HasGlobalDiscovery;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class ProfessionalService extends Model
{
    use HasFactory, HasGlobalDiscovery;

    protected $fillable = [
        'provider_kind',
        'slug',
        'user_id',
        'title',
        'description',
        'category_id',
        'price',
        'delivery_days',
        'revisions_included',
        'portfolio_links',
        'portfolio_images',
        'status',
        'rejection_reason',
        'is_featured',
        'featured_until',
        'listing_origin', 'country_code', 'region', 'city', 'currency_code',
        'language_code', 'delivery_mode', 'source_name', 'source_url',
        'source_reference', 'source_checked_at', 'source_expires_at',
        'external_provider_name', 'external_contact_url', 'is_claimed',
        'claimed_at', 'affiliate_network', 'affiliate_url',
        'affiliate_disclosure', 'source_metadata',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'portfolio_links' => 'array',
        'portfolio_images' => 'array',
        'is_featured' => 'boolean',
        'featured_until' => 'integer',
        'source_checked_at' => 'datetime',
        'source_expires_at' => 'datetime',
        'claimed_at' => 'datetime',
        'is_claimed' => 'boolean',
        'affiliate_disclosure' => 'boolean',
        'source_metadata' => 'array',
    ];


    protected static function booted(): void
    {
        static::created(function (ProfessionalService $service) {
            if (!$service->slug) {
                $service->forceFill(['slug' => Str::limit(Str::slug($service->title) ?: 'service', 190, '') . '-' . $service->id])->saveQuietly();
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

    // Status constants
    const STATUS_DRAFT = 'draft';
    const STATUS_PENDING = 'pending';
    const STATUS_ACTIVE = 'active';
    const STATUS_PAUSED = 'paused';
    const STATUS_REJECTED = 'rejected';
    const STATUS_DELETED = 'deleted';

    /**
     * Get the user (seller) that owns this service
     */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the category of this service
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProfessionalServiceCategory::class, 'category_id');
    }

    /**
     * Get add-ons for this service
     */
    public function addons(): HasMany
    {
        return $this->hasMany(ProfessionalServiceAddon::class, 'service_id');
    }

    /**
     * Get orders for this service
     */
    public function orders(): HasMany
    {
        return $this->hasMany(ProfessionalServiceOrder::class, 'service_id');
    }

    /**
     * Get reviews for this service through orders
     */
    public function reviews(): HasManyThrough
    {
        return $this->hasManyThrough(
            ProfessionalServiceReview::class,
            ProfessionalServiceOrder::class,
            'service_id', // Foreign key on ProfessionalServiceOrder table
            'order_id',   // Foreign key on ProfessionalServiceReview table
            'id',         // Local key on ProfessionalService table
            'id'          // Local key on ProfessionalServiceOrder table
        );
    }

    /**
     * Get active orders count
     */
    public function activeOrdersCount(): int
    {
        return $this->orders()
            ->whereIn('status', ['paid', 'in_progress', 'delivered', 'revision'])
            ->count();
    }

    /**
     * Check if service is available for new orders
     */
    public function isAvailable(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Get the commission rate from settings
     */
    public static function getCommissionRate(): float
    {
        return (float) SystemSetting::get('professional_service_commission', 10); // Default 10%
    }

    /**
     * Calculate platform commission
     */
    public function calculateCommission(float $amount): float
    {
        $rate = self::getCommissionRate();
        return round($amount * ($rate / 100), 2);
    }

    /**
     * Scope a query to only include active services
     */
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Scope a query to only include services by category
     */
    public function scopeOfCategory($query, $categoryId)
    {
        if (is_string($categoryId)) {
            // If it's a slug, join with categories table
            return $query->whereHas('category', function($q) use ($categoryId) {
                $q->where('slug', $categoryId);
            });
        }
        return $query->where('category_id', (int) $categoryId);
    }

    /**
     * Scope a query to search by title/description
     */
    public function scopeSearch($query, string $search)
    {
        return $query->where(function($q) use ($search) {
            $q->where('title', 'like', "%{$search}%")
              ->orWhere('description', 'like', "%{$search}%");
        });
    }
}
