<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::creating(function (self $user): void {
            if ($user->isAdmin() && empty($user->email_verified_at)) {
                $user->email_verified_at = now();
            }

            $isGoogleLinked = ($user->provider === 'google') || !empty($user->google_id) || (($user->provider ?? null) === 'google' && !empty($user->provider_id));
            if ($isGoogleLinked && empty($user->email_verified_at)) {
                $user->email_verified_at = now();
            }
        });

        static::updating(function (self $user): void {
            if ($user->isAdmin() && empty($user->email_verified_at)) {
                $user->email_verified_at = now();
            }

            $isGoogleLinked = ($user->provider === 'google') || !empty($user->google_id) || (($user->provider ?? null) === 'google' && !empty($user->provider_id));
            if ($isGoogleLinked && empty($user->email_verified_at)) {
                $user->email_verified_at = now();
            }

            // Setup quest: each first-time milestone earns XP, shown to the member as a reward.
            foreach (self::SETUP_REWARDS as $flag => [$points, $label]) {
                if ($user->isDirty($flag) && $user->{$flag} && !$user->getOriginal($flag)) {
                    $user->experience_points = (int) $user->experience_points + $points;
                    $user->level = $user->getCurrentLevel();
                    if (app()->bound('session') && !app()->runningInConsole()) {
                        session()->flash('xp_gain', ['points' => $points, 'label' => $label, 'level' => $user->level]);
                    }
                }
            }
        });
    }

    /** flag => [XP, what the member achieved] */
    public const SETUP_REWARDS = [
        'freelancer_profile_completed' => [40, 'Profile complete'],
        'freelancer_service_created' => [60, 'First service listed'],
        'first_task_created' => [60, 'First task posted'],
        'digital_product_uploaded' => [60, 'First product published'],
        'growth_listing_created' => [60, 'First listing published'],
        'buyer_onboarding_completed' => [30, 'Interests picked'],
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'google_id',
        'avatar',
        'provider',
        'provider_id',
        'phone',
        'password',
        'level',
        'experience_points',
        'daily_streak',
        'last_activity_at',
        'referral_code',
        'referred_by',
        'trial_ends_at',
        'is_admin',
        'is_suspended',
        'suspended_at',
        'suspension_reason',
        'admin_role_id',
        'account_type',
        'activation_paid',
        'initial_task_completed',
        'discovery_country', 'onboarding_goal', 'primary_trade', 'provider_kind', 'state', 'city',
        'onboarding_started_at',
        'onboarding_completed',
        'onboarding_completed_at',
        'has_completed_mandatory_creation',
        'task_creation_unlocked_at',
        'total_created_task_budget',
        'first_task_created',
        'buyer_categories_selected',
        'buyer_onboarding_completed',
        'freelancer_profile_completed',
        'freelancer_service_created',
        'digital_product_uploaded',
        'growth_listing_created',
        'earner_features',
        // Missing fields from casts
        'referral_task_completed',
        'referral_task_skipped',
        'freelancer_activation_paid',
        'digital_activation_paid',
        'growth_activation_paid',
'buyer_features',
         'task_creator_features',
'freelancer_features',
         'digital_seller_features',
         'growth_seller_features',
         // Marketplace fields
         'university_id',
         'campus',
         'faculty',
         'year_of_study',
         'marketplace_avatar',
         'seller_rating',
         'seller_rating_count',
         'marketplace_seller_verified',
         'marketplace_bio',
         'marketplace_contact_preferences',
     ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'verified_at' => 'datetime',
        'pass_expires_at' => 'datetime',
        'business_until' => 'datetime',
        'employer_verified_at' => 'datetime',
        'email_verified_at' => 'datetime',
        'level' => 'integer',
        'experience_points' => 'integer',
        'daily_streak' => 'integer',
        'last_activity_at' => 'datetime',
        'trial_ends_at' => 'datetime',
        'is_admin' => 'boolean',
        'is_suspended' => 'boolean',
        'suspended_at' => 'datetime',
        'activation_paid' => 'boolean',
        'initial_task_completed' => 'boolean',
        'onboarding_started_at' => 'datetime',
        'onboarding_completed' => 'boolean',
        'onboarding_completed_at' => 'datetime',
        'has_completed_mandatory_creation' => 'boolean',
        'task_creation_unlocked_at' => 'datetime',
        'total_created_task_budget' => 'decimal:2',
        'first_task_created' => 'boolean',
        'referral_task_completed' => 'boolean',
        'referral_task_skipped' => 'boolean',
        'earner_features' => 'array',
        'freelancer_activation_paid' => 'boolean',
        'freelancer_profile_completed' => 'boolean',
        'freelancer_service_created' => 'boolean',
        'digital_activation_paid' => 'boolean',
        'digital_product_uploaded' => 'boolean',
        'growth_activation_paid' => 'boolean',
'growth_listing_created' => 'boolean',
         'buyer_categories_selected' => 'array',
         'buyer_onboarding_completed' => 'boolean',
         'buyer_features' => 'array',
         'task_creator_features' => 'array',
         'freelancer_features' => 'array',
         'digital_seller_features' => 'array',
         'growth_seller_features' => 'array',
         // Marketplace fields
         'university_id' => 'integer',
         'seller_rating' => 'decimal:2',
         'seller_rating_count' => 'integer',
         'marketplace_seller_verified' => 'boolean',
         'marketplace_contact_preferences' => 'array',
     ];

    /**
     * Get buyer's selected categories
     */
    public function notificationPreference()
    {
        return $this->hasOne(NotificationPreference::class);
    }

    public function clientContracts()
    {
        return $this->hasMany(Contract::class, 'client_id');
    }

    public function freelancerContracts()
    {
        return $this->hasMany(Contract::class, 'freelancer_id');
    }

    public function getBuyerCategories(): array
    {
        return $this->buyer_categories_selected ?? [];
    }

    /**
     * Check if buyer has access to a specific category
     */
    public function hasBuyerCategoryAccess(int $categoryId): bool
    {
        // Non-buyers see all categories
        if ($this->account_type !== 'buyer') {
            return true;
        }

        $categories = $this->getBuyerCategories();
        return in_array($categoryId, $categories);
    }

    /**
     * Set buyer's selected categories
     */
    public function setBuyerCategories(array $categoryIds): void
    {
        $this->buyer_categories_selected = $categoryIds;
        $this->buyer_onboarding_completed = true;
        $this->save();
    }

    public function hasFreelancerAccess(): bool
    {
        if ($this->account_type !== 'freelancer') {
            return true;
        }

        return $this->freelancer_activation_paid
            && $this->freelancer_profile_completed
            && $this->freelancer_service_created;
    }

    public function hasDigitalProductAccess(): bool
    {
        if ($this->account_type !== 'digital_seller') {
            return true;
        }

        return $this->digital_activation_paid
            && $this->digital_product_uploaded;
    }

    public function hasGrowthAccess(): bool
    {
        if ($this->account_type !== 'growth_seller') {
            return true;
        }

        return $this->growth_activation_paid
            && $this->growth_listing_created;
    }

    public function getFeatureFieldName(): ?string
    {
        return match ($this->account_type) {
            'earner' => 'earner_features',
            'buyer' => 'buyer_features',
            'task_creator' => 'task_creator_features',
            'freelancer' => 'freelancer_features',
            'digital_seller' => 'digital_seller_features',
            'growth_seller' => 'growth_seller_features',
            default => null,
        };
    }

    public function normalizeFeatureKey(string $feature): string
    {
        $aliases = config('features.feature_aliases', []);
        return $aliases[$feature] ?? $feature;
    }

    public function getFeatureMap(): array
    {
        $field = $this->getFeatureFieldName();
        return $field ? ($this->{$field} ?? []) : [];
    }

    public function getFeatureExpiry(string $feature): ?\Illuminate\Support\Carbon
    {
        $feature = $this->normalizeFeatureKey($feature);
        $features = $this->getFeatureMap();
        $expires = $features[$feature]['expires_at'] ?? null;

        return $expires ? \Illuminate\Support\Carbon::parse($expires) : null;
    }

     public function hasFeatureAccess(string $feature): bool
     {
         // Admins have unlimited access to all features
         if ($this->isAdmin()) {
             return true;
         }

         // Free to start (default): members can offer services, sell and create tasks without an
         // unlock fee; SwiftKudi earns from commissions, task funding and optional extras instead.
         // Admin setting `feature_access_mode` = "paid" restores the per-feature unlock fees.
         if (SystemSetting::get('feature_access_mode', 'open') !== 'paid') {
             return true;
         }

         $feature = $this->normalizeFeatureKey($feature);
         $expiry = $this->getFeatureExpiry($feature);

         return $expiry ? $expiry->isFuture() : false;
     }

    public function unlockFeature(string $feature, int $months = 3): void
    {
        $feature = $this->normalizeFeatureKey($feature);
        $features = $this->getFeatureMap();
        $currentExpiry = $this->getFeatureExpiry($feature);

        $from = $currentExpiry && $currentExpiry->isFuture() ? $currentExpiry : now();
        $newExpiry = $from->copy()->addMonths($months);

        $features[$feature] = [
            'unlocked_at' => now()->toDateTimeString(),
            'expires_at' => $newExpiry->toDateTimeString(),
        ];

        $field = $this->getFeatureFieldName();
        if ($field) {
            $this->{$field} = $features;
            $this->save();
        }
    }

    public function hasEarnerFeature(string $feature): bool
    {
        return $this->hasFeatureAccess($feature);
    }

    public function getEarnerFeatureExpiry(string $feature): ?\Illuminate\Support\Carbon
    {
        return $this->getFeatureExpiry($feature);
    }

    public function unlockEarnerFeature(string $feature, int $months = 3): void
    {
        $this->unlockFeature($feature, $months);
    }

    public function isSuspended(): bool
    {
        return (bool) $this->is_suspended;
    }

    public function suspend(?string $reason = null): void
    {
        $this->forceFill([
            'is_suspended' => true,
            'suspended_at' => now(),
            'suspension_reason' => $reason,
        ])->save();
    }

    public function unsuspend(): void
    {
        $this->forceFill([
            'is_suspended' => false,
            'suspended_at' => null,
            'suspension_reason' => null,
        ])->save();
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new \App\Notifications\VerifyEmailNotification());
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\ResetPasswordNotification($token));
    }

    /**
     * Level thresholds for experience points
     */
    public const LEVEL_THRESHOLDS = [
        1 => 0,
        2 => 100,
        3 => 300,
        4 => 600,
        5 => 1000,
        6 => 1500,
        7 => 2500,
        8 => 4000,
        9 => 6000,
        10 => 10000,
    ];

    /**
     * Daily streak rewards
     */
    public const STREAK_REWARD_DAYS = [3, 7, 14, 30]; // Days that give rewards
    public const STREAK_REWARD_AMOUNTS = [
        3 => 50,   // ₦50 for 3-day streak
        7 => 100,  // ₦100 for 7-day streak
        14 => 200, // ₦200 for 14-day streak
        30 => 500, // ₦500 for 30-day streak
    ];

    /**
     * Relationship: Wallet
     */
    public function wallet()
    {
        return $this->hasOne(Wallet::class);
    }

    /** Identity checked by SwiftKudi (paid Verified badge). */
    /** Uploaded photo first, then the Google picture; null when the member has neither. */
    public function photoUrl(): ?string
    {
        if ($this->marketplace_avatar) {
            $url = \App\Support\PublicMedia::url($this->marketplace_avatar, 'person');
            if (!str_contains($url, '/images/fallbacks/')) {
                return $url;
            }
        }

        return $this->avatar && preg_match('~^https://~i', $this->avatar) ? $this->avatar : null;
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    public function boosts()
    {
        return $this->hasMany(UserBoost::class);
    }

    public function verifications()
    {
        return $this->hasMany(UserVerification::class);
    }

    // =============================================
    // BUYER FEATURE METHODS
    // =============================================

    /**
     * Check if buyer has access to a specific feature
     */
    public function hasBuyerFeature(string $feature): bool
    {
        return $this->hasFeatureAccess($feature);
    }

    public function getBuyerFeatureExpiry(string $feature): ?\Illuminate\Support\Carbon
    {
        return $this->getFeatureExpiry($feature);
    }

    public function unlockBuyerFeature(string $feature, int $months = 3): void
    {
        $this->unlockFeature($feature, $months);
    }

    // =============================================
    // TASK CREATOR FEATURE METHODS
    // =============================================

    public function hasTaskCreatorFeature(string $feature): bool
    {
        return $this->hasFeatureAccess($feature);
    }

    public function getTaskCreatorFeatureExpiry(string $feature): ?\Illuminate\Support\Carbon
    {
        return $this->getFeatureExpiry($feature);
    }

    public function unlockTaskCreatorFeature(string $feature, int $months = 3): void
    {
        $this->unlockFeature($feature, $months);
    }

    // =============================================
    // FREELANCER FEATURE METHODS
    // =============================================

    public function hasFreelancerFeature(string $feature): bool
    {
        return $this->hasFeatureAccess($feature);
    }

    public function getFreelancerFeatureExpiry(string $feature): ?\Illuminate\Support\Carbon
    {
        return $this->getFeatureExpiry($feature);
    }

    public function unlockFreelancerFeature(string $feature, int $months = 3): void
    {
        $this->unlockFeature($feature, $months);
    }

    // =============================================
    // ACCESS GATE METHODS
    // =============================================

    /**
     * Check if user can access a feature with unlock guidance.
     * Returns array with access status and unlock information.
     */
    public function checkFeatureAccess(string $feature, ?string $context = null): array
    {
        return app(\App\Services\AccessGateService::class)->checkFeatureAccess($this, $feature, $context);
    }

    /**
     * Check if user can access a feature (boolean only).
     */
    public function canAccessFeature(string $feature, ?string $context = null): bool
    {
        $accessCheck = $this->checkFeatureAccess($feature, $context);
        return $accessCheck['can_access'];
    }

// =============================================
     // MARKETPLACE METHODS
     // =============================================

     /**
      * Relationship: Marketplace Listings this user created
      */
     public function marketplaceListings()
     {
         return $this->hasMany(\App\Models\Marketplace\MarketplaceListing::class, 'user_id');
     }

     /**
      * Relationship: Marketplace Orders where this user is the buyer
      */
     public function marketplaceOrders()
     {
         return $this->hasMany(\App\Models\Marketplace\MarketplaceOrder::class, 'buyer_id');
     }

     /**
      * Relationship: Marketplace Orders where this user is the seller
      */
     public function marketplaceOrdersAsSeller()
     {
         return $this->hasMany(\App\Models\Marketplace\MarketplaceOrder::class, 'seller_id');
     }

     /**
      * Relationship: Marketplace Reviews this user received
      */
     public function marketplaceReviewsReceived()
     {
         return $this->hasMany(\App\Models\Marketplace\MarketplaceReview::class, 'reviewed_id');
     }

     /**
      * Relationship: Marketplace Reviews this user wrote
      */
     public function marketplaceReviewsWritten()
     {
         return $this->hasMany(\App\Models\Marketplace\MarketplaceReview::class, 'reviewer_id');
     }

     /**
      * Relationship: Marketplace Favourites
      */
     public function marketplaceFavourites()
     {
         return $this->hasMany(\App\Models\Marketplace\MarketplaceFavourite::class, 'user_id');
     }

     /**
      * Relationship: Marketplace Conversations
      */
     public function marketplaceConversations()
     {
         return $this->hasMany(\App\Models\MarketplaceConversation::class, 'buyer_id')
             ->orWhere('seller_id', $this->id);
     }

     /**
      * Check if user has a premium marketplace seller subscription
      */
     public function marketplaceSellerVerified(): bool
     {
         return (bool) $this->marketplace_seller_verified;
     }

     /**
      * Get seller rating for marketplace
      */
     public function getSellerRating(): float
     {
         return $this->seller_rating ?? 0.0;
     }

     /**
      * Get seller rating count
      */
     public function getSellerRatingCount(): int
     {
         return $this->seller_rating_count ?? 0;
     }

     /**
      * Check if user is a premium marketplace seller
      */
     public function isPremiumSeller(): bool
     {
         return \App\Models\UserSubscription::where('user_id', $this->id)
             ->where('status', 'active')
             ->where('expires_at', '>', now())
             ->where('metadata->marketplace_plan', true)
             ->exists();
     }

     // =============================================
     // DIGITAL SELLER FEATURE METHODS
     // =============================================

    public function hasDigitalSellerFeature(string $feature): bool
    {
        return $this->hasFeatureAccess($feature);
    }

    public function getDigitalSellerFeatureExpiry(string $feature): ?\Illuminate\Support\Carbon
    {
        return $this->getFeatureExpiry($feature);
    }

    public function unlockDigitalSellerFeature(string $feature, int $months = 3): void
    {
        $this->unlockFeature($feature, $months);
    }

    // =============================================
    // GROWTH SELLER FEATURE METHODS
    // =============================================

    public function hasGrowthSellerFeature(string $feature): bool
    {
        return $this->hasFeatureAccess($feature);
    }

    public function getGrowthSellerFeatureExpiry(string $feature): ?\Illuminate\Support\Carbon
    {
        return $this->getFeatureExpiry($feature);
    }

    public function unlockGrowthSellerFeature(string $feature, int $months = 3): void
    {
        $this->unlockFeature($feature, $months);
    }

    /**
     * Public freelancer marketplace profile.
     */
    public function freelancerProfile()
    {
        return $this->hasOne(ServiceProviderProfile::class, 'user_id');
    }

    /**
     * Relationship: Web Push Subscriptions
     */
    public function pushSubscriptions()
    {
        return $this->hasMany(PushSubscription::class);
    }

    /**
     * Relationship: Referrals (users this user referred)
     */
    public function referrals()
    {
        return $this->hasMany(Referral::class, 'user_id'); // referrals.user_id is the member who referred
    }

    /**
     * Relationship: Referred by
     */
    public function referredBy()
    {
        return $this->belongsTo(User::class, 'referred_by');
    }

    /**
     * Relationship: Tasks created by this user
     */
    public function tasks()
    {
        return $this->hasMany(Task::class, 'user_id');
    }

    /**
     * Relationship: Task completions
     */
    public function taskCompletions()
    {
        return $this->hasMany(TaskCompletion::class, 'user_id');
    }

    /**
     * Backwards-compatible alias for older snake_case relation calls used in some views.
     * Allows calls like $user->task_completions() to continue working until views are fully updated.
     */
    public function task_completions()
    {
        return $this->taskCompletions();
    }

    /**
     * Relationship: Badges earned
     */
    public function badges()
    {
        return $this->belongsToMany(Badge::class, 'user_badges')
            ->withPivot('earned_at')
            ->using(UserBadge::class);
    }

    /**
     * Relationship: Withdrawals
     */
    public function withdrawals()
    {
        return $this->hasMany(Withdrawal::class, 'user_id');
    }

    /**
     * Relationship: Wallet ledger entries
     */
    public function ledgerEntries()
    {
        return $this->hasMany(WalletLedger::class, 'user_id');
    }

    /**
     * Relationship: Notifications
     */
    public function notifications()
    {
        return $this->hasMany(Notification::class, 'user_id');
    }

    /**
     * Relationship: Unread notifications
     */
    public function unreadNotifications()
    {
        return $this->hasMany(Notification::class, 'user_id')
            ->where('is_read', false);
    }

    /**
     * Relationship: Admin Role
     */
    public function adminRole()
    {
        return $this->belongsTo(AdminRole::class, 'admin_role_id');
    }

    /**
     * Check if user is an admin
     */
    public function isAdmin(): bool
    {
        return $this->is_admin === true || $this->adminRole !== null;
    }

    /**
     * Check if user is a super admin
     */
    public function isSuperAdmin(): bool
    {
        if (!$this->is_admin) {
            return false;
        }
        
        // Check if user has super_admin role
        if ($this->adminRole && $this->adminRole->name === AdminRole::ROLE_SUPER_ADMIN) {
            return true;
        }
        
        // Fallback: if is_admin is true but no role, treat as super admin
        return true;
    }

    /**
     * Check if user has a specific permission
     */
    public function hasPermission(string $permission): bool
    {
        if (!$this->isAdmin()) {
            return false;
        }
        
        // Super admin has all permissions
        if ($this->isSuperAdmin()) {
            return true;
        }
        
        return $this->adminRole && $this->adminRole->hasPermission($permission);
    }

    /**
     * Generate a unique referral code
     *
     * Accepts an optional preferred string (for example a username) to produce
     * a human-friendly code. Falls back to the previous random code when a
     * friendly base cannot be derived.
     *
     * @param string|null $preferred
     * @return string
     */
    public static function generateReferralCode(string $preferred = null): string
    {
        // If a preferred string is provided, sanitize to alphanumeric and use as base
        $base = null;
        if ($preferred) {
            $base = preg_replace('/[^A-Za-z0-9]/', '', strtoupper($preferred));
            $base = substr($base, 0, 8);
        }

        // If no preferred provided, attempt to use the authenticated user's name (if available)
        if (!$base && function_exists('auth') && auth()->check()) {
            $base = preg_replace('/[^A-Za-z0-9]/', '', strtoupper(auth()->user()->name ?? ''));
            $base = substr($base, 0, 8);
        }

        // If we have a human-friendly base, append a short random suffix and ensure uniqueness
        if ($base) {
            do {
                $suffix = strtoupper(substr(md5(uniqid((string) rand(), true)), 0, 4));
                $code = $base . $suffix;
            } while (self::where('referral_code', $code)->exists());

            return $code;
        }

        // Fallback to original behaviour (fully random code)
        do {
            $code = 'ED' . strtoupper(substr(md5(uniqid() . microtime()), 0, 8));
        } while (self::where('referral_code', $code)->exists());

        return $code;
    }

    /**
     * Check if user can perform tasks (activated)
     */
    public function canPerformTasks(): bool
    {
        return $this->wallet && $this->wallet->is_activated;
    }

    /**
     * Check if user can create tasks (has wallet)
     */
    public function canCreateTasks(): bool
    {
        return $this->wallet !== null;
    }

    /**
     * Get current level based on experience points
     */
    public function getCurrentLevel(): int
    {
        $xp = $this->experience_points;
        $level = 1;
        
        foreach (self::LEVEL_THRESHOLDS as $lvl => $threshold) {
            if ($xp >= $threshold) {
                $level = $lvl;
            }
        }
        
        return $level;
    }

    /**
     * Get XP needed for next level
     */
    public function getXpForNextLevel(): ?int
    {
        $currentLevel = $this->getCurrentLevel();
        $nextLevel = $currentLevel + 1;
        
        return self::LEVEL_THRESHOLDS[$nextLevel] ?? null;
    }

    /**
     * Get XP progress to next level
     */
    public function getXpProgress(): array
    {
        $currentLevel = $this->getCurrentLevel();
        $currentThreshold = self::LEVEL_THRESHOLDS[$currentLevel] ?? 0;
        $nextThreshold = self::LEVEL_THRESHOLDS[$currentLevel + 1] ?? $currentThreshold;
        
        $xpInCurrentLevel = $this->experience_points - $currentThreshold;
        $xpNeeded = $nextThreshold - $currentThreshold;
        
        $percentage = $xpNeeded > 0 ? ($xpInCurrentLevel / $xpNeeded) * 100 : 100;
        
        return [
            'current_level' => $currentLevel,
            'next_level' => $currentLevel + 1,
            'xp_current' => $this->experience_points,
            'xp_needed' => $xpNeeded,
            'xp_progress' => $xpInCurrentLevel,
            'percentage' => min(100, $percentage),
        ];
    }

    /**
     * Add experience points and handle level up
     */
    public function addExperience(int $points): bool
    {
        $oldLevel = $this->level;
        $this->experience_points += $points;
        $this->level = $this->getCurrentLevel();
        $this->save();

        // Check for level up notification
        if ($this->level > $oldLevel) {
            $this->sendNotification(
                'Level Up!',
                'Congratulations! You reached Level ' . $this->level . '. New tasks are now available!',
                'level_up'
            );
        }

        // Check for new badges
        $this->checkBadges();

        return $this->level > $oldLevel;
    }

    /**
     * Update daily streak and award rewards
     */
    public function updateDailyStreak(): bool
    {
        $today = now()->startOfDay();
        $lastActivity = $this->last_activity_at ? $this->last_activity_at->startOfDay() : null;
        
        $oldStreak = $this->daily_streak;
        
        if (!$lastActivity) {
            // First activity
            $this->daily_streak = 1;
        } elseif ($lastActivity->isToday()) {
            // Already active today, no change
            return false;
        } elseif ($lastActivity->isYesterday()) {
            // Consecutive day
            $this->daily_streak++;
        } else {
            // Streak broken
            $this->daily_streak = 1;
        }
        
        $this->last_activity_at = now();
        $this->save();

        // Award streak reward if milestone reached
        if (in_array($this->daily_streak, self::STREAK_REWARD_DAYS)) {
            $reward = self::STREAK_REWARD_AMOUNTS[$this->daily_streak];
            $this->awardStreakReward($reward);
        }

        return true;
    }

    /**
     * Award streak reward
     */
    public function awardStreakReward(float $amount): bool
    {
        if (!$this->wallet) {
            return false;
        }

        $this->wallet->addPromoCredit($amount, 'streak_reward');

        $this->sendNotification(
            'Daily Streak Reward! 🎉',
            'You earned ₦' . number_format($amount, 2) . ' promo credit for your ' . $this->daily_streak . '-day streak!',
            'streak_reward'
        );

        return true;
    }

    /**
     * Check and award badges
     */
    public function checkBadges(): array
    {
        $newBadges = [];
        $badges = Badge::all();

        foreach ($badges as $badge) {
            // Skip if already earned
            if ($this->badges->contains($badge)) {
                continue;
            }

            // Check badge requirements
            if ($this->meetsBadgeRequirements($badge)) {
                $this->awardBadge($badge);
                $newBadges[] = $badge;
            }
        }

        return $newBadges;
    }

    /**
     * Check if user meets badge requirements
     */
    public function meetsBadgeRequirements(Badge $badge): bool
    {
        // Live data stores requirements as (sometimes doubly) encoded JSON text; unwrap it safely.
        $requirements = $badge->requirements ?? [];
        for ($i = 0; is_string($requirements) && $i < 3; $i++) {
            $requirements = json_decode($requirements, true);
        }
        if (!is_array($requirements)) {
            return false;
        }

        foreach ($requirements as $type => $value) {
            switch ($type) {
                case 'tasks_completed':
                    if ($this->taskCompletions()->approved()->count() < $value) {
                        return false;
                    }
                    break;
                case 'total_earnings':
                    if (($this->wallet->total_earned ?? 0) < $value) {
                        return false;
                    }
                    break;
                case 'level':
                    if ($this->level < $value) {
                        return false;
                    }
                    break;
                case 'streak':
                    if ($this->daily_streak < $value) {
                        return false;
                    }
                    break;
                case 'referrals':
                    if ($this->referrals()->count() < $value) {
                        return false;
                    }
                    break;
            }
        }

        return true;
    }

    /**
     * Award a badge to user
     */
    public function awardBadge(Badge $badge): bool
    {
        $this->badges()->attach($badge->id, ['earned_at' => now()]);

        $this->sendNotification(
            'New Badge Earned! 🏆',
            'You earned the "' . $badge->name . '" badge!',
            'badge_earned',
            ['badge_id' => $badge->id]
        );

        return true;
    }

    /**
     * Send notification to user
     */
    public function sendNotification(string $title, string $message, string $type = 'info', array $data = []): Notification
    {
        $notification = app(\App\Services\NotificationDispatchService::class)
            ->createInAppNotification($this, $title, $message, $type, $data);

        if ($notification instanceof Notification) {
            return $notification;
        }

        return Notification::create([
            'user_id' => $this->id,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'data' => $data,
            'is_read' => false,
        ]);
    }

    /**
     * Get unread notification count
     */
    public function getUnreadNotificationCount(): int
    {
        return $this->unreadNotifications()->count();
    }

    /**
     * Mark all notifications as read
     */
    public function markAllNotificationsRead(): bool
    {
        $this->unreadNotifications()->update(['is_read' => true]);
        return true;
    }

    /**
     * Get formatted balance
     */
    public function getFormattedBalance(): array
    {
        if (!$this->wallet) {
            return [
                'withdrawable' => '₦0.00',
                'promo_credit' => '₦0.00',
                'total' => '₦0.00',
            ];
        }
        
        $withdrawable = $this->wallet->withdrawable_balance;
        $promo = $this->wallet->promo_credit_balance;
        
        return [
            'withdrawable' => '₦' . number_format($withdrawable, 2),
            'promo_credit' => '₦' . number_format($promo, 2),
            'total' => '₦' . number_format($withdrawable + $promo, 2),
        ];
    }

    /**
     * Get minimum withdrawal amount
     */
    public static function getMinimumWithdrawal(): int
    {
        return 3000; // ₦3,000
    }

    /**
     * Check if user can withdraw
     */
    public function canWithdraw(): bool
    {
        if (!$this->wallet) {
            return false;
        }

        if (!$this->wallet->is_activated && !\App\Services\OnboardingSettingsService::activationDeferredToWithdrawal()) {
            return false;
        }

        // With deferred activation the one-time fee is taken from this balance first.
        return $this->wallet->withdrawable_balance + $this->wallet->promo_credit_balance >= self::getMinimumWithdrawal() + $this->pendingActivationFee()
            && $this->wallet->withdrawable_balance >= self::getMinimumWithdrawal();
    }

    /**
     * The one-time activation fee still owed (0 once activated or when the account type has none),
     * using the same rules as SwiftKudiService::activateUser, including the referral discount.
     */
    public function pendingActivationFee(): float
    {
        if ($this->wallet && $this->wallet->is_activated) {
            return 0.0;
        }

        $type = $this->account_type ?: 'earner';
        if (!\App\Services\OnboardingSettingsService::isActivationRequired($type)) {
            return 0.0;
        }

        $fee = (float) \App\Services\OnboardingSettingsService::getActivationFee($type);
        if ($fee > 0 && $this->referred_by) {
            $fee = max(0, ($fee * SystemSetting::getNumber('referred_activation_multiplier', 1.0)) - SystemSetting::getNumber('referred_activation_discount', 0));
        }

        return (float) $fee;
    }

    /**
     * Get referrer bonus amount
     */
    public static function getReferrerBonus(): int
    {
        return 500; // ₦500
    }

    /**
     * Get activation fee
     */
    public static function getActivationFee(): int
    {
        return 1000; // ₦1,000
    }

    /**
     * Get referred user activation fee
     */
    public static function getReferredActivationFee(): int
    {
        return 2000; // ₦2,000
    }

    /**
     * Get total earnings
     */
    public function getTotalEarnings(): float
    {
        return $this->wallet->total_earned ?? 0;
    }

    /**
     * Get completed tasks count
     */
    public function getCompletedTasksCount(): int
    {
        return $this->taskCompletions()->approved()->count();
    }

    /**
     * Get leaderboard position
     */
    public function getLeaderboardPosition(): ?int
    {
        $position = self::where('experience_points', '>', $this->experience_points)
            ->count();
        
        return $position + 1;
    }
}
