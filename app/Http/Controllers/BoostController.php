<?php

namespace App\Http\Controllers;

use App\Models\BoostPackage;
use App\Models\UserBoost;
use App\Models\Task;
use App\Models\ProfessionalService;
use App\Models\DigitalProduct;
use App\Models\GrowthListing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BoostController extends Controller
{
    /**
     * Display boost packages and user's active boosts.
     */
    public function index()
    {
        if (!\App\Models\SystemSetting::getBool('module_boost_enabled', true)) {
            return redirect()->route('dashboard')->with('info', 'SwiftKudi is free for everyone, so paid boosts are switched off.');
        }
        $user = Auth::user();
        
        $packages = BoostPackage::where('is_active', true)->orderBy('price')->get();
        $activeBoosts = $user->boosts()
            ->where('expires_at', '>', now())
            ->with('package')
            ->get();

        // Get user's items that can be boosted
        $userItems = $this->getUserBoostableItems($user);

        return view('boost.index', compact('packages', 'activeBoosts', 'userItems'));
    }

    /**
     * Get user's items that can be boosted
     */
    private function getUserBoostableItems($user)
    {
        $items = [];

        // Tasks
        // Live tasks have no status column; is_active/is_approved describe them.
        $tasks = Task::where('user_id', $user->id)
            ->where('is_active', true)
            ->where('is_approved', true)
            ->select('id', 'title', 'created_at')
            ->get();
        
        foreach ($tasks as $task) {
            $items[] = [
                'id' => $task->id,
                'type' => 'task',
                'title' => $task->title,
                'created_at' => $task->created_at,
            ];
        }

        // Jobs and gigs the member posted
        $jobs = \App\Models\Job::where('user_id', $user->id)
            ->where('status', 'active')
            ->select('id', 'title', 'created_at')
            ->get();

        foreach ($jobs as $job) {
            $items[] = [
                'id' => $job->id,
                'type' => 'job',
                'title' => $job->title,
                'created_at' => $job->created_at,
            ];
        }

        // Professional Services
        $services = ProfessionalService::where('user_id', $user->id)
            ->where('status', 'active')
            ->select('id', 'title', 'created_at')
            ->get();
        
        foreach ($services as $service) {
            $items[] = [
                'id' => $service->id,
                'type' => 'service',
                'title' => $service->title,
                'created_at' => $service->created_at,
            ];
        }

        // Digital Products
        $products = DigitalProduct::where('user_id', $user->id)
            ->where('is_active', true)
            ->select('id', 'title', 'created_at')
            ->get();
        
        foreach ($products as $product) {
            $items[] = [
                'id' => $product->id,
                'type' => 'product',
                'title' => $product->title,
                'created_at' => $product->created_at,
            ];
        }

        // Growth Listings
        $growthListings = GrowthListing::where('user_id', $user->id)
            ->where('status', 'active')
            ->select('id', 'title', 'created_at')
            ->get();
        
        foreach ($growthListings as $listing) {
            $items[] = [
                'id' => $listing->id,
                'type' => 'growth',
                'title' => $listing->title,
                'created_at' => $listing->created_at,
            ];
        }

        return $items;
    }

    /**
     * Get user's boostable items via AJAX
     */
    public function getItems(Request $request)
    {
        $user = Auth::user();
        $type = $request->get('type', 'all');
        
        $items = [];
        
        if ($type === 'all' || $type === 'task') {
            // Tasks have no status column; is_active/is_approved describe them.
            $tasks = Task::where('user_id', $user->id)
                ->where('is_active', true)
                ->where('is_approved', true)
                ->select('id', 'title')
                ->get();
            
            foreach ($tasks as $task) {
                $items[] = ['id' => $task->id, 'type' => 'task', 'title' => $task->title];
            }
        }
        
        if ($type === 'all' || $type === 'service') {
            $services = ProfessionalService::where('user_id', $user->id)
                ->where('status', 'active')
                ->select('id', 'title')
                ->get();
            
            foreach ($services as $service) {
                $items[] = ['id' => $service->id, 'type' => 'service', 'title' => $service->title];
            }
        }
        
        if ($type === 'all' || $type === 'product') {
            $products = DigitalProduct::where('user_id', $user->id)
                ->where('is_active', true)
                ->select('id', 'title')
                ->get();
            
            foreach ($products as $product) {
                $items[] = ['id' => $product->id, 'type' => 'product', 'title' => $product->title];
            }
        }
        
        if ($type === 'all' || $type === 'growth') {
            $growthListings = GrowthListing::where('user_id', $user->id)
                ->where('status', 'active')
                ->select('id', 'title')
                ->get();
            
            foreach ($growthListings as $listing) {
                $items[] = ['id' => $listing->id, 'type' => 'growth', 'title' => $listing->title];
            }
        }

        return response()->json(['items' => $items]);
    }

    /**
     * Purchase and activate a boost package.
     */
    public function activate(Request $request)
    {
        $request->validate([
            'package_id' => 'required|exists:boost_packages,id',
            'target_type' => 'required|in:job,task,service,product,growth',
            'target_id' => 'required|integer',
        ]);

        $user = Auth::user();
        $package = BoostPackage::where('is_active', true)->findOrFail($request->package_id);

        // Members can only boost their own listings.
        $target = $this->ownedTarget($request->target_type, (int) $request->target_id, $user->id);
        if (!$target) {
            abort(403);
        }

        // Launch offer: a member's first Starter Boost is free while the free slots last.
        if ((int) $package->id === (int) optional(self::freeFirstBoostPackage($user))->id && self::claimFreeBoostSlot()) {
            UserBoost::create([
                'user_id' => $user->id, 'package_id' => $package->id, 'target_type' => $request->target_type, 'target_id' => $target->id,
                'started_at' => now(), 'expires_at' => now()->addDays($package->duration_days), 'is_active' => true,
            ]);
            self::setFeatured($request->target_type, $target->id, true);

            return back()->with('success', 'Your free Boost is on! Your listing is featured at the top for ' . $package->duration_days . ' days.');
        }

        // Profit-only mode: the boost is paid straight to SwiftKudi via Paystack; it starts once payment is verified.
        if (\App\Services\PlatformFeePayments::only()) {
            try {
                return redirect()->away(app(\App\Services\PlatformFeeCheckout::class)->start($user, 'boost:' . $package->id . ':' . $request->target_type . ':' . $target->id));
            } catch (\Throwable $e) {
                report($e);
                return back()->with('error', 'Checkout is not available right now. No payment was taken; please try again shortly.');
            }
        }

        $pass = app(\App\Services\SwiftKudiPass::class);
        if (!$pass->charge($user, (float) $package->price, 'boost', $package->name . ': ' . \Illuminate\Support\Str::limit($target->title ?? 'listing', 60))) {
            return redirect()->route('wallet.deposit')->with('info', 'Add ₦' . number_format((float) $package->price) . ' to your wallet to boost this listing.');
        }

        UserBoost::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'target_type' => $request->target_type,
            'target_id' => $target->id,
            'started_at' => now(),
            'expires_at' => now()->addDays($package->duration_days),
            'is_active' => true,
        ]);

        $this->setFeatured($request->target_type, $target->id, true);

        return back()->with('success', 'Boosted! Your listing is featured at the top for ' . $package->duration_days . ' days.');
    }

    /** The listing, if it belongs to this member. */
    /** The package a member can boost with for free (cheapest), or null if they've already had a boost or slots ran out. */
    public static function freeFirstBoostPackage(?\App\Models\User $user): ?BoostPackage
    {
        if (!$user || UserBoost::where('user_id', $user->id)->exists()) {
            return null;
        }
        $slots = (int) \App\Models\SystemSetting::getNumber('free_boost_slots', 100);
        $used = (int) \App\Models\SystemSetting::getNumber('free_boosts_used', 0);
        if ($slots <= $used) {
            return null;
        }

        return BoostPackage::where('is_active', true)->orderBy('price')->first();
    }

    /** Take one free slot; false if another member took the last one first. */
    private static function claimFreeBoostSlot(): bool
    {
        return \Illuminate\Support\Facades\DB::transaction(function () {
            $row = \Illuminate\Support\Facades\DB::table('system_settings')->where('key', 'free_boosts_used')->lockForUpdate()->first();
            $used = (int) ($row->value ?? 0);
            if ($used >= (int) \App\Models\SystemSetting::getNumber('free_boost_slots', 100)) {
                return false;
            }
            \App\Models\SystemSetting::set('free_boosts_used', (string) ($used + 1), 'growth', 'number');

            return true;
        });
    }

    public static function ownedTarget(string $type, int $id, int $userId)
    {
        $model = [
            'job' => \App\Models\Job::class,
            'task' => Task::class,
            'service' => ProfessionalService::class,
            'product' => DigitalProduct::class,
            'growth' => GrowthListing::class,
        ][$type] ?? null;

        return $model ? $model::where('id', $id)->where('user_id', $userId)->first() : null;
    }

    /**
     * Set featured status on an item
     */
    public static function setFeatured($type, $id, $featured)
    {
        switch ($type) {
            case 'job':
                \App\Models\Job::where('id', $id)->update(['is_featured' => $featured]);
                break;
            case 'task':
                Task::where('id', $id)->update(['is_featured' => $featured]);
                break;
            case 'service':
                ProfessionalService::where('id', $id)->update(['is_featured' => $featured]);
                break;
            case 'product':
                DigitalProduct::where('id', $id)->update(['is_featured' => $featured]);
                break;
            case 'growth':
                GrowthListing::where('id', $id)->update(['is_featured' => $featured]);
                break;
        }
    }

    /**
     * Extend boost duration.
     */
    public function extend(Request $request, UserBoost $boost)
    {
        $request->validate([
            'package_id' => 'required|exists:boost_packages,id',
        ]);

        $user = Auth::user();
        $package = BoostPackage::findOrFail($request->package_id);

        if ($boost->user_id !== $user->id) {
            abort(403);
        }

        if (!app(\App\Services\SwiftKudiPass::class)->charge($user, (float) $package->price, 'boost', $package->name . ' (extension)')) {
            return redirect()->route('wallet.deposit')->with('info', 'Add ₦' . number_format((float) $package->price) . ' to your wallet to extend this boost.');
        }

        $boost->expires_at = $boost->expires_at->max(now())->addDays($package->duration_days);
        $boost->is_active = true;
        $boost->save();
        $this->setFeatured($boost->target_type, $boost->target_id, true);

        return back()->with('success', 'Boost extended successfully!');
    }

    /**
     * Cancel an active boost.
     */
    public function cancel(UserBoost $boost)
    {
        $user = Auth::user();

        if ($boost->user_id !== $user->id) {
            abort(403);
        }

        if ($boost->expires_at <= now()) {
            return back()->with('error', 'This boost has already expired.');
        }

        // Calculate refund (50% of remaining days)
        $remainingDays = now()->diffInDays($boost->expires_at);
        $totalDays = $boost->started_at->diffInDays($boost->expires_at);
        
        if ($remainingDays > 0 && $totalDays > 0) {
            $refundPercentage = ($remainingDays / $totalDays) * 0.5;
            $package = $boost->package;
            $refundAmount = $package->price * $refundPercentage;
            
            // Refund to wallet
            $user->wallet->withdrawable_balance += $refundAmount;
            $user->wallet->save();
        }

        // Remove featured status from the item
        $this->setFeatured($boost->target_type, $boost->target_id, false);

        $boost->status = 'cancelled';
        $boost->save();

        return back()->with('success', 'Boost cancelled. Partial refund has been credited to your wallet.');
    }
}
