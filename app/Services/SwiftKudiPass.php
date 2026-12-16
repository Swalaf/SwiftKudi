<?php

namespace App\Services;

use App\Models\Job;
use App\Models\JobApplication;
use App\Models\MarketplaceConversation;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Free to start, a small fee to keep going: every member gets one free try of each action that
 * creates value (applying, contacting a provider, posting work) each month, so they feel it work.
 * The next time, the button they press offers a one-tap 7-day Pass (₦200) that unlocks all three.
 * Prices and allowances are admin settings.
 */
class SwiftKudiPass
{
    /** action => [setting key, default monthly allowance, label] */
    public const ACTIONS = [
        'apply' => ['pass_free_applications', 1, 'job and gig applications'],
        'contact' => ['pass_free_contacts', 1, 'new conversations with providers'],
        'post_job' => ['pass_free_job_posts', 1, 'job or gig posts'],
    ];

    public function enabled(): bool
    {
        return SystemSetting::getBool('pass_enabled', true);
    }

    public function weekEnabled(): bool
    {
        return $this->enabled() && SystemSetting::getBool('pass_week_enabled', true);
    }

    public function weekPrice(): float
    {
        return (float) SystemSetting::getNumber('pass_week_price', 200);
    }

    public function weekDays(): int
    {
        return (int) SystemSetting::getNumber('pass_week_days', 7);
    }

    /** Add days to the member's Pass, starting from today or from when the current Pass ends. */
    public function extend(User $user, int $days): void
    {
        $start = $this->isActive($user) ? $user->pass_expires_at : now();
        $user->forceFill(['pass_expires_at' => $start->copy()->addDays($days)])->save();
    }

    public function price(): float
    {
        return (float) SystemSetting::getNumber('pass_price', 500);
    }

    public function days(): int
    {
        return (int) SystemSetting::getNumber('pass_days', 30);
    }

    public function isActive(User $user): bool
    {
        return $user->pass_expires_at && $user->pass_expires_at->isFuture();
    }

    public function allowance(string $action): int
    {
        [$key, $default] = self::ACTIONS[$action];

        return (int) SystemSetting::getNumber($key, $default);
    }

    /** How many of this action the member has used in the current calendar month. */
    public function used(User $user, string $action): int
    {
        $since = now()->startOfMonth();

        $reached = fn () => DB::table('pass_usage')->where('user_id', $user->id)->where('action', $action)->where('created_at', '>=', $since)->count();

        return match ($action) {
            'apply' => JobApplication::where('user_id', $user->id)->where('created_at', '>=', $since)->count() + $reached(),
            // Only new chats with a provider about their listing count; support chats and employers
            // writing to applicants are always free.
            'contact' => MarketplaceConversation::where('buyer_id', $user->id)->whereIn('type', array_keys(self::PROVIDER_LISTINGS))
                ->where('created_at', '>=', $since)->count() + $reached(),
            'post_job' => Job::where('user_id', $user->id)->where('created_at', '>=', $since)
                ->where(fn ($q) => $q->whereNull('listing_origin')->orWhereNotIn('listing_origin', ['external', 'affiliate', 'partner']))->count(),
            default => 0,
        };
    }

    public function remaining(User $user, string $action): int
    {
        return max(0, $this->allowance($action) - $this->used($user, $action));
    }

    public function allows(User $user, string $action): bool
    {
        // Job posts are an employer fee: after the free one, each post needs a paid credit (Business plan included).
        if ($action === 'post_job' && EmployerEarnings::postPrice() > 0) {
            return $user->isAdmin() || $this->remaining($user, 'post_job') > 0 || (int) $user->post_credits > 0;
        }

        return !$this->enabled() || $user->isAdmin() || $this->isActive($user) || $this->remaining($user, $action) > 0;
    }

    /** Listing types whose owner is a provider a member reaches out to (model, owner column). */
    private const PROVIDER_LISTINGS = [
        'professional_service' => [\App\Models\ProfessionalService::class, \App\Models\ProfessionalServiceOrder::class, 'service_id'],
        'growth_service' => [\App\Models\GrowthListing::class, \App\Models\GrowthOrder::class, 'listing_id'],
        'digital_product' => [\App\Models\DigitalProduct::class, \App\Models\DigitalProductOrder::class, 'product_id'],
    ];

    /**
     * May this member open a chat with $otherId about this listing? Only a NEW conversation with the
     * listing's own provider uses the allowance. Existing chats, customers with an order, and sellers
     * writing to their customers are always free.
     */
    public function mayContact(User $user, string $type, int $referenceId, int $otherId): bool
    {
        if ($this->allows($user, 'contact') || !isset(self::PROVIDER_LISTINGS[$type])) {
            return true;
        }
        if (MarketplaceConversation::between($type, $referenceId, $user->id, $otherId)) {
            return true;
        }
        [$listingModel, $orderModel, $orderColumn] = self::PROVIDER_LISTINGS[$type];
        // Reference 0 is a message from the provider's profile page: it goes to the provider.
        if ($referenceId > 0 && (int) $listingModel::whereKey($referenceId)->value('user_id') !== $otherId) {
            return true;
        }

        // A customer with an order on this listing may always talk to its provider.
        return $referenceId > 0 && $orderModel::where('buyer_id', $user->id)->where($orderColumn, $referenceId)->exists();
    }

    /** Contact details of an imported or direct listing: jobs count as applying, the rest as contacting. */
    public static function reachAction(string $listingType): string
    {
        return $listingType === 'job' ? 'apply' : 'contact';
    }

    /** May the member see this listing's contact details? Going back to one they already reached is free. */
    public function mayReach(User $user, string $listingType, int $listingId): bool
    {
        return $this->allows($user, self::reachAction($listingType))
            || DB::table('pass_usage')->where('user_id', $user->id)->where('listing_type', $listingType)->where('listing_id', $listingId)->exists();
    }

    /** Record that the member reached this listing (once per listing). */
    public function recordReach(User $user, string $listingType, int $listingId): void
    {
        DB::table('pass_usage')->insertOrIgnore(['user_id' => $user->id, 'action' => self::reachAction($listingType),
            'listing_type' => $listingType, 'listing_id' => $listingId, 'created_at' => now()]);
    }

    /** What the one-tap unlock offers: the 7-day Pass, or the 30-day one when the weekly plan is off. */
    public function quickOffer(): ?array
    {
        if ($this->weekEnabled()) {
            return ['plan' => 'week', 'naira' => (int) round($this->weekPrice()), 'days' => $this->weekDays()];
        }

        return $this->enabled() ? ['plan' => 'month', 'naira' => (int) round($this->price()), 'days' => $this->days()] : null;
    }

    /**
     * Take an amount from the wallet (promo credit first, then earnings), recorded in the wallet ledger.
     */
    public function charge(User $user, float $amount, string $type, string $description): bool
    {
        $wallet = $user->wallet;
        if (!$wallet || (float) $wallet->withdrawable_balance + (float) $wallet->promo_credit_balance < $amount) {
            return false;
        }

        $paid = DB::transaction(function () use ($wallet, $amount, $type, $description) {
            $fromPromo = min((float) $wallet->promo_credit_balance, $amount);
            if ($fromPromo > 0 && !$wallet->deductPromoCredit($fromPromo, $type, $description)) {
                return false;
            }
            $rest = $amount - $fromPromo;
            if ($rest > 0 && !$wallet->deductWithdrawable($rest, $type, $description)) {
                throw new \RuntimeException('Wallet balance changed during payment.');
            }

            return true;
        });

        if ($paid) {
            app(ReferralRewards::class)->rewardForFee($user, $amount, $type);
        }

        return $paid;
    }

    /** @return array{success: bool, message: string, needs_deposit?: bool} */
    public function purchase(User $user): array
    {
        if (!$this->enabled()) {
            return ['success' => false, 'message' => 'The SwiftKudi Pass is not available right now.'];
        }

        $price = $this->price();
        if (!$this->charge($user, $price, 'swiftkudi_pass', 'SwiftKudi Pass (' . $this->days() . ' days)')) {
            return ['success' => false, 'needs_deposit' => true,
                'message' => 'Add ₦' . number_format($price) . ' to your wallet to get the Pass. Your balance stays yours to spend or withdraw.'];
        }

        $start = $this->isActive($user) ? $user->pass_expires_at : now();
        $user->forceFill(['pass_expires_at' => $start->copy()->addDays($this->days())])->save();

        return ['success' => true, 'message' => 'Your SwiftKudi Pass is active until ' . $user->pass_expires_at->format('j M Y') . '.'];
    }
}
