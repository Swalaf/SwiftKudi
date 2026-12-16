<?php

namespace App\Http\Controllers;

use App\Models\SystemSetting;
use App\Models\Task;
use App\Models\University;
use App\Models\Wallet;
use App\Services\AccountTypeService;
use App\Services\OnboardingSettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OnboardingController extends Controller
{
    /**
     * Account type service instance.
     */
    protected AccountTypeService $accountTypeService;

    /**
     * Constructor.
     */
    public function __construct()
    {
        $this->accountTypeService = app(AccountTypeService::class);
    }

    /**
     * Show the account type selection page.
     */
    public function selectAccountType()
    {
        $user = Auth::user();

        // Ensure user is authenticated
        if (!$user) {
            return redirect()->route('login');
        }

        // If user already has an account type AND onboarding is completed, redirect to dashboard
        if ($user->account_type && $user->onboarding_completed) {
            return redirect()->route('dashboard');
        }

        if ($user->account_type && $user->onboarding_completed) {
            return redirect()->route('dashboard');
        }

        if ($user->account_type && !$user->onboarding_completed) {
            $redirectInfo = app(\App\Services\AccessGateService::class)->getOnboardingRedirect($user);
            if (!empty($redirectInfo['route'])) {
                return redirect()->route($redirectInfo['route'])
                    ->with('info', $redirectInfo['message'] ?? 'Please complete your onboarding.');
            }
        }

        $accountCheck = $this->accountTypeService->checkAndRedirect($user, false);
        if ($accountCheck['has_account_type'] && $user->onboarding_completed) {
            return redirect()
                ->route('dashboard')
                ->with('info', $accountCheck['message']);
        }

        return view('onboarding.select-type');
    }

    /**
     * Show earner subtype selection (UCG vs Freelancing) when user picks Earner.
     */
    public function selectEarnerType()
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->account_type && $user->onboarding_completed) {
            return redirect()->route('dashboard');
        }

        return view('onboarding.earner-type');
    }

    /**
     * API: Check user's account type status.
     * Returns JSON response with account type information.
     */
    public function checkAccountTypeStatus(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
            ], 401);
        }

        $hasAccountType = $this->accountTypeService->hasAccountType($user);
        
        return response()->json([
            'success' => true,
            'data' => [
                'has_account_type' => $hasAccountType,
                'account_type' => $this->accountTypeService->getAccountType($user),
                'account_type_label' => $this->accountTypeService->getAccountTypeLabel($user->account_type),
                'onboarding_completed' => (bool) $user->onboarding_completed,
                'can_change_type' => $this->accountTypeService->canChangeAccountType($user),
                'redirect_url' => $hasAccountType 
                    ? route('dashboard')
                    : null,
            ],
        ]);
    }

    public function storeAccountType(Request $request)
    {
        // The sign-up quest sends a friendly "path"; artisans are freelancers who offer local, hands-on services.
        $path = $request->input('path');
        if ($path && !$request->filled('account_type')) {
            $request->merge(['account_type' => $path === 'artisan' ? 'freelancer' : $path]);
        }
        $request->merge(['country' => $request->input('country', $request->session()->get('discovery_country'))]);
        $request->validate([
            'path' => 'nullable|in:artisan,freelancer,earner,task_creator,digital_seller,growth_seller,buyer',
            'account_type' => 'required|in:earner,task_creator,freelancer,digital_seller,growth_seller,buyer',
            'country' => ['required', \Illuminate\Validation\Rule::in(array_keys(config('marketplace.discovery_countries')))],
            'trade' => 'nullable|string|max:100',
            'trade_other' => 'nullable|string|max:100',
            'state' => ['nullable', \Illuminate\Validation\Rule::in(config('nigeria-states'))],
            'city' => 'nullable|string|max:80',
        ], ['account_type.required' => 'Pick what brings you to SwiftKudi.']);
        $trade = trim(strip_tags((string) ($request->input('trade_other') ?: $request->input('trade'))));

        $user = Auth::user();
        $request->session()->put('discovery_country', $request->input('country'));
        $accountType = $request->account_type;

        // Get onboarding requirements for this account type
        $requirements = OnboardingSettingsService::getOnboardingRequirements($accountType);

        $updateData = [
            'discovery_country' => $request->input('country'),
            'onboarding_goal' => $accountType === 'freelancer' ? 'apply_gigs' : $accountType,
            'account_type' => $accountType,
            'onboarding_started_at' => now(),
            'primary_trade' => $trade !== '' ? $trade : null,
            'provider_kind' => $path === 'artisan' ? 'artisan' : ($accountType === 'freelancer' ? 'professional' : null),
            'state' => $request->input('country') === 'NG' ? $request->input('state') : null,
            'city' => $request->filled('city') ? trim(strip_tags($request->input('city'))) : null,
        ];

        // Set initial onboarding completion based on requirements
        if (!$requirements['enabled']) {
            // If onboarding is disabled for this type, mark as complete
            $updateData['onboarding_completed'] = true;
            $updateData['onboarding_completed_at'] = now();
        } elseif ($accountType === 'buyer' && !$requirements['category_selection_required']) {
            // Buyers don't need category selection, mark complete
            $updateData['onboarding_completed'] = true;
            $updateData['onboarding_completed_at'] = now();
            $updateData['buyer_onboarding_completed'] = true;
        } elseif ($accountType === 'buyer' && $requirements['category_selection_required']) {
            // Buyers need category selection
            $updateData['onboarding_completed'] = false;
            $updateData['buyer_onboarding_completed'] = false;
        } else {
            // For other types, check if they have simple onboarding (no additional requirements)
            $simpleTypes = ['earner', 'task_creator'];
            if (in_array($accountType, $simpleTypes)) {
                $updateData['onboarding_completed'] = true;
                $updateData['onboarding_completed_at'] = now();
            } else {
                $updateData['onboarding_completed'] = false;
            }
        }

        // Set account-type specific flags based on requirements
        switch ($accountType) {
            case 'task_creator':
                if ($requirements['first_task_required']) {
                    $updateData['has_completed_mandatory_creation'] = false;
                }
                break;

            case 'earner':
                $updateData['has_completed_mandatory_creation'] = false;
                break;

            case 'freelancer':
                $updateData['has_completed_mandatory_creation'] = false;
                $activationRequired = \App\Services\OnboardingSettingsService::isActivationRequiredUpfront('freelancer');
                if ($activationRequired) {
                    $updateData['freelancer_activation_paid'] = false;
                }
                if ($requirements['profile_required']) {
                    $updateData['freelancer_profile_completed'] = false;
                }
                if ($requirements['service_required']) {
                    $updateData['freelancer_service_created'] = false;
                }
                break;

            case 'digital_seller':
                $updateData['has_completed_mandatory_creation'] = false;
                $activationRequired = \App\Services\OnboardingSettingsService::isActivationRequiredUpfront('digital_seller');
                if ($activationRequired) {
                    $updateData['digital_activation_paid'] = false;
                }
                if ($requirements['product_required']) {
                    $updateData['digital_product_uploaded'] = false;
                }
                break;

            case 'growth_seller':
                $updateData['has_completed_mandatory_creation'] = false;
                $activationRequired = \App\Services\OnboardingSettingsService::isActivationRequiredUpfront('growth_seller');
                if ($activationRequired) {
                    $updateData['growth_activation_paid'] = false;
                }
                if ($requirements['listing_required']) {
                    $updateData['growth_listing_created'] = false;
                }
                break;

            case 'buyer':
                if ($requirements['default_to_all']) {
                    // Auto-select all categories for buyers
                    $updateData['buyer_categories_selected'] = $this->getAllCategoryIds();
                    $updateData['buyer_onboarding_completed'] = true;
                    $updateData['onboarding_completed'] = true;
                    $updateData['onboarding_completed_at'] = now();
                }
                break;
        }

        $isFirstChoice = !$user->account_type;
        $user->update($updateData);
        if ($isFirstChoice) {
            // Welcome reward for finishing the sign-up quest.
            rescue(fn () => $user->addExperience(50), null, true);
            session()->flash('xp_gain', ['points' => 50, 'label' => 'Welcome to SwiftKudi', 'level' => $user->fresh()->level]);
        }

        // Redirect based on account type and requirements
        return $this->getRedirectForAccountType($accountType, $requirements);
    }

    /**
     * Get all marketplace category IDs
     */
    private function getAllCategoryIds(): array
    {
        $ids = [];

        // Professional service categories
        $ids = array_merge($ids, \App\Models\ProfessionalServiceCategory::where('is_active', true)->pluck('id')->toArray());

        // Digital product categories
        $ids = array_merge($ids, \App\Models\MarketplaceCategory::where('type', 'digital_product')->where('is_active', true)->pluck('id')->toArray());

        // Growth categories
        $ids = array_merge($ids, \App\Models\MarketplaceCategory::where('type', 'growth')->where('is_active', true)->pluck('id')->toArray());

        // Job categories
        $ids = array_merge($ids, \App\Models\MarketplaceCategory::where('type', 'job')->where('is_active', true)->pluck('id')->toArray());

        return $ids;
    }

    /**
     * Get redirect route based on account type and requirements
     */
    private function getRedirectForAccountType(string $accountType, array $requirements)
    {
        if (!$requirements['enabled']) {
            return redirect()->route('dashboard')->with('success', 'Account type set successfully.');
        }

        switch ($accountType) {
            case 'earner':
            case 'task_creator':
                if (\App\Services\OnboardingSettingsService::isActivationRequiredUpfront($accountType)) {
                    return redirect()->route('wallet.activate')->with('success', 'Account type set successfully. Please activate your wallet to start using your account.');
                }
                // Free to start: activation, if any, is taken from earnings at the first withdrawal.
                return $accountType === 'earner'
                    ? (\App\Services\PlatformFeePayments::only() ? redirect()->route('opportunities.index')->with('success', "You're all set. Here are jobs and gigs for you.") : redirect()->route('tasks.index')->with('success', "You're all set. Pick a paid task below, or find jobs and gigs from the menu."))
                    : redirect()->route('dashboard')->with('success', "You're all set. Create your first task when you're ready.");

            case 'freelancer':
                $message = 'Freelancer onboarding started.';
                $activationRequired = \App\Services\OnboardingSettingsService::isActivationRequiredUpfront('freelancer');
                if ($activationRequired) {
                    $message .= ' Please activate your wallet to continue.';
                }
                if ($requirements['profile_required'] || $requirements['service_required']) {
                    $message .= ' Please complete your profile and create your first service.';
                }
                return redirect()->route('onboarding.freelancer')->with('success', $message);

            case 'digital_seller':
                $message = 'Digital seller onboarding started.';
                $activationRequired = \App\Services\OnboardingSettingsService::isActivationRequiredUpfront('digital_seller');
                if ($activationRequired) {
                    $message .= ' Please activate your wallet to continue.';
                }
                if ($requirements['product_required']) {
                    $message .= ' Upload your first product to unlock marketplace browsing.';
                }
                return redirect()->route('onboarding.digital-product')->with('success', $message);

            case 'growth_seller':
                $message = 'Growth seller onboarding started.';
                $activationRequired = \App\Services\OnboardingSettingsService::isActivationRequiredUpfront('growth_seller');
                if ($activationRequired) {
                    $message .= ' Please activate your wallet to continue.';
                }
                if ($requirements['listing_required']) {
                    $message .= ' Create your first listing to unlock marketplace browsing.';
                }
                return redirect()->route('onboarding.growth')->with('success', $message);

            case 'buyer':
                $message = 'Buyer onboarding started.';
                $activationRequired = \App\Services\OnboardingSettingsService::isActivationRequiredUpfront('buyer');
                if ($activationRequired) {
                    $message .= ' Please activate your wallet to continue.';
                }
                if ($requirements['category_selection_required'] && !$requirements['default_to_all']) {
                    return redirect()->route('onboarding.buyer')
                        ->with('success', 'Please select your preferred categories and complete your buyer onboarding.');
                }
                return redirect()->route('onboarding.buyer')->with('success', 'Please complete your buyer onboarding.');

            default:
                return redirect()->route('dashboard')->with('success', 'Onboarding complete.');
        }
    }

    /**
     * DEPRECATED: Use wallet.activate instead
     * This method is kept for backward compatibility but redirects to wallet activation
     */
    public function activateEarner(Request $request)
    {
        return redirect()->route('wallet.activate')
            ->with('info', 'Please use the wallet activation page for secure activation.');
    }

    /**
     * DEPRECATED: Use wallet.activate instead
     */
    public function activateFreelancer(Request $request)
    {
        return redirect()->route('wallet.activate')
            ->with('info', 'Please use the wallet activation page for secure activation.');
    }

/**
     * DEPRECATED: Use wallet.activate instead
     */
    public function activateDigitalProduct(Request $request)
    {
        return redirect()->route('wallet.activate')
            ->with('info', 'Please use the wallet activation page for secure activation.');
    }

    /**
     * DEPRECATED: Use wallet.activate instead
     */
    public function activateGrowth(Request $request)
    {
        return redirect()->route('wallet.activate')
            ->with('info', 'Please use the wallet activation page for secure activation.');
    }

    /**
     * DEPRECATED: Use wallet.activate instead
     */
public function activateEarnerDeprecated(Request $request)
    {
        return redirect()->route('wallet.activate')
            ->with('info', 'Please use the wallet activation page for secure activation.');
    }

public function completeReferralTask(Request $request)
    {
        // Sharing a link is not paid by itself: the referrer is rewarded once the
        // person they invited pays their first SwiftKudi fee (see ReferralRewards).
        Auth::user()->update(['referral_task_completed' => true]);

        return redirect()->route('referrals.index')->with('info', sprintf(
            'Share your link. You earn ₦%s when someone you invite pays their first SwiftKudi fee.',
            number_format(\App\Services\ReferralRewards::amount())
        ));
    }

    public function skipReferralTask(Request $request)
    {
        $user = Auth::user();
        $user->update(['referral_task_skipped' => true]);

        return redirect()->route('start-your-journey')->with('info', 'Referral task skipped. You can complete it later from the dashboard.');
    }

    public function unlockEarnerFeature(Request $request)
    {
        $request->validate([
            'feature' => 'required|in:professional_services,digital_products,growth_listings,task_creation',
            'period' => 'nullable|in:initial,monthly,quarterly',
        ]);

        $user = Auth::user();

        $feature = $request->input('feature');
        $period = $request->input('period', 'initial');

        $amount = 1000;
        $months = 3;

        if ($period === 'monthly') {
            $amount = 500;
            $months = 1;
        } elseif ($period === 'quarterly') {
            $amount = 1000;
            $months = 3;
        }

        // Generate idempotency key to prevent duplicate payments
        $idempotencyKey = 'earner_' . $feature . '_' . $period . '_' . $user->id . '_' . time();
        
        // Check if there's already a pending unlock for this feature (within last 5 minutes)
        $existingRef = 'earner_feature_' . $feature . '_' . $user->id;
        $existingTx = \App\Models\FinancialTransaction::where('user_id', $user->id)
            ->where('reference', 'like', $existingRef . '%')
            ->where('created_at', '>', now()->subMinutes(5))
            ->first();
        
        if ($existingTx) {
            return redirect()->route('dashboard')->with('info', 'This feature unlock is already being processed.');
        }

        if (($user->wallet ? $user->wallet->withdrawable_balance : 0) < $amount) {
            // Store pending feature unlock in session
            $pendingData = [
                'idempotency_key' => $idempotencyKey,
                'account_type' => 'earner',
                'feature' => $feature,
                'period' => $period,
                'amount' => $amount,
                'months' => $months,
                'unlock_method' => 'unlockEarnerFeature',
                'redirect_route' => 'start-your-journey',
                'created_at' => now()->toDateTimeString(),
            ];
            session(['pending_feature_unlock' => $pendingData]);
            
            // Calculate required amount
            $requiredAmount = $amount - ($user->wallet ? $user->wallet->withdrawable_balance : 0);
            
            // Redirect to deposit with success redirect back to complete the unlock
            return redirect()->route('wallet.deposit', [
                'required' => $requiredAmount,
            ])->with('deposit_success_redirect', route('onboarding.feature.unlock.complete'))
              ->with('info', 'Insufficient funds. Please deposit ₦' . number_format($requiredAmount) . ' to unlock this feature. Your selected feature will be unlocked after payment.');
        }

        // Process the unlock directly (sufficient funds) - with idempotency lock
        $processedKey = 'feature_unlock_processed_' . md5($idempotencyKey);
        if (cache()->has($processedKey)) {
            return redirect()->route('start-your-journey')->with('info', 'This feature unlock is already being processed.');
        }
        
        cache()->put($processedKey, true, now()->addMinutes(5));

        try {
            DB::transaction(function () use ($user, $feature, $amount, $months, $idempotencyKey) {
                $user->wallet->deductWithdrawable($amount, "feature_unlock", "Feature unlock deduction");
                $user->unlockEarnerFeature($feature, $months);

                \App\Models\FinancialTransaction::create([
                    'user_id' => $user->id,
                    'transaction_type' => 'expense',
                'category' => 'feature_unlock',
                    'amount' => $amount,
                    'description' => 'Earner feature unlock: ' . $feature,
                    'reference' => 'earner_feature_' . $feature . '_' . $user->id . '_' . time(),
                ]);
            });
            
            cache()->forget($processedKey);
            
            return redirect()->route('start-your-journey')->with('success', ucfirst(str_replace('_', ' ', $feature)) . ' unlocked for ' . $months . ' months.');
            
        } catch (\Exception $e) {
            cache()->forget($processedKey);
            throw $e;
        }
    }

    /**
     * Complete pending feature unlock after payment
     */
    public function completePendingFeatureUnlock(Request $request)
    {
        $pendingUnlock = session('pending_feature_unlock');
        
        if (!$pendingUnlock) {
            return redirect()->route('dashboard')->with('info', 'No pending feature unlock found.');
        }
        
        $user = Auth::user();
        
        // Verify the user has sufficient funds now
        $requiredAmount = $pendingUnlock['amount'];
        
        if (($user->wallet ? $user->wallet->withdrawable_balance : 0) < $requiredAmount) {
            // Still insufficient, redirect to deposit again
            $shortfall = $requiredAmount - ($user->wallet ? $user->wallet->withdrawable_balance : 0);
            return redirect()->route('wallet.deposit', [
                'required' => $shortfall,
            ])->with('deposit_success_redirect', route('onboarding.feature.unlock.complete'))
              ->with('error', 'Insufficient funds. Please deposit ₦' . number_format($shortfall) . ' more.');
        }
        
        // Complete the unlock based on account type
        $redirectRoute = $pendingUnlock['redirect_route'] ?? 'dashboard';
        
        // Use idempotency key to prevent duplicate processing
        $processedKey = 'feature_unlock_processed_' . md5($pendingUnlock['idempotency_key']);
        if (cache()->has($processedKey)) {
            return redirect()->route($redirectRoute)->with('info', 'This feature unlock is already being processed.');
        }
        
        cache()->put($processedKey, true, now()->addMinutes(5));

        try {
            DB::transaction(function () use ($user, $pendingUnlock) {
                $user->wallet->deductWithdrawable($pendingUnlock["amount"], "feature_unlock", "Pending feature unlock deduction");
                
                // Call the appropriate unlock method based on account type
                $accountType = $pendingUnlock['account_type'];
                switch ($accountType) {
                    case 'earner':
                        $user->unlockEarnerFeature($pendingUnlock['feature'], $pendingUnlock['months']);
                        break;
                    case 'buyer':
                        $user->unlockBuyerFeature($pendingUnlock['feature'], $pendingUnlock['months']);
                        break;
                    case 'task_creator':
                        $user->unlockTaskCreatorFeature($pendingUnlock['feature'], $pendingUnlock['months']);
                        break;
                    case 'freelancer':
                        $user->unlockFreelancerFeature($pendingUnlock['feature'], $pendingUnlock['months']);
                        break;
                    case 'digital_seller':
                        $user->unlockDigitalSellerFeature($pendingUnlock['feature'], $pendingUnlock['months']);
                        break;
                    case 'growth_seller':
                        $user->unlockGrowthSellerFeature($pendingUnlock['feature'], $pendingUnlock['months']);
                        break;
                }

                \App\Models\FinancialTransaction::create([
                    'user_id' => $user->id,
                    'transaction_type' => 'expense',
                'category' => 'feature_unlock',
                    'amount' => $pendingUnlock['amount'],
                    'description' => ucfirst($accountType) . ' feature unlock: ' . $pendingUnlock['feature'],
                    'reference' => $accountType . '_feature_' . $pendingUnlock['feature'] . '_' . $user->id . '_' . time(),
                ]);
            });
            
            // Clear pending unlock from session
            session()->forget('pending_feature_unlock');
            cache()->forget($processedKey);
            
            return redirect()->route($redirectRoute)->with('success', ucfirst(str_replace('_', ' ', $pendingUnlock['feature'])) . ' unlocked for ' . $pendingUnlock['months'] . ' months.');
            
        } catch (\Exception $e) {
            cache()->forget($processedKey);
            throw $e;
        }
    }

    /**
     * Unlock a buyer feature
     */
    public function unlockBuyerFeature(Request $request)
    {
        $request->validate([
            'feature' => 'required|in:professional_services,task_creation,available_tasks,growth_listings',
            'period' => 'nullable|in:initial,monthly,quarterly',
        ]);

        $user = Auth::user();

        $feature = $request->input('feature');
        $period = $request->input('period', 'initial');

        $amount = 1000;
        $months = 3;

        if ($period === 'monthly') {
            $amount = 500;
            $months = 1;
        } elseif ($period === 'quarterly') {
            $amount = 1000;
            $months = 3;
        }

        // Generate idempotency key to prevent duplicate payments
        $idempotencyKey = 'buyer_' . $feature . '_' . $period . '_' . $user->id . '_' . time();
        
        // Check if there's already a pending unlock for this feature (within last 5 minutes)
        $existingRef = 'buyer_feature_' . $feature . '_' . $user->id;
        $existingTx = \App\Models\FinancialTransaction::where('user_id', $user->id)
            ->where('reference', 'like', $existingRef . '%')
            ->where('created_at', '>', now()->subMinutes(5))
            ->first();
        
        if ($existingTx) {
            return redirect()->route('dashboard')->with('info', 'This feature unlock is already being processed.');
        }

        if (($user->wallet ? $user->wallet->withdrawable_balance : 0) < $amount) {
            // Store pending feature unlock in session
            $pendingData = [
                'idempotency_key' => $idempotencyKey,
                'account_type' => 'buyer',
                'feature' => $feature,
                'period' => $period,
                'amount' => $amount,
                'months' => $months,
                'unlock_method' => 'unlockBuyerFeature',
                'redirect_route' => 'dashboard',
                'created_at' => now()->toDateTimeString(),
            ];
            session(['pending_feature_unlock' => $pendingData]);
            
            // Calculate required amount
            $requiredAmount = $amount - ($user->wallet ? $user->wallet->withdrawable_balance : 0);
            
            // Redirect to deposit with success redirect back to complete the unlock
            return redirect()->route('wallet.deposit', [
                'required' => $requiredAmount,
            ])->with('deposit_success_redirect', route('onboarding.feature.unlock.complete'))
              ->with('info', 'Insufficient funds. Please deposit ₦' . number_format($requiredAmount) . ' to unlock this feature. Your selected feature will be unlocked after payment.');
        }

        // Process the unlock directly (sufficient funds) - with idempotency lock
        $processedKey = 'feature_unlock_processed_' . md5($idempotencyKey);
        if (cache()->has($processedKey)) {
            return redirect()->route('dashboard')->with('info', 'This feature unlock is already being processed.');
        }
        
        cache()->put($processedKey, true, now()->addMinutes(5));

        try {
            DB::transaction(function () use ($user, $feature, $amount, $months, $idempotencyKey) {
                $user->wallet->deductWithdrawable($amount, "feature_unlock", "Feature unlock deduction");
                $user->unlockBuyerFeature($feature, $months);

                \App\Models\FinancialTransaction::create([
                    'user_id' => $user->id,
                    'transaction_type' => 'expense',
                'category' => 'feature_unlock',
                    'amount' => $amount,
                    'description' => 'Buyer feature unlock: ' . $feature,
                    'reference' => 'buyer_feature_' . $feature . '_' . $user->id . '_' . time(),
                ]);
            });
            
            cache()->forget($processedKey);
            
            return redirect()->route('dashboard')->with('success', ucfirst(str_replace('_', ' ', $feature)) . ' unlocked for ' . $months . ' months.');
            
        } catch (\Exception $e) {
            cache()->forget($processedKey);
            throw $e;
        }
    }

    /**
     * Unlock a task creator feature
     */
    public function unlockTaskCreatorFeature(Request $request)
    {
        $request->validate([
            'feature' => 'required|in:available_tasks,professional_services,growth_listings,digital_products',
            'period' => 'nullable|in:initial,monthly,quarterly',
        ]);

        $user = Auth::user();

        $feature = $request->input('feature');
        $period = $request->input('period', 'initial');

        $amount = 1000;
        $months = 3;

        if ($period === 'monthly') {
            $amount = 500;
            $months = 1;
        } elseif ($period === 'quarterly') {
            $amount = 1000;
            $months = 3;
        }

        // Generate idempotency key to prevent duplicate payments
        $idempotencyKey = 'task_creator_' . $feature . '_' . $period . '_' . $user->id . '_' . time();
        
        // Check if there's already a pending unlock for this feature (within last 5 minutes)
        $existingRef = 'task_creator_feature_' . $feature . '_' . $user->id;
        $existingTx = \App\Models\FinancialTransaction::where('user_id', $user->id)
            ->where('reference', 'like', $existingRef . '%')
            ->where('created_at', '>', now()->subMinutes(5))
            ->first();
        
        if ($existingTx) {
            return redirect()->route('dashboard')->with('info', 'This feature unlock is already being processed.');
        }

        if (($user->wallet ? $user->wallet->withdrawable_balance : 0) < $amount) {
            // Store pending feature unlock in session
            $pendingData = [
                'idempotency_key' => $idempotencyKey,
                'account_type' => 'task_creator',
                'feature' => $feature,
                'period' => $period,
                'amount' => $amount,
                'months' => $months,
                'unlock_method' => 'unlockTaskCreatorFeature',
                'redirect_route' => 'dashboard',
                'created_at' => now()->toDateTimeString(),
            ];
            session(['pending_feature_unlock' => $pendingData]);
            
            // Calculate required amount
            $requiredAmount = $amount - ($user->wallet ? $user->wallet->withdrawable_balance : 0);
            
            // Redirect to deposit with success redirect back to complete the unlock
            return redirect()->route('wallet.deposit', [
                'required' => $requiredAmount,
            ])->with('deposit_success_redirect', route('onboarding.feature.unlock.complete'))
              ->with('info', 'Insufficient funds. Please deposit ₦' . number_format($requiredAmount) . ' to unlock this feature. Your selected feature will be unlocked after payment.');
        }

        // Process the unlock directly (sufficient funds) - with idempotency lock
        $processedKey = 'feature_unlock_processed_' . md5($idempotencyKey);
        if (cache()->has($processedKey)) {
            return redirect()->route('dashboard')->with('info', 'This feature unlock is already being processed.');
        }
        
        cache()->put($processedKey, true, now()->addMinutes(5));

        try {
            DB::transaction(function () use ($user, $feature, $amount, $months, $idempotencyKey) {
                $user->wallet->deductWithdrawable($amount, "feature_unlock", "Feature unlock deduction");
                $user->unlockTaskCreatorFeature($feature, $months);

                \App\Models\FinancialTransaction::create([
                    'user_id' => $user->id,
                    'transaction_type' => 'expense',
                'category' => 'feature_unlock',
                    'amount' => $amount,
                    'description' => 'Task Creator feature unlock: ' . $feature,
                    'reference' => 'task_creator_feature_' . $feature . '_' . $user->id . '_' . time(),
                ]);
            });
            
            cache()->forget($processedKey);
            
            return redirect()->route('dashboard')->with('success', ucfirst(str_replace('_', ' ', $feature)) . ' unlocked for ' . $months . ' months.');
            
        } catch (\Exception $e) {
            cache()->forget($processedKey);
            throw $e;
        }
    }

    /**
     * Unlock a freelancer feature
     */
    public function unlockFreelancerFeature(Request $request)
    {
        $request->validate([
            'feature' => 'required|in:task_creation,available_tasks,growth_listings,digital_products',
            'period' => 'nullable|in:initial,monthly,quarterly',
        ]);

        $user = Auth::user();

        $feature = $request->input('feature');
        $period = $request->input('period', 'initial');

        $amount = 1000;
        $months = 3;

        if ($period === 'monthly') {
            $amount = 500;
            $months = 1;
        } elseif ($period === 'quarterly') {
            $amount = 1000;
            $months = 3;
        }

        // Generate idempotency key to prevent duplicate payments
        $idempotencyKey = 'freelancer_' . $feature . '_' . $period . '_' . $user->id . '_' . time();
        
        // Check if there's already a pending unlock
        $existingRef = 'freelancer_feature_' . $feature . '_' . $user->id;
        $existingTx = \App\Models\FinancialTransaction::where('user_id', $user->id)
            ->where('reference', 'like', $existingRef . '%')
            ->where('created_at', '>', now()->subMinutes(5))
            ->first();
        
        if ($existingTx) {
            return redirect()->route('dashboard')->with('info', 'This feature unlock is already being processed.');
        }

        if (($user->wallet ? $user->wallet->withdrawable_balance : 0) < $amount) {
            // Store pending unlock in session
            $pendingData = [
                'idempotency_key' => $idempotencyKey,
                'account_type' => 'freelancer',
                'feature' => $feature,
                'period' => $period,
                'amount' => $amount,
                'months' => $months,
                'unlock_method' => 'unlockFreelancerFeature',
                'redirect_route' => 'dashboard',
                'created_at' => now()->toDateTimeString(),
            ];
            session(['pending_feature_unlock' => $pendingData]);
            
            $requiredAmount = $amount - ($user->wallet ? $user->wallet->withdrawable_balance : 0);
            
            return redirect()->route('wallet.deposit', [
                'required' => $requiredAmount,
            ])->with('deposit_success_redirect', route('onboarding.feature.unlock.complete'))
              ->with('info', 'Insufficient funds. Please deposit ₦' . number_format($requiredAmount) . ' to unlock this feature.');
        }

        // Process directly with idempotency lock
        $processedKey = 'feature_unlock_processed_' . md5($idempotencyKey);
        if (cache()->has($processedKey)) {
            return redirect()->route('dashboard')->with('info', 'This feature unlock is already being processed.');
        }
        
        cache()->put($processedKey, true, now()->addMinutes(5));

        try {
            DB::transaction(function () use ($user, $feature, $amount, $months, $idempotencyKey) {
                $user->wallet->deductWithdrawable($amount, "feature_unlock", "Feature unlock deduction");
                $user->unlockFreelancerFeature($feature, $months);

                \App\Models\FinancialTransaction::create([
                    'user_id' => $user->id,
                    'transaction_type' => 'expense',
                'category' => 'feature_unlock',
                    'amount' => $amount,
                    'description' => 'Freelancer feature unlock: ' . $feature,
                    'reference' => 'freelancer_feature_' . $feature . '_' . $user->id . '_' . time(),
                ]);
            });
            
            cache()->forget($processedKey);
            
            return redirect()->route('dashboard')->with('success', ucfirst(str_replace('_', ' ', $feature)) . ' unlocked for ' . $months . ' months.');
            
        } catch (\Exception $e) {
            cache()->forget($processedKey);
            throw $e;
        }
    }

    /**
     * Unlock a digital seller feature
     */
    public function unlockDigitalSellerFeature(Request $request)
    {
        $request->validate([
            'feature' => 'required|in:task_creation,available_tasks,professional_services,growth_listings',
            'period' => 'nullable|in:initial,monthly,quarterly',
        ]);

        $user = Auth::user();

        $feature = $request->input('feature');
        $period = $request->input('period', 'initial');

        $amount = 1000;
        $months = 3;

        if ($period === 'monthly') {
            $amount = 500;
            $months = 1;
        } elseif ($period === 'quarterly') {
            $amount = 1000;
            $months = 3;
        }

        // Generate idempotency key
        $idempotencyKey = 'digital_seller_' . $feature . '_' . $period . '_' . $user->id . '_' . time();
        
        // Check existing transaction
        $existingRef = 'digital_seller_feature_' . $feature . '_' . $user->id;
        $existingTx = \App\Models\FinancialTransaction::where('user_id', $user->id)
            ->where('reference', 'like', $existingRef . '%')
            ->where('created_at', '>', now()->subMinutes(5))
            ->first();
        
        if ($existingTx) {
            return redirect()->route('dashboard')->with('info', 'This feature unlock is already being processed.');
        }

        if (($user->wallet ? $user->wallet->withdrawable_balance : 0) < $amount) {
            $pendingData = [
                'idempotency_key' => $idempotencyKey,
                'account_type' => 'digital_seller',
                'feature' => $feature,
                'period' => $period,
                'amount' => $amount,
                'months' => $months,
                'unlock_method' => 'unlockDigitalSellerFeature',
                'redirect_route' => 'dashboard',
                'created_at' => now()->toDateTimeString(),
            ];
            session(['pending_feature_unlock' => $pendingData]);
            
            $requiredAmount = $amount - ($user->wallet ? $user->wallet->withdrawable_balance : 0);
            
            return redirect()->route('wallet.deposit', [
                'required' => $requiredAmount,
            ])->with('deposit_success_redirect', route('onboarding.feature.unlock.complete'))
              ->with('info', 'Insufficient funds. Please deposit ₦' . number_format($requiredAmount) . ' to unlock this feature.');
        }

        $processedKey = 'feature_unlock_processed_' . md5($idempotencyKey);
        if (cache()->has($processedKey)) {
            return redirect()->route('dashboard')->with('info', 'This feature unlock is already being processed.');
        }
        
        cache()->put($processedKey, true, now()->addMinutes(5));

        try {
            DB::transaction(function () use ($user, $feature, $amount, $months, $idempotencyKey) {
                $user->wallet->deductWithdrawable($amount, "feature_unlock", "Feature unlock deduction");
                $user->unlockDigitalSellerFeature($feature, $months);

                \App\Models\FinancialTransaction::create([
                    'user_id' => $user->id,
                    'transaction_type' => 'expense',
                'category' => 'feature_unlock',
                    'amount' => $amount,
                    'description' => 'Digital Seller feature unlock: ' . $feature,
                    'reference' => 'digital_seller_feature_' . $feature . '_' . $user->id . '_' . time(),
                ]);
            });
            
            cache()->forget($processedKey);
            
            return redirect()->route('dashboard')->with('success', ucfirst(str_replace('_', ' ', $feature)) . ' unlocked for ' . $months . ' months.');
            
        } catch (\Exception $e) {
            cache()->forget($processedKey);
            throw $e;
        }
    }

    /**
     * Unlock a growth seller feature
     */
    public function unlockGrowthSellerFeature(Request $request)
    {
        $request->validate([
            'feature' => 'required|in:task_creation,available_tasks,professional_services,digital_products',
            'period' => 'nullable|in:initial,monthly,quarterly',
        ]);

        $user = Auth::user();

        $feature = $request->input('feature');
        $period = $request->input('period', 'initial');

        $amount = 1000;
        $months = 3;

        if ($period === 'monthly') {
            $amount = 500;
            $months = 1;
        } elseif ($period === 'quarterly') {
            $amount = 1000;
            $months = 3;
        }

        // Generate idempotency key
        $idempotencyKey = 'growth_seller_' . $feature . '_' . $period . '_' . $user->id . '_' . time();
        
        // Check existing transaction
        $existingRef = 'growth_seller_feature_' . $feature . '_' . $user->id;
        $existingTx = \App\Models\FinancialTransaction::where('user_id', $user->id)
            ->where('reference', 'like', $existingRef . '%')
            ->where('created_at', '>', now()->subMinutes(5))
            ->first();
        
        if ($existingTx) {
            return redirect()->route('dashboard')->with('info', 'This feature unlock is already being processed.');
        }

        if (($user->wallet ? $user->wallet->withdrawable_balance : 0) < $amount) {
            $pendingData = [
                'idempotency_key' => $idempotencyKey,
                'account_type' => 'growth_seller',
                'feature' => $feature,
                'period' => $period,
                'amount' => $amount,
                'months' => $months,
                'unlock_method' => 'unlockGrowthSellerFeature',
                'redirect_route' => 'dashboard',
                'created_at' => now()->toDateTimeString(),
            ];
            session(['pending_feature_unlock' => $pendingData]);
            
            $requiredAmount = $amount - ($user->wallet ? $user->wallet->withdrawable_balance : 0);
            
            return redirect()->route('wallet.deposit', [
                'required' => $requiredAmount,
            ])->with('deposit_success_redirect', route('onboarding.feature.unlock.complete'))
              ->with('info', 'Insufficient funds. Please deposit ₦' . number_format($requiredAmount) . ' to unlock this feature.');
        }

        $processedKey = 'feature_unlock_processed_' . md5($idempotencyKey);
        if (cache()->has($processedKey)) {
            return redirect()->route('dashboard')->with('info', 'This feature unlock is already being processed.');
        }
        
        cache()->put($processedKey, true, now()->addMinutes(5));

        try {
            DB::transaction(function () use ($user, $feature, $amount, $months, $idempotencyKey) {
                $user->wallet->deductWithdrawable($amount, "feature_unlock", "Feature unlock deduction");
                $user->unlockGrowthSellerFeature($feature, $months);

                \App\Models\FinancialTransaction::create([
                    'user_id' => $user->id,
                    'transaction_type' => 'expense',
                'category' => 'feature_unlock',
                    'amount' => $amount,
                    'description' => 'Growth Seller feature unlock: ' . $feature,
                    'reference' => 'growth_seller_feature_' . $feature . '_' . $user->id . '_' . time(),
                ]);
            });
            
            cache()->forget($processedKey);
            
            return redirect()->route('dashboard')->with('success', ucfirst(str_replace('_', ' ', $feature)) . ' unlocked for ' . $months . ' months.');
            
        } catch (\Exception $e) {
            cache()->forget($processedKey);
            throw $e;
        }
    }

    // Done: earner-specific onboarding removed. Task creator and buyer/freelancer now use start-your-journey/dashboard pathways.

    /**
     * Simple earner activation onboarding - redirects to wallet activation
     */
    public function earnerOnboarding()
    {
        $user = Auth::user();

        // If wallet is already activated, redirect to dashboard
        if ($user->wallet && $user->wallet->is_activated) {
            return redirect()->route('dashboard')->with('success', 'Your wallet is already activated!');
        }

        // Redirect to the centralized wallet activation page
        return redirect()->route('wallet.activate');
    }

    /**
     * Complete earner onboarding
     */
    public function completeEarnerOnboarding(Request $request)
    {
        $user = Auth::user();

        // Mark onboarding as complete
        $user->update([
            'onboarding_completed' => true,
            'onboarding_completed_at' => now()
        ]);

        return redirect()->route('dashboard')->with('success', 'Welcome to SwiftKudi! Your account is now fully activated and ready to earn.');
    }

    public function taskCreatorOnboarding()
    {
        $user = Auth::user();
        if (!$user->onboarding_completed) {
            $user->update(['onboarding_completed' => true, 'onboarding_completed_at' => now()]);
        }
        return view('onboarding.task-creator', compact('user'));
    }

    public function chooseGigFocus(Request $request)
    {
        abort_unless($request->user()->account_type === 'freelancer', 403);
        $request->user()->update(['onboarding_goal' => 'apply_gigs']);
        return redirect()->route('onboarding.freelancer')->with('success', 'Setup now focuses on applying for freelance gigs. Account access requirements still apply.');
    }

    public function freelancerOnboarding()
    {
        $user = Auth::user();
        if (!$user->onboarding_completed) {
            $user->update(['onboarding_completed' => true, 'onboarding_completed_at' => now()]);
        }
        return view('onboarding.freelancer', compact('user'));
    }

    public function buyerOnboarding()
    {
        $user = Auth::user();
        if (!$user->onboarding_completed) {
            $user->update(['onboarding_completed' => true, 'onboarding_completed_at' => now()]);
        }
        // The buyer page needs the same categories and preferences as the selection step.
        return $this->buyerCategorySelection();
    }

    public function digitalProductOnboarding()
    {
        $user = Auth::user();
        if (!$user->onboarding_completed) {
            $user->update(['onboarding_completed' => true, 'onboarding_completed_at' => now()]);
        }

        $wallet = $user->wallet;

       // Check activation status
        $isActivated = $wallet && $wallet->is_activated;
        return view('onboarding.digital-product', compact('user', 'isActivated'));
    }

    public function growthOnboarding()
    {
        $user = Auth::user();
        if (!$user->onboarding_completed) {
            $user->update(['onboarding_completed' => true, 'onboarding_completed_at' => now()]);
        }
        return view('onboarding.growth', compact('user'));
    }

    /**
     * Show the feature unlock page for any role
     */
    public function showFeatureUnlock()
    {
        $user = Auth::user();
        $accountType = $user->account_type;

        // Build features based on account type
        $features = [];
        $unlockRoute = '';

        switch ($accountType) {
            case 'buyer':
                $features = [
                    'professional_services' => [
                        'label' => 'Professional Services',
                        'unlocked' => $user->hasBuyerFeature('professional_services'),
                        'expires' => $user->getBuyerFeatureExpiry('professional_services'),
                    ],
                    'task_creation' => [
                        'label' => 'Task Creation',
                        'unlocked' => $user->hasBuyerFeature('task_creation'),
                        'expires' => $user->getBuyerFeatureExpiry('task_creation'),
                    ],
                    'available_tasks' => [
                        'label' => 'Available Tasks',
                        'unlocked' => $user->hasBuyerFeature('available_tasks'),
                        'expires' => $user->getBuyerFeatureExpiry('available_tasks'),
                    ],
                ];
                $unlockRoute = route('onboarding.buyer.feature.unlock');
                break;

            case 'earner':
                $features = [
                    'professional_services' => [
                        'label' => 'Professional Services',
                        'unlocked' => $user->hasTaskCreatorFeature('professional_services'),
                        'expires' => $user->getTaskCreatorFeatureExpiry('professional_services'),
                    ],
                    'digital_products' => [
                        'label' => 'Digital Products',
                        'unlocked' => $user->hasEarnerFeature('digital_products'),
                        'expires' => $user->getEarnerFeatureExpiry('digital_products'),
                    ],
                    'growth_marketplace' => [
                        'label' => 'Growth Marketplace',
                        'unlocked' => $user->hasEarnerFeature('growth_marketplace'),
                        'expires' => $user->getEarnerFeatureExpiry('growth_marketplace'),
                    ],
                    'task_creation' => [
                        'label' => 'Task Creation',
                        'unlocked' => $user->hasEarnerFeature('task_creation'),
                        'expires' => $user->getEarnerFeatureExpiry('task_creation'),
                    ],
                ];
                $unlockRoute = route('onboarding.earn.feature.unlock');
                break;

            case 'task_creator':
                $features = [
                    'available_tasks' => [
                        'label' => 'Available Tasks',
                        'unlocked' => $user->hasTaskCreatorFeature('available_tasks'),
                        'expires' => $user->getTaskCreatorFeatureExpiry('available_tasks'),
                    ],
                    'professional_services' => [
                        'label' => 'Professional Services',
                        'unlocked' => $user->hasTaskCreatorFeature('professional_services'),
                        'expires' => $user->getTaskCreatorFeatureExpiry('professional_services'),
                    ],
                    'growth_listings' => [
                        'label' => 'Growth Listings',
                        'unlocked' => $user->hasTaskCreatorFeature('growth_listings'),
                        'expires' => $user->getTaskCreatorFeatureExpiry('growth_listings'),
                    ],
                    'digital_products' => [
                        'label' => 'Digital Products',
                        'unlocked' => $user->hasTaskCreatorFeature('digital_products'),
                        'expires' => $user->getTaskCreatorFeatureExpiry('digital_products'),
                    ],
                ];
                $unlockRoute = route('onboarding.task-creator.feature.unlock');
                break;

            case 'freelancer':
                $features = [
                    'task_creation' => [
                        'label' => 'Task Creation',
                        'unlocked' => $user->hasFreelancerFeature('task_creation'),
                        'expires' => $user->getFreelancerFeatureExpiry('task_creation'),
                    ],
                    'available_tasks' => [
                        'label' => 'Available Tasks',
                        'unlocked' => $user->hasFreelancerFeature('available_tasks'),
                        'expires' => $user->getFreelancerFeatureExpiry('available_tasks'),
                    ],
                    'growth_listings' => [
                        'label' => 'Growth Listings',
                        'unlocked' => $user->hasFreelancerFeature('growth_listings'),
                        'expires' => $user->getFreelancerFeatureExpiry('growth_listings'),
                    ],
                    'digital_products' => [
                        'label' => 'Digital Products',
                        'unlocked' => $user->hasFreelancerFeature('digital_products'),
                        'expires' => $user->getFreelancerFeatureExpiry('digital_products'),
                    ],
                ];
                $unlockRoute = route('onboarding.freelancer.feature.unlock');
                break;

            case 'digital_seller':
                $features = [
                    'task_creation' => [
                        'label' => 'Task Creation',
                        'unlocked' => $user->hasDigitalSellerFeature('task_creation'),
                        'expires' => $user->getDigitalSellerFeatureExpiry('task_creation'),
                    ],
                    'available_tasks' => [
                        'label' => 'Available Tasks',
                        'unlocked' => $user->hasDigitalSellerFeature('available_tasks'),
                        'expires' => $user->getDigitalSellerFeatureExpiry('available_tasks'),
                    ],
                    'professional_services' => [
                        'label' => 'Professional Services',
                        'unlocked' => $user->hasDigitalSellerFeature('professional_services'),
                        'expires' => $user->getDigitalSellerFeatureExpiry('professional_services'),
                    ],
                    'growth_listings' => [
                        'label' => 'Growth Listings',
                        'unlocked' => $user->hasDigitalSellerFeature('growth_listings'),
                        'expires' => $user->getDigitalSellerFeatureExpiry('growth_listings'),
                    ],
                ];
                $unlockRoute = route('onboarding.digital-seller.feature.unlock');
                break;

            case 'growth_seller':
                $features = [
                    'task_creation' => [
                        'label' => 'Task Creation',
                        'unlocked' => $user->hasGrowthSellerFeature('task_creation'),
                        'expires' => $user->getGrowthSellerFeatureExpiry('task_creation'),
                    ],
                    'available_tasks' => [
                        'label' => 'Available Tasks',
                        'unlocked' => $user->hasGrowthSellerFeature('available_tasks'),
                        'expires' => $user->getGrowthSellerFeatureExpiry('available_tasks'),
                    ],
                    'professional_services' => [
                        'label' => 'Professional Services',
                        'unlocked' => $user->hasGrowthSellerFeature('professional_services'),
                        'expires' => $user->getGrowthSellerFeatureExpiry('professional_services'),
                    ],
                    'digital_products' => [
                        'label' => 'Digital Products',
                        'unlocked' => $user->hasGrowthSellerFeature('digital_products'),
                        'expires' => $user->getGrowthSellerFeatureExpiry('digital_products'),
                    ],
                ];
                $unlockRoute = route('onboarding.growth-seller.feature.unlock');
                break;

            default:
                return redirect()->route('dashboard');
        }

        return view('onboarding.feature-unlock', compact('features', 'unlockRoute', 'accountType'));
    }

    /**
     * Get the unlock POST route name for a given account type
     */
    protected function getUnlockRouteName(string $accountType): string
    {
        return match ($accountType) {
            'buyer' => 'onboarding.buyer.feature.unlock',
            'earner' => 'onboarding.earn.feature.unlock',
            'task_creator' => 'onboarding.task-creator.feature.unlock',
            'freelancer' => 'onboarding.freelancer.feature.unlock',
            'digital_seller' => 'onboarding.digital-seller.feature.unlock',
            'growth_seller' => 'onboarding.growth-seller.feature.unlock',
            default => throw new \InvalidArgumentException("Unknown account type: {$accountType}"),
        };
    }

    /**
     * Show single feature unlock page based on session prompt or feature parameter
     */
    public function showSingleFeatureUnlock(Request $request, $feature = null)
    {
        $user = Auth::user();
        
        // Admins have all features unlocked; redirect to dashboard
        if ($user->isAdmin()) {
            return redirect()->route('dashboard')->with('info', 'Admin accounts have full access to all features.');
        }
        
        // Get feature from route parameter, query string, or session
        $feature = $feature ?? $request->query('feature');
        
        if (!$feature) {
            $unlockPrompt = session('unlock_prompt');
            if ($unlockPrompt && isset($unlockPrompt['feature'])) {
                $feature = $unlockPrompt['feature'];
            }
        }
        
        if (!$feature) {
            return redirect()->route('onboarding.features');
        }
        
        // Validate feature exists
        $featureConfig = config("features.features.{$feature}");
        if (!$featureConfig) {
            return redirect()->route('dashboard')->with('error', 'Invalid feature specified.');
        }
        
        $accountType = $user->account_type;
        
        // Check if this feature is allowed for user's account type
        $allowedRoles = $featureConfig['allowed_roles'] ?? [];
        if (!in_array($accountType, $allowedRoles, true)) {
            return redirect()->route('dashboard')->with('error', 'This feature is not available for your account type.');
        }
        
        // Determine if feature is already unlocked and its expiry
        $isUnlocked = false;
        $expiresAt = null;
        
        switch ($accountType) {
            case 'buyer':
                $isUnlocked = $user->hasBuyerFeature($feature);
                $expiresAt = $user->getBuyerFeatureExpiry($feature);
                break;
            case 'earner':
                $isUnlocked = $user->hasEarnerFeature($feature);
                $expiresAt = $user->getEarnerFeatureExpiry($feature);
                break;
            case 'task_creator':
                $isUnlocked = $user->hasTaskCreatorFeature($feature);
                $expiresAt = $user->getTaskCreatorFeatureExpiry($feature);
                break;
            case 'freelancer':
                $isUnlocked = $user->hasFreelancerFeature($feature);
                $expiresAt = $user->getFreelancerFeatureExpiry($feature);
                break;
            case 'digital_seller':
                $isUnlocked = $user->hasDigitalSellerFeature($feature);
                $expiresAt = $user->getDigitalSellerFeatureExpiry($feature);
                break;
            case 'growth_seller':
                $isUnlocked = $user->hasGrowthSellerFeature($feature);
                $expiresAt = $user->getGrowthSellerFeatureExpiry($feature);
                break;
        }
        
        // Determine if feature has ever been unlocked (expiry record exists)
        // Show renew options for any feature with an expiry (active or expired)
        // Show initial unlock only if never unlocked (no expiry record)
        $hasExpiryRecord = $expiresAt !== null;
        $showRenewOptions = $hasExpiryRecord;
        
        // Determine if currently active (for status display)
        $isActive = $isUnlocked; // already computed
        $isExpired = $hasExpiryRecord && !$isActive;
        
        // If already unlocked and active, still show page but indicate it's active
        // (allow renewals)
        
        // Get pricing periods
        $periods = $featureConfig['periods'] ?? [];
        
        // Compute form action URL (POST to account-type-specific unlock route)
        $formAction = route($this->getUnlockRouteName($accountType));
        
        // Get feature label and description
        $label = $featureConfig['label'];
        $description = $featureConfig['context_message'] ?? '';
        
        return view('onboarding.single-feature-unlock', compact(
            'feature',
            'label',
            'description',
            'isUnlocked',
            'expiresAt',
            'showRenewOptions',
            'isExpired',
            'periods',
            'formAction',
            'accountType'
        ));
    }

    /**
     * Show buyer category selection page
     */
    public function buyerCategorySelection()
    {
        $user = Auth::user();

        // Check if buyer onboarding is enabled
        if (!OnboardingSettingsService::isBuyerOnboardingEnabled()) {
            return redirect()->route('dashboard')->with('info', 'Buyer onboarding is currently disabled.');
        }

        // Get all marketplace categories grouped by type
        $professionalCategories = \App\Models\ProfessionalServiceCategory::where('is_active', true)->get();
        $digitalCategories = \App\Models\MarketplaceCategory::where('type', 'digital_product')
            ->where('is_active', true)
            ->get();
        $growthCategories = \App\Models\MarketplaceCategory::where('type', 'growth')
            ->where('is_active', true)
            ->get();
        $jobCategories = \App\Models\MarketplaceCategory::where('type', 'job')
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->get();

        $selectedCategories = $user->getBuyerCategories();
        $categoryLimits = OnboardingSettingsService::getBuyerCategoryLimits();
        $universities = University::active()->orderBy('name')->get();
        $contactPreferences = array_merge([
            'email' => true,
            'chat' => true,
            'sms' => false,
        ], $user->marketplace_contact_preferences ?? []);

        return view('onboarding.buyer', compact(
            'professionalCategories',
            'digitalCategories',
            'growthCategories',
            'jobCategories',
            'selectedCategories',
            'categoryLimits',
            'universities',
            'contactPreferences'
        ));
    }

    /**
     * Store buyer's selected categories and profile data
     */
    public function storeBuyerCategories(Request $request)
    {
        $user = Auth::user();

        // Check if buyer onboarding is enabled
        if (!OnboardingSettingsService::isBuyerOnboardingEnabled()) {
            return redirect()->route('dashboard')->with('error', 'Buyer onboarding is currently disabled.');
        }

        // Get category limits from settings
        $limits = OnboardingSettingsService::getBuyerCategoryLimits();
        $minCategories = $limits['min'];
        $maxCategories = $limits['max'];

        // Get all valid category IDs from all category tables
        $professionalIds = \App\Models\ProfessionalServiceCategory::where('is_active', true)->pluck('id')->toArray();
        $digitalIds = \App\Models\MarketplaceCategory::where('type', 'digital_product')->where('is_active', true)->pluck('id')->toArray();
        $growthIds = \App\Models\MarketplaceCategory::where('type', 'growth')->where('is_active', true)->pluck('id')->toArray();
        $jobIds = \App\Models\MarketplaceCategory::where('type', 'job')->where('is_active', true)->pluck('id')->toArray();

        $validIds = array_merge($professionalIds, $digitalIds, $growthIds, $jobIds);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'university_id' => 'nullable|integer|exists:universities,id',
            'campus' => 'nullable|string|max:255',
            'faculty' => 'nullable|string|max:255',
            'year_of_study' => 'nullable|string|max:100',
            'marketplace_bio' => 'nullable|string|max:2000',
            'marketplace_contact_preferences' => 'nullable|array',
            'marketplace_contact_preferences.email' => 'nullable|boolean',
            'marketplace_contact_preferences.chat' => 'nullable|boolean',
            'marketplace_contact_preferences.sms' => 'nullable|boolean',
            'marketplace_avatar' => 'nullable|image|max:4096',
            'categories' => "required|array|min:{$minCategories}|max:{$maxCategories}",
            'categories.*' => 'integer',
        ], [
            'name.required' => 'Please enter your full name.',
            'categories.required' => 'Please select at least one category.',
            'categories.min' => "Please select at least {$minCategories} category(ies).",
            'categories.max' => "You can select a maximum of {$maxCategories} categories.",
        ]);

        // Validate that all selected IDs exist in any category table
        foreach ($validated['categories'] as $categoryId) {
            if (!in_array($categoryId, $validIds)) {
                return back()->withErrors(['categories' => 'Invalid category selected.']);
            }
        }

        $user = Auth::user();

        if ($request->hasFile('marketplace_avatar')) {
            $validated['marketplace_avatar'] = $request->file('marketplace_avatar')->store('marketplace/avatars', 'public');
        }

        $profileData = [
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? $user->phone,
            'university_id' => $validated['university_id'] ?? $user->university_id,
            'campus' => $validated['campus'] ?? $user->campus,
            'faculty' => $validated['faculty'] ?? $user->faculty,
            'year_of_study' => $validated['year_of_study'] ?? $user->year_of_study,
            'marketplace_bio' => $validated['marketplace_bio'] ?? $user->marketplace_bio,
            'marketplace_contact_preferences' => array_filter($validated['marketplace_contact_preferences'] ?? [], fn($value) => $value !== null),
        ];

        if (isset($validated['marketplace_avatar'])) {
            $profileData['marketplace_avatar'] = $validated['marketplace_avatar'];
        }

        $user->update($profileData);

        // Save selected categories and buyer onboarding completion
        $user->setBuyerCategories($validated['categories']);

        // Mark onboarding as completed and track the completion timestamp
        $user->update([
            'onboarding_completed' => true,
            'onboarding_completed_at' => now(),
        ]);

        return redirect()->route('dashboard')
            ->with('success', 'Buyer profile and preferences saved! Your marketplace experience is now personalized.');
    }


    /**
     * Show buyer category preferences form
     */
    public function buyerCategoriesForm()
    {
        $user = auth()->user();

        if ($user->account_type !== 'buyer') {
            return redirect()->route('dashboard')->with('error', 'This feature is only available for buyers.');
        }

        // Check if category updates are allowed
        if (!OnboardingSettingsService::canBuyerUpdateCategories()) {
            return redirect()->route('dashboard')->with('error', 'Category updates are currently disabled.');
        }

        $professionalCategories = \App\Models\ProfessionalServiceCategory::where('is_active', true)->get();
        $digitalCategories = \App\Models\MarketplaceCategory::where('type', 'digital_product')
            ->where('is_active', true)
            ->get();
        $growthCategories = \App\Models\MarketplaceCategory::where('type', 'growth')
            ->where('is_active', true)
            ->get();
        $jobCategories = \App\Models\MarketplaceCategory::where('type', 'job')
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->get();

        $selectedCategories = $user->getBuyerCategories();
        $categoryLimits = OnboardingSettingsService::getBuyerCategoryLimits();

        return view('settings.buyer-categories', compact(
            'professionalCategories',
            'digitalCategories',
            'growthCategories',
            'jobCategories',
            'selectedCategories',
            'categoryLimits'
        ));
    }

    /**
     * Update buyer category preferences
     */
    public function updateBuyerCategories(Request $request)
    {
        $user = auth()->user();

        if ($user->account_type !== 'buyer') {
            return redirect()->route('dashboard')->with('error', 'This feature is only available for buyers.');
        }

        // Check if category updates are allowed
        if (!OnboardingSettingsService::canBuyerUpdateCategories()) {
            return redirect()->route('dashboard')->with('error', 'Category updates are currently disabled.');
        }

        // Get category limits from settings
        $limits = OnboardingSettingsService::getBuyerCategoryLimits();
        $minCategories = $limits['min'];
        $maxCategories = $limits['max'];

        // Get all valid category IDs from all category tables
        $professionalIds = \App\Models\ProfessionalServiceCategory::where('is_active', true)->pluck('id')->toArray();
        $digitalIds = \App\Models\MarketplaceCategory::where('type', 'digital_product')->where('is_active', true)->pluck('id')->toArray();
        $growthIds = \App\Models\MarketplaceCategory::where('type', 'growth')->where('is_active', true)->pluck('id')->toArray();
        $jobIds = \App\Models\MarketplaceCategory::where('type', 'job')->where('is_active', true)->pluck('id')->toArray();

        $validIds = array_merge($professionalIds, $digitalIds, $growthIds, $jobIds);

        $request->validate([
            'categories' => "required|array|min:{$minCategories}|max:{$maxCategories}",
            'categories.*' => 'integer',
        ], [
            'categories.required' => 'Please select at least one category.',
            'categories.min' => "Please select at least {$minCategories} category(ies).",
            'categories.max' => "You can select a maximum of {$maxCategories} categories.",
        ]);

        // Validate that all selected IDs exist in any category table
        foreach ($request->categories as $categoryId) {
            if (!in_array($categoryId, $validIds)) {
                return back()->withErrors(['categories' => 'Invalid category selected.']);
            }
        }

        $user->setBuyerCategories($request->categories);

        return redirect()->back()->with('success', 'Category preferences updated successfully!');
    }
}
