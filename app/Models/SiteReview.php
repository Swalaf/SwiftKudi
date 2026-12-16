<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * A member's review of SwiftKudi. Written only by signed-in members (one each), and shown
 * publicly only after an admin approves it. Nothing here is invented or seeded.
 */
class SiteReview extends Model
{
    public const STATUSES = ['pending', 'approved', 'hidden'];

    public const ROLES = [
        'job-seeker' => 'Job seeker',
        'freelancer' => 'Freelancer',
        'provider' => 'Artisan or professional',
        'employer' => 'Employer or client',
        'founder' => 'Founder or NGO',
    ];

    public const HOME_CACHE_KEY = 'home:reviews:v1';

    protected $fillable = ['user_id', 'rating', 'role', 'comment', 'status', 'approved_at'];

    protected $casts = ['rating' => 'integer', 'approved_at' => 'datetime'];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::HOME_CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::HOME_CACHE_KEY));
    }

    /** Validation for writing a review, shared by the website and the app API. */
    public static function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'role' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(self::ROLES))],
            'comment' => ['required', 'string', 'min:20', 'max:600'],
        ];
    }

    /** Editing sends the review back for approval so what is shown was always checked. */
    public static function submit(int $userId, array $data): self
    {
        return self::updateOrCreate(
            ['user_id' => $userId],
            $data + ['status' => 'pending', 'approved_at' => null]
        );
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    /** "Aisha B." — first name and last initial, never the full name or email. */
    public function getAuthorNameAttribute(): string
    {
        $parts = preg_split('/\s+/', trim((string) optional($this->user)->name)) ?: [];
        $first = Str::ucfirst(Str::lower($parts[0] ?? 'Member'));
        $last = count($parts) > 1 ? ' '.Str::upper(Str::substr(end($parts), 0, 1)).'.' : '';
        return $first.$last;
    }

    public function getRoleLabelAttribute(): ?string
    {
        return self::ROLES[$this->role] ?? null;
    }

    /** Average and count over every approved review, plus the newest few for the homepage. */
    public static function summary(int $take = 3): array
    {
        return Cache::remember(self::HOME_CACHE_KEY, now()->addMinutes(10), function () use ($take) {
            $approved = self::query()->approved();
            return [
                'count' => (clone $approved)->count(),
                'average' => round((float) (clone $approved)->avg('rating'), 1),
                'latest' => (clone $approved)->with('user:id,name')->latest('approved_at')->limit($take)->get(),
            ];
        });
    }
}
