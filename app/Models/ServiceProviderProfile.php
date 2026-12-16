<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceProviderProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'provider_kind',
        'user_id',
        'slug',
        'professional_title',
        'is_available',
        'availability_note',
        'hourly_rate',
        'bio',
        'skills',
        'languages',
        'education',
        'work_experience',
        'portfolio_links',
        'certifications',
        'total_orders_completed',
        'average_rating',
        'total_reviews',
        'profile_views',
        'country_code',
        'region',
        'city',
        'currency_code',
        'timezone',
        'works_remotely',
        'service_countries',
        'experience_level',
        'years_experience',
        'rate_min',
        'rate_max',
        'rate_unit',
        'whatsapp',
        'public_email',
        'linkedin_url',
    ];

    protected $casts = [
        'hourly_rate' => 'decimal:2',
        'skills' => 'array',
        'languages' => 'array',
        'education' => 'array',
        'work_experience' => 'array',
        'portfolio_links' => 'array',
        'certifications' => 'array',
        'is_available' => 'boolean',
        'average_rating' => 'decimal:2',
        'works_remotely' => 'boolean',
        'service_countries' => 'array',
        'rate_min' => 'decimal:2',
        'rate_max' => 'decimal:2',
        'hidden_at' => 'datetime',
        'featured_until' => 'datetime',
    ];

    public const LEVELS = ['entry' => 'Entry level', 'intermediate' => 'Intermediate', 'expert' => 'Expert', 'senior' => 'Senior professional'];
    public const YEARS = ['0-1' => 'Under 1 year', '1-2' => '1–2 years', '3-5' => '3–5 years', '5+' => '5+ years'];
    public const RATE_UNITS = ['project' => 'project', 'hour' => 'hour', 'day' => 'day', 'job' => 'job'];

    /** "₦10,000 – ₦20,000 / project", "From ₦5,000 / hour", or null. */
    public function rateLabel(): ?string
    {
        $min = (float) ($this->rate_min ?: 0);
        $max = (float) ($this->rate_max ?: 0);
        $unit = self::RATE_UNITS[$this->rate_unit] ?? 'project';
        if ($min <= 0 && $max <= 0) {
            return (float) $this->hourly_rate > 0 ? 'From ₦' . number_format((float) $this->hourly_rate) . ' / hour' : null;
        }
        if ($min > 0 && $max > $min) {
            return '₦' . number_format($min) . ' – ₦' . number_format($max) . ' / ' . $unit;
        }

        return 'From ₦' . number_format(max($min, $max)) . ' / ' . $unit;
    }

    /** Short form for tight spaces: "From ₦10,000". */
    public function rateShortLabel(): ?string
    {
        $from = (float) ($this->rate_min ?: $this->rate_max ?: $this->hourly_rate ?: 0);

        return $from > 0 ? 'From ₦' . number_format($from) : null;
    }

    public function place(): ?string
    {
        $parts = array_filter([$this->city, $this->region]);

        return $parts ? implode(', ', $parts) : null;
    }

    /** wa.me link from a Nigerian or international number, or null. */
    public function whatsappUrl(?string $message = null): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->whatsapp);
        if (strlen($digits) < 10) {
            return null;
        }
        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            $digits = '234' . substr($digits, 1);
        }

        return 'https://wa.me/' . $digits . ($message ? '?text=' . rawurlencode($message) : '');
    }

    /**
     * Get the user
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get services by this provider
     */
    public function services(): HasMany
    {
        return $this->hasMany(ProfessionalService::class, 'user_id', 'user_id');
    }

    /**
     * Get active services count
     */
    public function activeServicesCount(): int
    {
        return $this->services()->where('status', ProfessionalService::STATUS_ACTIVE)->count();
    }

    /**
     * Scope to only available providers
     */
    public function scopeAvailable($query)
    {
        return $query->where('is_available', true)->whereNull('hidden_at');
    }

    /** Shortest bio that counts as "filled in". */
    public const MIN_BIO = 40;

    /**
     * Profiles anyone can find: available, not hidden by an admin, and filled in enough to be
     * useful (title, a real bio, at least one skill, and a state or remote work). Photos are
     * encouraged but not required; profiles with one are listed first.
     */
    public function scopePubliclyListed($query)
    {
        return $query->available()
            ->whereNotNull('slug')->where('slug', '!=', '')
            ->whereNotNull('professional_title')->where('professional_title', '!=', '')
            ->whereRaw('LENGTH(TRIM(COALESCE(bio, \'\'))) >= ?', [self::MIN_BIO])
            ->whereNotNull('skills')->whereNotIn('skills', ['[]', '', 'null', '{}'])
            ->where(fn ($q) => $q->where(fn ($r) => $r->whereNotNull('region')->where('region', '!=', ''))->orWhere('works_remotely', true));
    }

    /** What is still needed before this profile can go public, in plain words. Empty when ready. */
    public function missingForPublic(): array
    {
        $skills = collect($this->skills ?? [])->filter();

        return array_keys(array_filter([
            'a professional title' => trim((string) $this->professional_title) === '',
            'a short bio (at least ' . self::MIN_BIO . ' characters)' => mb_strlen(trim((string) $this->bio)) < self::MIN_BIO,
            'at least one skill' => $skills->isEmpty(),
            'your state (or tick "I work remotely")' => trim((string) $this->region) === '' && !$this->works_remotely,
        ]));
    }

    public function isPublic(): bool
    {
        return $this->is_available && !$this->hidden_at && $this->slug && !$this->missingForPublic();
    }

    /**
     * Scope to filter by skill
     */
    public function scopeWithSkill($query, string $skill)
    {
        return $query->where('skills', 'like', "%{$skill}%");
    }

    /**
     * Scope to order by rating
     */
    public function scopeTopRated($query)
    {
        return $query->orderBy('average_rating', 'desc');
    }

    public function getProfileCompletionAttribute(): int
    {
        $checks = [
            !empty($this->professional_title),
            !empty($this->bio),
            !empty($this->skills),
            !empty($this->hourly_rate),
            !empty($this->languages),
            !empty($this->portfolio_links),
        ];

        return (int) round((collect($checks)->filter()->count() / count($checks)) * 100);
    }

    public function formatMoney($amount, int $decimals = 0): string
    {
        $currency = strtoupper($this->currency_code ?: 'NGN');
        $symbols = ['NGN' => '₦', 'USD' => '$', 'EUR' => '€', 'GBP' => '£', 'JPY' => '¥'];

        return ($symbols[$currency] ?? $currency . ' ') . number_format((float) $amount, $decimals);
    }

    public function getLocationLabelAttribute(): string
    {
        if ($this->works_remotely) {
            return 'Works remotely';
        }

        return implode(', ', array_filter([$this->city, $this->region, $this->country_code])) ?: 'Location not specified';
    }
}
