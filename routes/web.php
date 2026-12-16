<?php

use App\Http\Controllers\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\SocialMediaSearchController;
use App\Http\Controllers\ProfessionalServiceController;
use App\Http\Controllers\GrowthController;
use App\Http\Controllers\DigitalProductController;
use App\Http\Controllers\Admin\RevenueController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StartJourneyController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\EscrowController;
use App\Http\Controllers\DisputeController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\BoostController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MarketplaceSearchController;
use App\Http\Controllers\MarketplaceOutboundController;
use App\Http\Controllers\MyWorkController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Search-engine discovery (public and generated from real marketplace data)
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap.index');
Route::get('/sitemap-pages.xml', [SitemapController::class, 'pages'])->name('sitemap.pages');
Route::get('/sitemap-jobs.xml', [SitemapController::class, 'jobs'])->name('sitemap.jobs');
Route::get('/sitemap-services.xml', [SitemapController::class, 'services'])->name('sitemap.services');
Route::get('/sitemap-freelancers.xml', [SitemapController::class, 'freelancers'])->name('sitemap.freelancers');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

// Health check endpoint (for monitoring)
Route::get('/health', [HealthController::class, 'check'])->name('health');

// Payment gateway webhooks (public, verified by signature)
Route::post('/webhooks/paystack', [PaymentController::class, 'paystackWebhook'])->name('webhooks.paystack');
Route::post('/webhooks/kora', [PaymentController::class, 'koraWebhook'])->name('webhooks.kora');
Route::post('/webhooks/stripe', [PaymentController::class, 'stripeWebhook'])->name('webhooks.stripe');

// Separate discovery lanes; existing detail and transaction routes stay canonical.
Route::get('/professionals',[ProfessionalServiceController::class,'index'])->name('professionals.index');
Route::get('/artisans',[ProfessionalServiceController::class,'index'])->name('artisans.index');
Route::get('/physical-products',[DigitalProductController::class,'index'])->name('physical-products.index');
Route::view('/explore','pages.explore')->name('features.public');
Route::view('/referral-program','pages.referral-program')->name('referrals.public');
Route::view('/affiliate-marketplace','pages.affiliate-marketplace')->name('affiliates.public');
Route::post('/push/join', [\App\Http\Controllers\PushVisitorController::class, 'join'])->middleware('throttle:20,1')->name('push.join');
Route::post('/push/leave', [\App\Http\Controllers\PushVisitorController::class, 'leave'])->middleware('throttle:20,1')->name('push.leave');
Route::get('/go/{promotion}', \App\Http\Controllers\PromotionClickController::class)->whereNumber('promotion')->middleware('throttle:60,1')->name('promotions.go');
Route::get('/ai-work',[\App\Http\Controllers\OpportunityController::class,'index'])->defaults('opportunity_type','ai-task')->name('ai-work.index');
Route::get('/customer-service',[\App\Http\Controllers\OpportunityController::class,'index'])->defaults('opportunity_type','customer-service')->name('customer-service.index');
Route::get('/funding',[\App\Http\Controllers\FundingController::class,'index'])->name('funding.index');
Route::get('/scholarships',[\App\Http\Controllers\FundingController::class,'scholarships'])->name('scholarships.index');
Route::get('/vc-firms',[\App\Http\Controllers\InvestorController::class,'vc'])->name('vc-firms.index');
Route::get('/investors',[\App\Http\Controllers\InvestorController::class,'index'])->name('investors.index');
Route::get('/investors/{id}/{slug?}',[\App\Http\Controllers\InvestorController::class,'show'])->whereNumber('id')->name('investors.show');
Route::get('/sitemap-funding.xml', [SitemapController::class, 'funding'])->name('sitemap.funding');
Route::get('/sitemap-investors.xml', [SitemapController::class, 'investors'])->name('sitemap.investors');
Route::get('/funding/{id}/{slug?}',[\App\Http\Controllers\FundingController::class,'show'])->whereNumber('id')->name('funding.show');
// Public matching: no account-role change or purchase is performed by this journey.
Route::get('/match',[\App\Http\Controllers\MatchingController::class,'start'])->name('matching.start');
Route::post('/match',[\App\Http\Controllers\MatchingController::class,'store'])->middleware('throttle:30,1')->name('matching.store');
Route::post('/match/explore',[\App\Http\Controllers\MatchingController::class,'explore'])->middleware('throttle:30,1')->name('matching.explore');
Route::get('/match/results',[\App\Http\Controllers\MatchingController::class,'results'])->name('matching.results');
Route::post('/match/preferences',[\App\Http\Controllers\MatchingController::class,'save'])->middleware('auth')->name('matching.save');
Route::delete('/match/preferences',[\App\Http\Controllers\MatchingController::class,'forget'])->middleware('auth')->name('matching.forget');
Route::delete('/match/application-template',[\App\Http\Controllers\MatchingController::class,'forgetApplication'])->middleware('auth')->name('matching.forget-application');
Route::post('/match/dismiss',[\App\Http\Controllers\MatchingController::class,'dismiss'])->name('matching.dismiss');
// Personal discovery and explicit, reviewable contact actions.
Route::get('/for-you',[\App\Http\Controllers\PersonalExperienceController::class,'index'])->name('personal.index');
Route::post('/for-you/preferences',[\App\Http\Controllers\PersonalExperienceController::class,'preferences'])->middleware('throttle:30,1')->name('personal.preferences');
Route::middleware(['auth','throttle:60,1'])->group(function(){
 Route::post('/for-you/feedback',[\App\Http\Controllers\PersonalExperienceController::class,'feedback'])->name('personal.feedback');
 Route::delete('/for-you/feedback',[\App\Http\Controllers\PersonalExperienceController::class,'clearFeedback'])->name('personal.feedback.clear');
 Route::get('/application-desk',[\App\Http\Controllers\PersonalExperienceController::class,'desk'])->name('personal.desk');
 Route::post('/application-desk/profile',[\App\Http\Controllers\PersonalExperienceController::class,'profile'])->name('personal.profile');
 Route::get('/contact/{type}/{id}',[\App\Http\Controllers\PersonalExperienceController::class,'contact'])->where(['type'=>'job|service|product','id'=>'[0-9]+'])->name('personal.contact');
 Route::post('/contact/{type}/{id}',[\App\Http\Controllers\PersonalExperienceController::class,'prepare'])->where(['type'=>'job|service|product','id'=>'[0-9]+'])->name('personal.prepare');
 Route::post('/application-desk/{id}/progress',[\App\Http\Controllers\PersonalExperienceController::class,'outcome'])->whereNumber('id')->name('personal.outcome');
});
// Public routes
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/start', \App\Http\Controllers\LandingController::class)->name('start'); // ad landing page
Route::get('/guides', [\App\Http\Controllers\GuideController::class, 'index'])->name('guides.index');
Route::get('/guides/{slug}', [\App\Http\Controllers\GuideController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('guides.show');
// The admin panel's own sign-in (admin accounts only; no Google, no member sign-in).
Route::get('/admin/login', [\App\Http\Controllers\Admin\AdminLoginController::class, 'show'])->name('admin.login');
Route::post('/admin/login', [\App\Http\Controllers\Admin\AdminLoginController::class, 'store'])->middleware('throttle:10,1')->name('admin.login.store');
Route::get('/admin/opportunity-intake', [\App\Http\Controllers\OpportunityIntakeController::class, 'index'])->name('opportunities.intake');
Route::post('/admin/opportunity-intake/{candidate}', [\App\Http\Controllers\OpportunityIntakeController::class, 'update'])->name('opportunities.intake.update');
Route::get('/opportunities', [\App\Http\Controllers\OpportunityController::class, 'index'])->name('opportunities.index');
// Admin traffic: a browser pings once to show a person (not a bot) is viewing. No data is sent.
Route::post('/a/seen', [\App\Http\Controllers\SiteActivityController::class, 'seen'])->middleware('throttle:30,1')->name('activity.seen');
Route::get('/opportunities/open/{type}/{id}', [\App\Http\Controllers\OpportunityController::class, 'open'])
    ->where(['type' => 'job|task|opportunity|service', 'id' => '[0-9]+'])->middleware('throttle:120,1')->name('opportunities.open');
Route::middleware('auth')->group(function () {
    // Imported work listings without a contact: the original page opens only for signed-in members.
    Route::get('/go/{type}/{id}', [\App\Http\Controllers\OpportunityController::class, 'go'])
        ->where(['type' => 'job|opportunity|funding', 'id' => '[0-9]+'])->middleware('throttle:60,1')->name('opportunities.go');
    Route::get('/pass', [\App\Http\Controllers\PassController::class, 'show'])->name('pass.show');
    Route::post('/pass', [\App\Http\Controllers\PassController::class, 'purchase'])->middleware('throttle:10,1')->name('pass.purchase');
    Route::get('/saved', [\App\Http\Controllers\SavedController::class, 'index'])->name('saved.index');
    Route::post('/saved/{type}/{id}', [\App\Http\Controllers\SavedController::class, 'toggle'])
        ->where(['type' => 'job|task|service|opportunity', 'id' => '[0-9]+'])->middleware('throttle:60,1')->name('saved.toggle');
});
Route::get('/search', [MarketplaceSearchController::class, 'index'])->name('marketplace.search');
Route::get('/out/{type}/{listing}', [MarketplaceOutboundController::class, 'redirect'])
    ->where(['type' => 'job|service|product|growth|task', 'listing' => '[0-9]+'])
    ->middleware('throttle:60,1')
    ->name('marketplace.outbound');
Route::view('/support', 'support')->name('support');
Route::view('/how-payments-work', 'pages.how-payments-work')->name('trust.payments');
Route::view('/safety', 'pages.platform-safety')->name('trust.safety');
Route::view('/download', 'pages.download')->name('app.download');
// The APK itself is for members: it lives outside public/ so the file address can't be shared around sign-up.
Route::get('/download/apk', fn () => response()->download(storage_path('app/downloads/swiftkudi-1.0.8.apk'), 'swiftkudi-1.0.8.apk', ['Content-Type' => 'application/vnd.android.package-archive']))
    ->middleware(['auth', 'throttle:20,1'])->name('app.download.apk');

// Email preferences and one-click unsubscribe from any email, without signing in.
Route::middleware('throttle:30,1')->prefix('email')->name('email.')->group(function () {
    Route::get('/preferences/{token}', [\App\Http\Controllers\EmailPreferenceController::class, 'show'])->name('preferences');
    Route::post('/preferences/{token}', [\App\Http\Controllers\EmailPreferenceController::class, 'update'])->name('preferences.update');
    Route::get('/unsubscribe/{token}/{category}', [\App\Http\Controllers\EmailPreferenceController::class, 'confirmUnsubscribe'])->name('unsubscribe');
    Route::post('/unsubscribe/{token}/{category}', [\App\Http\Controllers\EmailPreferenceController::class, 'unsubscribe'])->name('unsubscribe.post');
});
// Session expired landing page (friendly notice when CSRF/session expires)
Route::view('/session-expired', 'errors.session_expired')->name('session.expired');
Route::get('/csrf-token', \App\Http\Controllers\CsrfTokenController::class)->middleware('throttle:60,1')->name('csrf.token');
Route::view('/privacy-policy', 'legal.privacy')->name('legal.privacy');
Route::view('/terms-of-service', 'legal.terms')->name('legal.terms');
Route::view('/copyright', 'legal.copyright')->name('legal.copyright');
Route::view('/delete-account', 'legal.delete-account')->name('legal.delete-account');

// Public SEO-friendly freelancer profiles
Route::get('/freelancers', [ProfessionalServiceController::class, 'directory'])->name('freelancers.index');
Route::get('/freelancers/{slug}', [ProfessionalServiceController::class, 'freelancerProfile'])
    ->where('slug', '[A-Za-z0-9-]+')
    ->name('freelancers.show');

// Short referral link - stores code in session then redirects to register
Route::get('/ref/{code}', [ReferralController::class, 'redirectWithCode'])->name('ref.redirect');

// Google OAuth Routes
Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
Route::post('/auth/google/one-tap', [GoogleAuthController::class, 'oneTap'])->name('auth.google.one-tap');

    // Admin routes
    Route::prefix('admin')->name('admin.')->middleware(['auth','admin'])->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\ControlCentreController::class, 'overview'])->name('index');
        Route::get('/control/analytics', [\App\Http\Controllers\Admin\ControlCentreController::class, 'analytics'])->name('control.analytics');
        Route::get('/control/inventory', [\App\Http\Controllers\Admin\ControlCentreController::class, 'inventory'])->name('control.inventory');
        Route::post('/control/inventory/{kind}/{id}', [\App\Http\Controllers\Admin\ControlCentreController::class, 'moderate'])->name('control.moderate');
        Route::get('/control/sources', [\App\Http\Controllers\Admin\ControlCentreController::class, 'sources'])->name('control.sources');
        Route::post('/control/sources/{key}', [\App\Http\Controllers\Admin\ControlCentreController::class, 'sourceAction'])->middleware('throttle:20,1')->name('control.source-action');
        Route::get('/control/guide', [\App\Http\Controllers\Admin\ControlCentreController::class, 'guide'])->name('control.guide');
        Route::get('/listings/{kind}/{id}/edit', [\App\Http\Controllers\Admin\ListingEditController::class, 'edit'])->where(['kind' => 'job|service|product', 'id' => '[0-9]+'])->name('listings.edit');
        Route::put('/listings/{kind}/{id}', [\App\Http\Controllers\Admin\ListingEditController::class, 'update'])->where(['kind' => 'job|service|product', 'id' => '[0-9]+'])->name('listings.update');
        Route::get('/verifications', [\App\Http\Controllers\VerifiedBadgeController::class, 'adminIndex'])->name('verifications');
        Route::get('/profiles', [\App\Http\Controllers\Admin\AdminInsightsController::class, 'profiles'])->name('profiles');
        Route::post('/profiles/{profile}/toggle', [\App\Http\Controllers\Admin\AdminInsightsController::class, 'toggleProfile'])->name('profiles.toggle');
        Route::get('/support-inbox', [\App\Http\Controllers\Admin\AdminInsightsController::class, 'support'])->name('support-inbox');
        Route::get('/errors', [\App\Http\Controllers\Admin\AdminInsightsController::class, 'errors'])->name('errors');
        Route::get('/promotions', [\App\Http\Controllers\Admin\PromotionsController::class, 'index'])->name('promotions');
        Route::post('/promotions', [\App\Http\Controllers\Admin\PromotionsController::class, 'store'])->name('promotions.store');
        Route::post('/promotions/{promotion}/toggle', [\App\Http\Controllers\Admin\PromotionsController::class, 'toggle'])->name('promotions.toggle');
        Route::delete('/promotions/{promotion}', [\App\Http\Controllers\Admin\PromotionsController::class, 'destroy'])->name('promotions.destroy');
        Route::get('/verifications/{id}/{which}', [\App\Http\Controllers\VerifiedBadgeController::class, 'adminDocument'])->whereNumber('id')->name('verifications.document');
        Route::post('/verifications/{id}', [\App\Http\Controllers\VerifiedBadgeController::class, 'adminDecide'])->whereNumber('id')->name('verifications.decide');
        Route::get('/disputes', [\App\Http\Controllers\Admin\DisputeController::class, 'index'])->name('disputes');
        Route::get('/reviews', [\App\Http\Controllers\Admin\SiteReviewController::class, 'index'])->name('site-reviews');
        Route::post('/reviews/{review}', [\App\Http\Controllers\Admin\SiteReviewController::class, 'moderate'])->whereNumber('review')->name('site-reviews.moderate');
        Route::post('/disputes/{milestone}', [\App\Http\Controllers\Admin\DisputeController::class, 'resolve'])->whereNumber('milestone')->name('disputes.resolve');
        Route::get('/growth-settings', [\App\Http\Controllers\Admin\GrowthSettingsController::class, 'edit'])->name('growth-settings');
        Route::put('/growth-settings', [\App\Http\Controllers\Admin\GrowthSettingsController::class, 'update'])->name('growth-settings.update');
        Route::post('/growth-settings/run', [\App\Http\Controllers\Admin\GrowthSettingsController::class, 'run'])->middleware('throttle:6,1')->name('growth-settings.run');

        // Settings routes - admin.settings index for layouts
        Route::get('/settings', [\App\Http\Controllers\SettingsController::class, 'index'])->name('settings');

        Route::get('/settings/general', [\App\Http\Controllers\SettingsController::class, 'group'])->name('settings.general')->defaults('group', 'general');
        Route::get('/settings/registration', [\App\Http\Controllers\SettingsController::class, 'group'])->name('settings.registration')->defaults('group', 'registration');
        Route::get('/settings/commission', [\App\Http\Controllers\SettingsController::class, 'group'])->name('settings.commission')->defaults('group', 'commission');
        Route::get('/settings/payment', [\App\Http\Controllers\SettingsController::class, 'group'])->name('settings.payment')->defaults('group', 'payment');
        Route::get('/settings/smtp', [\App\Http\Controllers\SettingsController::class, 'group'])->name('settings.smtp')->defaults('group', 'smtp');
        Route::get('/settings/currency', [\App\Http\Controllers\SettingsController::class, 'group'])->name('settings.currency')->defaults('group', 'currency');
        Route::get('/settings/notifications', [\App\Http\Controllers\SettingsController::class, 'notificationMessages'])->name('settings.notifications');
        Route::get('/settings/notifications/audit', [\App\Http\Controllers\SettingsController::class, 'notificationAudit'])->name('settings.notifications-audit');
        Route::get('/settings/email-deliveries', [\App\Http\Controllers\SettingsController::class, 'emailDeliveries'])->name('settings.email-deliveries');
        Route::post('/settings/test-email', [\App\Http\Controllers\SettingsController::class, 'testEmail'])->name('settings.test-email');
        Route::post('/notifications/send', [\App\Http\Controllers\AdminController::class, 'sendNotification'])->name('notifications.send');
        Route::get('/settings/notification', [\App\Http\Controllers\SettingsController::class, 'group'])->name('settings.notification')->defaults('group', 'notification');
        Route::get('/settings/security', [\App\Http\Controllers\SettingsController::class, 'group'])->name('settings.security')->defaults('group', 'security');
        Route::get('/settings/cron', [\App\Http\Controllers\SettingsController::class, 'group'])->name('settings.cron')->defaults('group', 'cron');
        Route::get('/settings/maintenance', [\App\Http\Controllers\SettingsController::class, 'group'])->name('settings.maintenance')->defaults('group', 'maintenance');

        // Task Creation Gate settings
        Route::get('/settings/task-gate', [\App\Http\Controllers\SettingsController::class, 'group'])->name('settings.task-gate')->defaults('group', 'task-gate');

        // Onboarding settings
        Route::get('/settings/onboarding', [\App\Http\Controllers\Admin\OnboardingSettingsController::class, 'index'])->name('settings.onboarding');
        Route::put('/settings/onboarding', [\App\Http\Controllers\Admin\OnboardingSettingsController::class, 'update'])->name('settings.onboarding.update');
        Route::post('/settings/onboarding/reset', [\App\Http\Controllers\Admin\OnboardingSettingsController::class, 'reset'])->name('settings.onboarding.reset');
        Route::get('/settings/onboarding/data', [\App\Http\Controllers\Admin\OnboardingSettingsController::class, 'getSettings'])->name('settings.onboarding.data');

        // Generic/grouped admin settings routes
        Route::get('/settings/{group}', [\App\Http\Controllers\SettingsController::class, 'group'])->name('settings.group');
        Route::put('/settings/{group}', [\App\Http\Controllers\SettingsController::class, 'update'])->name('settings.update');
        Route::post('/settings/test-smtp', [\App\Http\Controllers\SettingsController::class, 'testSmtp'])->name('settings.test-smtp');
        Route::post('/settings/test-gateway/{gateway}', [\App\Http\Controllers\SettingsController::class, 'testGateway'])->name('settings.test-gateway');
        Route::post('/settings/trigger-cron/{type}', [\App\Http\Controllers\SettingsController::class, 'triggerCron'])->name('settings.trigger-cron');
        Route::get('/settings/audit/logs', [\App\Http\Controllers\SettingsController::class, 'auditLogs'])->name('settings.audit');
        Route::post('/settings/initialize', [\App\Http\Controllers\SettingsController::class, 'initializeDefaults'])->name('settings.initialize');
        Route::post('/settings/clear-cache', [\App\Http\Controllers\SettingsController::class, 'clearCache'])->name('settings.clear-cache');


        // Analytics
        Route::get('/analytics', [\App\Http\Controllers\Admin\ControlCentreController::class, 'analytics'])->name('analytics');

        // User management
        Route::get('/users', [AdminController::class, 'users'])->name('users');
        Route::get('/users/{user}', [AdminController::class, 'userDetails'])->name('user-details');
        Route::post('/users/{user}/suspend', [AdminController::class, 'suspendUser'])->name('users.suspend');
        Route::post('/users/{user}/promote', [AdminController::class, 'promoteToAdmin'])->name('users.promote');
        Route::post('/users/{user}/demote', [AdminController::class, 'demoteFromAdmin'])->name('users.demote');
        Route::post('/users/{user}/clear-wallet', [AdminController::class, 'clearUserWallet'])->name('users.clear-wallet');
        Route::post('/users/{user}/remove-account-type', [AdminController::class, 'removeAccountType'])->name('users.remove-account-type');
        Route::post('/users/mass-remove-account-type', [AdminController::class, 'massRemoveAccountType'])->name('users.mass-remove-account-type');
        Route::delete('/users/{user}', [AdminController::class, 'deleteUser'])->name('users.delete');

        // Task management (admin)
        Route::get('/tasks', [AdminController::class, 'tasks'])->name('tasks');
        Route::get('/tasks/{task}', [AdminController::class, 'taskDetails'])->name('tasks.show');
        Route::post('/tasks/{task}/approve', [AdminController::class, 'approveTask'])->name('tasks.approve');
        Route::post('/tasks/{task}/reject', [AdminController::class, 'rejectTask'])->name('tasks.reject');
        Route::post('/tasks/{task}/feature', [AdminController::class, 'featureTask'])->name('tasks.feature');
        Route::delete('/tasks/{task}', [AdminController::class, 'deleteTask'])->name('tasks.delete');

        // Job management (admin)
        Route::get('/jobs', [AdminController::class, 'jobs'])->name('jobs');
        Route::get('/jobs/{job}', [AdminController::class, 'jobDetails'])->name('job-details');
        Route::delete('/jobs/{job}', [AdminController::class, 'deleteJob'])->name('jobs.delete');

        // Marketplace Management
        Route::get('/marketplace', [\App\Http\Controllers\Admin\MarketplaceController::class, 'index'])->name('marketplace.index');
        Route::get('/marketplace/create', [\App\Http\Controllers\Admin\MarketplaceController::class, 'create'])->name('marketplace.create');
        Route::post('/marketplace', [\App\Http\Controllers\Admin\MarketplaceController::class, 'store'])->name('marketplace.store');
        Route::get('/marketplace/{category}/edit', [\App\Http\Controllers\Admin\MarketplaceController::class, 'edit'])->name('marketplace.edit');
        Route::put('/marketplace/{category}', [\App\Http\Controllers\Admin\MarketplaceController::class, 'update'])->name('marketplace.update');
        Route::delete('/marketplace/{category}', [\App\Http\Controllers\Admin\MarketplaceController::class, 'destroy'])->name('marketplace.destroy');
        Route::post('/marketplace/{category}/toggle', [\App\Http\Controllers\Admin\MarketplaceController::class, 'toggle'])->name('marketplace.toggle');
        Route::post('/marketplace/bulk-action', [\App\Http\Controllers\Admin\MarketplaceController::class, 'bulkAction'])->name('marketplace.bulk-action');

        // Feature Toggles
        Route::get('/marketplace/features', [\App\Http\Controllers\Admin\MarketplaceController::class, 'features'])->name('marketplace.features');
        Route::post('/marketplace/features/toggle', [\App\Http\Controllers\Admin\MarketplaceController::class, 'toggleFeature'])->name('marketplace.toggle-feature');

        // Revenue reporting (admin)
        Route::get('/revenue', [\App\Http\Controllers\Admin\RevenueController::class, 'index'])->name('revenue.index');
        Route::get('/revenue/data', [\App\Http\Controllers\Admin\RevenueController::class, 'getRevenueData'])->name('revenue.data');
        Route::get('/revenue/expenses', [\App\Http\Controllers\Admin\RevenueController::class, 'expenses'])->name('revenue.expenses');
        Route::post('/revenue/expenses', [\App\Http\Controllers\Admin\RevenueController::class, 'createExpense'])->name('revenue.expenses.create');
        Route::get('/revenue/activations', [\App\Http\Controllers\Admin\RevenueController::class, 'activations'])->name('revenue.activations');
        Route::get('/revenue/export', [\App\Http\Controllers\Admin\RevenueController::class, 'export'])->name('revenue.export');
        Route::get('/revenue/stats', [\App\Http\Controllers\Admin\RevenueController::class, 'getQuickStats'])->name('revenue.stats');
        Route::match(['get','post'], '/revenue/refresh', [\App\Http\Controllers\Admin\RevenueController::class, 'refresh'])->name('revenue.refresh');
        Route::post('/revenue/clear-system-revenue', [\App\Http\Controllers\Admin\RevenueController::class, 'clearSystemRevenue'])->name('revenue.clear-system-revenue');
        Route::post('/revenue/clear-total-earned', [\App\Http\Controllers\Admin\RevenueController::class, 'clearTotalEarnings'])->name('revenue.clear-total-earned');
        Route::get('/revenue/chart-data', [\App\Http\Controllers\RevenueApiController::class, 'chartData'])->name('revenue.chart-data');
        Route::get('/revenue/drilldown', [\App\Http\Controllers\RevenueApiController::class, 'drilldown'])->name('revenue.drilldown');

        // Completion review
        Route::get('/completions', [AdminController::class, 'completions'])->name('completions');
        Route::post('/completions/{completion}/approve', [AdminController::class, 'approveCompletion'])->name('completions.approve');
        Route::post('/completions/{completion}/reject', [AdminController::class, 'rejectCompletion'])->name('completions.reject');

        // Withdrawal management
        Route::get('/withdrawals', [AdminController::class, 'withdrawals'])->name('withdrawals');
        Route::post('/withdrawals/{withdrawal}/process', [AdminController::class, 'processWithdrawal'])->name('withdrawals.process');

        // Convenience routes used by admin views for approve/reject actions
        Route::post('/withdrawals/{withdrawal}/approve', [AdminController::class, 'processWithdrawal'])->name('approve-withdrawal');
        Route::post('/withdrawals/{withdrawal}/reject', [AdminController::class, 'processWithdrawal'])->name('reject-withdrawal');

        // Fraud logs
        Route::get('/fraud-logs', [AdminController::class, 'fraudLogs'])->name('fraud-logs');
        Route::post('/fraud-logs/{log}/resolve', [AdminController::class, 'resolveFraudLog'])->name('fraud-logs.resolve');

        // Referral management
        Route::get('/referrals', [AdminController::class, 'referrals'])->name('referrals');
        Route::get('/referrals/{referral}', [AdminController::class, 'referralDetails'])->name('referrals.show');
        Route::post('/referrals/{referral}/approve', [AdminController::class, 'approveReferralBonus'])->name('referrals.approve');

        // Activation management
        Route::get('/activations', [AdminController::class, 'activations'])->name('activations');
        Route::get('/activations/{activation}', [AdminController::class, 'activationDetails'])->name('activations.show');
        Route::post('/activations/{activation}/process', [AdminController::class, 'processActivation'])->name('activations.process');

        // Professional Services management
        Route::get('/professional-services', [AdminController::class, 'professionalServices'])->name('professional-services');
        Route::get('/professional-services/{service}', [AdminController::class, 'professionalServiceDetails'])->name('professional-services.show');
        Route::post('/professional-services/{service}/approve', [AdminController::class, 'approveProfessionalService'])->name('professional-services.approve');
        Route::post('/professional-services/{service}/reject', [AdminController::class, 'rejectProfessionalService'])->name('professional-services.reject');
        Route::delete('/professional-services/{service}', [AdminController::class, 'deleteProfessionalService'])->name('professional-services.delete');

        // Growth Listings management
        Route::get('/growth-listings', [AdminController::class, 'growthListings'])->name('growth-listings');
        Route::get('/growth-listings/{listing}', [AdminController::class, 'growthListingDetails'])->name('growth-listings.show');
        Route::post('/growth-listings/{listing}/approve', [AdminController::class, 'approveGrowthListing'])->name('growth-listings.approve');
        Route::post('/growth-listings/{listing}/reject', [AdminController::class, 'rejectGrowthListing'])->name('growth-listings.reject');
        Route::delete('/growth-listings/{listing}', [AdminController::class, 'deleteGrowthListing'])->name('growth-listings.delete');

        // Digital Products management
        Route::get('/digital-products', [AdminController::class, 'digitalProducts'])->name('digital-products');
        Route::get('/digital-products/{product}', [AdminController::class, 'digitalProductDetails'])->name('digital-products.show');
        Route::post('/digital-products/{product}/approve', [AdminController::class, 'approveDigitalProduct'])->name('digital-products.approve');
        Route::post('/digital-products/{product}/reject', [AdminController::class, 'rejectDigitalProduct'])->name('digital-products.reject');
        Route::delete('/digital-products/{product}', [AdminController::class, 'deleteDigitalProduct'])->name('digital-products.delete');

        // Completions
        Route::delete('/completions/{completion}', [AdminController::class, 'deleteCompletion'])->name('completions.delete');

        // Fraud Logs
        Route::delete('/fraud-logs/{log}', [AdminController::class, 'deleteFraudLog'])->name('fraud-logs.delete');

        // Referrals
        Route::delete('/referrals/{referral}', [AdminController::class, 'deleteReferral'])->name('referrals.delete');

        // Withdrawals
        Route::delete('/withdrawals/{withdrawal}', [AdminController::class, 'deleteWithdrawal'])->name('withdrawals.delete');

        // Activations
        Route::delete('/activations/{activation}', [AdminController::class, 'deleteActivation'])->name('activations.delete');


        // Bulk delete
        Route::post('/users/bulk-delete',                [AdminController::class, 'bulkDeleteUsers'])->name('users.bulk-delete');
        Route::post('/users/bulk-clear-wallet',          [AdminController::class, 'bulkClearUserWallets'])->name('users.bulk-clear-wallet');
        Route::post('/users/bulk-reset-total-earned',    [AdminController::class, 'bulkResetUsersTotalEarned'])->name('users.bulk-reset-total-earned');
        Route::post('/tasks/bulk-delete',                [AdminController::class, 'bulkDeleteTasks'])->name('tasks.bulk-delete');
        Route::post('/professional-services/bulk-delete',[AdminController::class, 'bulkDeleteProfessionalServices'])->name('professional-services.bulk-delete');
        Route::post('/growth-listings/bulk-delete',      [AdminController::class, 'bulkDeleteGrowthListings'])->name('growth-listings.bulk-delete');
        Route::post('/digital-products/bulk-delete',     [AdminController::class, 'bulkDeleteDigitalProducts'])->name('digital-products.bulk-delete');
        Route::post('/completions/bulk-delete',          [AdminController::class, 'bulkDeleteCompletions'])->name('completions.bulk-delete');
        Route::post('/fraud-logs/bulk-delete',           [AdminController::class, 'bulkDeleteFraudLogs'])->name('fraud-logs.bulk-delete');
        Route::post('/referrals/bulk-delete',            [AdminController::class, 'bulkDeleteReferrals'])->name('referrals.bulk-delete');
        Route::post('/withdrawals/bulk-delete',          [AdminController::class, 'bulkDeleteWithdrawals'])->name('withdrawals.bulk-delete');
        Route::post('/activations/bulk-delete',          [AdminController::class, 'bulkDeleteActivations'])->name('activations.bulk-delete');

         // end admin routes
    });

Route::middleware(['auth', 'check.email.required', 'logout.inactive', 'onboarding'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/my-work', [MyWorkController::class, 'index'])->name('my-work.index');

    // User In-App Notifications
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [\App\Http\Controllers\UserNotificationController::class, 'page'])->name('index');
        Route::get('/feed', [\App\Http\Controllers\UserNotificationController::class, 'index'])->name('feed');
        Route::post('/{id}/read', [\App\Http\Controllers\UserNotificationController::class, 'markRead'])->name('read');
        Route::post('/{id}/unread', [\App\Http\Controllers\UserNotificationController::class, 'markUnread'])->name('unread');
        Route::post('/read-all', [\App\Http\Controllers\UserNotificationController::class, 'markAllRead'])->name('read-all');
    });

    Route::get('/settings/notification-preferences', [\App\Http\Controllers\NotificationPreferenceController::class, 'edit'])->name('notification-settings.edit');
    Route::put('/settings/notification-preferences', [\App\Http\Controllers\NotificationPreferenceController::class, 'update'])->name('notification-settings.update');

    // Push Notification Subscriptions
    Route::prefix('push')->name('push.')->group(function () {
        Route::post('/subscribe',   [PushSubscriptionController::class, 'subscribe'])->name('subscribe');
        Route::post('/unsubscribe', [PushSubscriptionController::class, 'unsubscribe'])->name('unsubscribe');
        Route::post('/test',        [PushSubscriptionController::class, 'testPush'])->name('test');
    });

    // Start Your Journey - Mandatory Task Creation Gate Landing Page
    Route::get('/start-your-journey', [StartJourneyController::class, 'index'])->name('start-your-journey');
    Route::post('/start-your-journey/apply-bundle', [StartJourneyController::class, 'applyBundle'])->name('start-journey.apply-bundle');
    Route::get('/start-your-journey/check-status', [StartJourneyController::class, 'checkUnlockStatus'])->name('start-journey.check-status');
    Route::get('/start-your-journey/success', [StartJourneyController::class, 'unlockSuccess'])->name('start-journey.unlock-success');

    // Onboarding path for worker roles and buyers
    Route::get('/onboarding/select', [\App\Http\Controllers\OnboardingController::class, 'selectAccountType'])->name('onboarding.select');
    Route::get('/onboarding/earner-type', [\App\Http\Controllers\OnboardingController::class, 'selectEarnerType'])->name('onboarding.earner-type');
    Route::post('/onboarding/select', [\App\Http\Controllers\OnboardingController::class, 'storeAccountType'])->name('onboarding.select.post');

    // API: Check account type status
    Route::get('/api/onboarding/account-type-status', [\App\Http\Controllers\OnboardingController::class, 'checkAccountTypeStatus'])->name('api.onboarding.account-type-status');

    // Earner activation - simple dedicated flow
    Route::get('/onboarding/earner', [\App\Http\Controllers\OnboardingController::class, 'earnerOnboarding'])->name('onboarding.earner');
    // DEPRECATED: These onboarding activation routes are deprecated
    // Activation is now handled by wallet.activate.process
    // Keeping routes for backward compatibility but they redirect to wallet activation
    // Route::post('/onboarding/earn/activate', [\App\Http\Controllers\OnboardingController::class, 'activateEarner'])->name('onboarding.earn.activate');
    // Route::post('/onboarding/freelancer/activate', [\App\Http\Controllers\OnboardingController::class, 'activateFreelancer'])->name('onboarding.freelancer.activate');
    // Route::post('/onboarding/digital-product/activate', [\App\Http\Controllers\OnboardingController::class, 'activateDigitalProduct'])->name('onboarding.digital-product.activate');
    // Route::post('/onboarding/growth/activate', [\App\Http\Controllers\OnboardingController::class, 'activateGrowth'])->name('onboarding.growth.activate');

    // New centralized activation - use wallet.activate instead
    Route::post('/onboarding/earn/activate', function() {
        return redirect()->route('wallet.activate')->with('info', 'Please use the wallet activation page.');
    })->name('onboarding.earn.activate');
    Route::post('/onboarding/freelancer/activate', function() {
        return redirect()->route('wallet.activate')->with('info', 'Please use the wallet activation page.');
    })->name('onboarding.freelancer.activate');
    Route::post('/onboarding/digital-product/activate', function() {
        return redirect()->route('wallet.activate')->with('info', 'Please use the wallet activation page.');
    })->name('onboarding.digital-product.activate');
    Route::post('/onboarding/growth/activate', function() {
        return redirect()->route('wallet.activate')->with('info', 'Please use the wallet activation page.');
    })->name('onboarding.growth.activate');

    Route::post('/onboarding/earner/complete', [\App\Http\Controllers\OnboardingController::class, 'completeEarnerOnboarding'])->name('onboarding.earner.complete');
    Route::post('/onboarding/earn/referral/complete', [\App\Http\Controllers\OnboardingController::class, 'completeReferralTask'])->name('onboarding.earn.referral.complete');
    Route::post('/onboarding/earn/referral/skip', [\App\Http\Controllers\OnboardingController::class, 'skipReferralTask'])->name('onboarding.earn.referral.skip');
    Route::post('/onboarding/earn/feature/unlock', [\App\Http\Controllers\OnboardingController::class, 'unlockEarnerFeature'])->name('onboarding.earn.feature.unlock');

    // Feature unlock routes for each role
    Route::post('/onboarding/buyer/feature/unlock', [\App\Http\Controllers\OnboardingController::class, 'unlockBuyerFeature'])->name('onboarding.buyer.feature.unlock');
    Route::post('/onboarding/task-creator/feature/unlock', [\App\Http\Controllers\OnboardingController::class, 'unlockTaskCreatorFeature'])->name('onboarding.task-creator.feature.unlock');
    Route::post('/onboarding/freelancer/feature/unlock', [\App\Http\Controllers\OnboardingController::class, 'unlockFreelancerFeature'])->name('onboarding.freelancer.feature.unlock');
    Route::post('/onboarding/digital-seller/feature/unlock', [\App\Http\Controllers\OnboardingController::class, 'unlockDigitalSellerFeature'])->name('onboarding.digital-seller.feature.unlock');
    Route::post('/onboarding/growth-seller/feature/unlock', [\App\Http\Controllers\OnboardingController::class, 'unlockGrowthSellerFeature'])->name('onboarding.growth-seller.feature.unlock');

     // Feature unlock page route (shows all features)
     Route::get('/onboarding/features', [\App\Http\Controllers\OnboardingController::class, 'showFeatureUnlock'])->name('onboarding.features');

     // Single feature unlock page (dynamic) - feature can be passed as route parameter or query string
     Route::get('/onboarding/feature/unlock/{feature?}', [\App\Http\Controllers\OnboardingController::class, 'showSingleFeatureUnlock'])->name('onboarding.feature.unlock.page')->middleware(['auth', 'verified']);
     Route::get('/onboarding/feature/unlock/complete', [\App\Http\Controllers\OnboardingController::class, 'completePendingFeatureUnlock'])->name('onboarding.feature.unlock.complete')->middleware(['auth', 'verified']);

     Route::get('/unlock-access', function () { return view('unlock-access'); })->name('unlock-access');

    Route::get('/onboarding/task-creator', [\App\Http\Controllers\OnboardingController::class, 'taskCreatorOnboarding'])->name('onboarding.task-creator');
    Route::post('/onboarding/freelancer/focus', [\App\Http\Controllers\OnboardingController::class, 'chooseGigFocus'])->name('onboarding.freelancer.focus');
    Route::get('/onboarding/freelancer', [\App\Http\Controllers\OnboardingController::class, 'freelancerOnboarding'])->name('onboarding.freelancer');
    Route::get('/onboarding/digital-product', [\App\Http\Controllers\OnboardingController::class, 'digitalProductOnboarding'])->name('onboarding.digital-product');
    Route::get('/onboarding/growth', [\App\Http\Controllers\OnboardingController::class, 'growthOnboarding'])->name('onboarding.growth');
    Route::get('/onboarding/buyer', [\App\Http\Controllers\OnboardingController::class, 'buyerOnboarding'])->name('onboarding.buyer');
    Route::get('/onboarding/buyer/categories', [\App\Http\Controllers\OnboardingController::class, 'buyerCategorySelection'])->name('onboarding.buyer.categories');
    Route::post('/onboarding/buyer/categories', [\App\Http\Controllers\OnboardingController::class, 'storeBuyerCategories'])->name('onboarding.buyer.categories.store');

 // Buyer category preferences
        Route::get('/settings/buyer-categories', [\App\Http\Controllers\OnboardingController::class, 'buyerCategoriesForm'])->name('settings.buyer-categories');
        Route::post('/settings/buyer-categories', [\App\Http\Controllers\OnboardingController::class, 'updateBuyerCategories'])->name('settings.buyer-categories.update');


    // Dashboard sections
    Route::get('/dashboard/worker', [DashboardController::class, 'worker'])->name('dashboard.worker');
    Route::get('/dashboard/client', [DashboardController::class, 'client'])->name('dashboard.client');
    Route::get('/dashboard/leaderboard', [DashboardController::class, 'leaderboard'])->name('dashboard.leaderboard');
    Route::get('/dashboard/profile', [DashboardController::class, 'profile'])->name('dashboard.profile');
    Route::put('/dashboard/profile', [DashboardController::class, 'updateProfile'])->name('dashboard.profile.update');
    Route::delete('/dashboard/profile', [DashboardController::class, 'deleteAccount'])->name('dashboard.profile.delete');

    // Referral routes
    Route::get('/referrals', [ReferralController::class, 'index'])->name('referrals.index');
    Route::post('/referrals/register', [ReferralController::class, 'registerWithCode'])->name('referrals.register');
    Route::post('/referrals/check', [ReferralController::class, 'checkReferral'])->name('referrals.check');

    // Payment routes
    Route::prefix('payment')->name('payment.')->group(function () {
        Route::get('/initialize', [PaymentController::class, 'initialize'])->name('initialize');
        Route::get('/callback', [PaymentController::class, 'callback'])->name('callback');
    });

    // Wallet routes
    Route::prefix('wallet')->name('wallet.')->group(function () {
        Route::get('/', [WalletController::class, 'index'])->name('index');
        Route::get('/escrow', [WalletController::class, 'escrow'])->name('escrow');
        Route::get('/activate', [WalletController::class, 'activate'])->name('activate');
        Route::post('/activate', [WalletController::class, 'processActivation'])->name('activate.process');
        Route::post('/activate/skip', [WalletController::class, 'skipActivation'])->name('activate.skip');
        Route::get('/deposit', [WalletController::class, 'deposit'])->name('deposit');
        Route::post('/deposit', [WalletController::class, 'deposit'])->name('process-deposit');
        Route::get('/withdraw', [WalletController::class, 'withdraw'])->name('withdraw');
        Route::post('/withdraw', [WalletController::class, 'processWithdrawal'])->name('process-withdrawal');
        Route::get('/balance', [WalletController::class, 'balance'])->name('balance');
        Route::get('/transactions', [WalletController::class, 'transactions'])->name('transactions');
        Route::post('/add-promo', [WalletController::class, 'addPromoCredit'])->name('add-promo');
    });

    // ============================================================================
    // TASK SYSTEM
    // ============================================================================
    // UNIFIED TASK ROUTES - Single TaskController for all operations
    // ============================================================================
    // This controller handles all task-related operations:
    // - Task creation (with idempotency, drafts, validation)
    // - Task management (create, edit, pause, resume, delete)
    // - Worker submission (submit work, view tasks)
    // - Submission review (approve/reject)
    // - Bundles (suggestions, browsing)
    // - Analytics (clicks, earnings)
    // ============================================================================

    // -------------------------------------------------------------------------
    // Task Routes (/tasks/*)
    // -------------------------------------------------------------------------
    // All task operations using the unified TaskController
    // -------------------------------------------------------------------------
    Route::prefix('tasks')->name('tasks.')->group(function () {

        // ---------------------------------------------------------------------
        // Browse Tasks (Worker View)
     Route::middleware(['auth', 'check.email.required', 'feature.access:available_tasks'])->group(function () {

        // ---------------------------------------------------------------------
         // Worker submits work for a task
        Route::post('/{task}/submit', [TaskController::class, 'submit'])->name('submit');


     });


     Route::middleware(['auth', 'check.email.required', 'feature.access:task_creation'])->group(function () {

        // ---------------------------------------------------------------------
        // Task Creation (Modern with Idempotency)
        // ---------------------------------------------------------------------
        Route::get('/create/new', [TaskController::class, 'showCreateForm'])->name('create.new');
        Route::get('/create', function() { return redirect()->route('tasks.create.new'); })->name('create');
        Route::post('/create/store', [TaskController::class, 'storeTask'])->name('create.store');
        Route::post('/create/save-draft', [TaskController::class, 'saveTaskDraft'])->name('create.save-draft');
        Route::get('/create/get-draft', [TaskController::class, 'getDraft'])->name('create.get-draft');
        Route::post('/create/clear-draft', [TaskController::class, 'clearDraft'])->name('create.clear-draft');
        Route::post('/create/refresh-token', [TaskController::class, 'refreshToken'])->name('create.refresh-token');
        Route::post('/create/validate', [TaskController::class, 'validateTaskData'])->name('create.validate');
        Route::get('/create/calculate-cost', [TaskController::class, 'calculateCost'])->name('create.calculate-cost');
        Route::get('/create/resume', [TaskController::class, 'resumeCreation'])->name('create.resume');
        Route::get('/create/saved', [TaskController::class, 'savedCreate'])->name('create.saved');
        Route::post('/create/pay', [TaskController::class, 'payCreate'])->name('create.pay');

        // ---------------------------------------------------------------------
        // Social Media Search & Import
        // ---------------------------------------------------------------------
        Route::get('/create/import', [SocialMediaSearchController::class, 'index'])->name('create.import');
        Route::post('/create/import/search', [SocialMediaSearchController::class, 'search'])->name('create.import.search');
        Route::post('/create/import/import', [SocialMediaSearchController::class, 'import'])->name('create.import.do');
        Route::get('/create/import/task-types', [SocialMediaSearchController::class, 'getTaskTypes'])->name('create.import.task-types');

        // ---------------------------------------------------------------------
        // Bundle Routes
        // ---------------------------------------------------------------------
        Route::post('/suggest-bundles', [TaskController::class, 'suggestBundles'])->name('suggest-bundles');
        Route::get('/bundles', [TaskController::class, 'bundles'])->name('bundles');

        // ---------------------------------------------------------------------
        // Task Management


        // Task owner actions
        Route::post('/{task}/pause', [TaskController::class, 'pause'])->name('pause');
        Route::post('/{task}/resume', [TaskController::class, 'resume'])->name('resume');
        Route::get('/{task}/edit', [TaskController::class, 'edit'])->name('edit');
        Route::get('/{task}/analytics', [TaskController::class, 'analytics'])->name('analytics');
        Route::put('/{task}', [TaskController::class, 'update'])->name('update');
        Route::delete('/{task}', [TaskController::class, 'destroy'])->name('destroy');

        // ---------------------------------------------------------------------
        // Submission Review (Task Owner)
        // ---------------------------------------------------------------------
        Route::get('/submission/{completion}', [TaskController::class, 'submissionReview'])->name('submission.review');
        Route::post('/submission/{completion}/approve', [TaskController::class, 'approve'])->name('submission.approve');
        Route::post('/submission/{completion}/reject', [TaskController::class, 'reject'])->name('submission.reject');
     });

        // ---------------------------------------------------------------------
        Route::get('/my-tasks', [TaskController::class, 'myTasks'])->name('my-tasks');
        // ---------------------------------------------------------------------
        // Analytics
        // ---------------------------------------------------------------------
        Route::post('/track-platform-click', [TaskController::class, 'trackPlatformClick'])->name('track-platform-click');
    });



    // Cron jobs
    Route::post('/cron', [AdminController::class, 'runCronJobs'])->name('cron');

    Route::get('/support/chat', [\App\Http\Controllers\SupportChatController::class, 'open'])->name('support.chat');

    // Chat/Messaging routes
    Route::prefix('chat')->name('chat.')->group(function () {
        Route::get('/', [ChatController::class, 'index'])->name('index');
        Route::get('/open/{type}/{referenceId}/{participantId}', [ChatController::class, 'open'])->name('open');
        Route::get('/messages/{message}/attachment', [ChatController::class, 'downloadAttachment'])->name('attachment');
        // Static endpoints must be registered before /{conversation} so names like "unread" are not route-bound as IDs.
        Route::get('/unread', [ChatController::class, 'getUnreadCount'])->name('unread');
        Route::post('/message', [ChatController::class, 'store'])->name('message');
        Route::post('/send', [ChatController::class, 'apiSend'])->name('send');
        Route::post('/start', [ChatController::class, 'startConversation'])->name('start');
        Route::get('/{conversation}', [ChatController::class, 'show'])->name('show');
        Route::get('/{conversation}/messages', [ChatController::class, 'apiMessages'])->name('messages');
        Route::post('/{conversation}/read', [ChatController::class, 'markAsRead'])->name('read');
        Route::post('/{conversation}/close', [ChatController::class, 'closeConversation'])->name('close');
    });
});

// Public task discovery. Completing or publishing a task still requires an account.
Route::prefix('tasks')->name('tasks.')->group(function () {
    Route::get('/', [TaskController::class, 'index'])->name('index');
    Route::get('/{task}', [TaskController::class, 'show'])->name('show');
});

// Professional Services (Hire) - Available to all authenticated users to view but restricted for them to create/order until unlocked
Route::prefix('services')->name('professional-services.')->group(function () {
    // Public - Browse services
    Route::get('/', [ProfessionalServiceController::class, 'index'])->name('index');
    Route::get('/search', [ProfessionalServiceController::class, 'index'])->name('search');

    // Service provider directory
    Route::get('/directory', [ProfessionalServiceController::class, 'directory'])->name('directory');
    Route::get('/provider/{userId}', [ProfessionalServiceController::class, 'providerProfile'])->name('provider-profile');

    // Protected routes - require authentication/unlocked feature access
    Route::middleware(['auth', 'check.email.required', 'feature.access:professional_services'])->group(function () {
        // Create service
        Route::get('/create', [ProfessionalServiceController::class, 'create'])->name('create');
        Route::post('/store', [ProfessionalServiceController::class, 'store'])->name('store');

        // My services
        Route::get('/my-services', [ProfessionalServiceController::class, 'myServices'])->name('my-services');
        Route::post('/{service}/photos', [ProfessionalServiceController::class, 'servicePhotos'])->middleware('throttle:20,10')->name('photos');

        // Order
        Route::post('/{service}/order', [ProfessionalServiceController::class, 'createOrder'])->name('order');
        Route::get('/checkout/resume', [ProfessionalServiceController::class, 'resumeCheckout'])->name('checkout.resume');

        // My orders (buyer)
        Route::get('/orders', [ProfessionalServiceController::class, 'myOrders'])->name('orders.index');
        Route::get('/orders/{order}', [ProfessionalServiceController::class, 'showOrder'])->name('orders.show');
        Route::post('/orders/{order}/approve', [ProfessionalServiceController::class, 'approveOrder'])->name('orders.approve');
        Route::post('/orders/{order}/revision', [ProfessionalServiceController::class, 'requestRevision'])->name('orders.revision');
        Route::post('/orders/{order}/cancel', [ProfessionalServiceController::class, 'cancelOrder'])->name('orders.cancel');
        Route::post('/orders/{order}/message', [ProfessionalServiceController::class, 'sendMessage'])->name('orders.message');
        Route::post('/orders/{order}/review', [ProfessionalServiceController::class, 'leaveReview'])->name('orders.review');

        // My sales (seller)
        Route::get('/sales', [ProfessionalServiceController::class, 'mySales'])->name('sales.index');
        Route::post('/orders/{order}/deliver', [ProfessionalServiceController::class, 'deliverOrder'])->name('orders.deliver');

        // Provider profile
        Route::get('/profile/edit', [ProfessionalServiceController::class, 'editProfile'])->name('edit-profile');
        Route::put('/profile', [ProfessionalServiceController::class, 'updateProfile'])->name('update-profile');

        // Contact seller
        Route::post('/contact', [ProfessionalServiceController::class, 'contact'])->name('contact');
    });

    // Single service view (public)
    Route::get('/{service}', [ProfessionalServiceController::class, 'show'])->name('show');
});

// Growth Marketplace - Available to all authenticated users to view, but restricted for them  until unlocked
Route::prefix('growth')->name('growth.')->group(function () {
    // Public - Browse
    Route::get('/', [GrowthController::class, 'index'])->name('index');

    // Protected routes - require authentication/unlocked feature access
    Route::middleware(['auth', 'check.email.required', 'feature.access:growth_listings'])->group(function () {
        // Create listing - MUST be before /{type} route
        Route::get('/create', [GrowthController::class, 'create'])->name('create');
        Route::post('/store', [GrowthController::class, 'store'])->name('store');

        // My listings
        Route::get('/my-listings', [GrowthController::class, 'myListings'])->name('my-listings');

        // Order
        Route::post('/{listing}/order', [GrowthController::class, 'createOrder'])->name('order');
        Route::get('/checkout/resume', [GrowthController::class, 'resumeCheckout'])->name('checkout.resume');

        // Orders (buyer)
        Route::get('/orders', [GrowthController::class, 'myOrders'])->name('orders.index');
        Route::get('/orders/{order}', [GrowthController::class, 'showOrder'])->name('orders.show');
        Route::post('/orders/{order}/approve', [GrowthController::class, 'approveOrder'])->name('orders.approve');
        Route::post('/orders/{order}/revision', [GrowthController::class, 'requestRevision'])->name('orders.revision');
        Route::post('/orders/{order}/cancel', [GrowthController::class, 'cancelOrder'])->name('orders.cancel');

        // Sales (seller)
        Route::get('/sales', [GrowthController::class, 'mySales'])->name('sales.index');
        Route::post('/orders/{order}/proof', [GrowthController::class, 'submitProof'])->name('orders.proof');

        // Contact seller
        Route::post('/contact', [GrowthController::class, 'contact'])->name('contact');
    });

    // Type filter - MUST be after /create route
    Route::get('/{type}', [GrowthController::class, 'index'])->name('type');

    // Single listing view (public)
    Route::get('/listing/{listing}', [GrowthController::class, 'show'])->name('show');
});

// Digital Products Marketplace - Available for all users to view , but Restricted for them until unlocked
Route::prefix('products')->name('digital-products.')->group(function () {
    // Public - Browse
    Route::get('/', [DigitalProductController::class, 'index'])->name('index');
    Route::get('/featured', [DigitalProductController::class, 'featured'])->name('featured');

    // Protected routes - require authentication/unlocked feature access
    Route::middleware(['auth', 'check.email.required', 'feature.access:digital_products'])->group(function () {
        // Create product
        Route::get('/create', [DigitalProductController::class, 'create'])->name('create');
        Route::post('/store', [DigitalProductController::class, 'store'])->name('store');

        // My products
        Route::get('/my-products', [DigitalProductController::class, 'myProducts'])->name('my-products');
        Route::get('/my-products/{product}/edit', [DigitalProductController::class, 'edit'])->name('edit');
        Route::put('/my-products/{product}', [DigitalProductController::class, 'update'])->name('update');
        Route::delete('/my-products/{product}', [DigitalProductController::class, 'destroy'])->name('destroy');

        // Purchase
        Route::post('/{product}/purchase', [DigitalProductController::class, 'purchase'])->name('purchase');
        Route::get('/purchase/resume', [DigitalProductController::class, 'resumePurchase'])->name('purchase.resume');

        // My purchases
        Route::get('/purchases', [DigitalProductController::class, 'myPurchases'])->name('my-purchases');
        Route::get('/orders/{order}/download', [DigitalProductController::class, 'download'])->name('download');
        Route::post('/orders/{order}/confirm', [DigitalProductController::class, 'confirmReceipt'])->name('confirm-receipt');

        // Reviews
        Route::post('/{product}/review', [DigitalProductController::class, 'review'])->name('review');
    });

    // Single product view (public)
    Route::get('/{product}', [DigitalProductController::class, 'show'])->name('show');
});

// Client project briefs are a separate primary marketplace from employment vacancies.
Route::get('/gigs', [JobController::class, 'index'])->defaults('opportunity_kind', 'gig')->name('gigs.index');
Route::get('/gigs/create', [JobController::class, 'create'])->defaults('opportunity_kind', 'gig')->middleware(['auth', 'check.email.required', 'feature.access:task_creation'])->name('gigs.create');

// Job Board- Available for all users to view, but Restricted for them until unlocked
Route::prefix('jobs')->name('jobs.')->group(function () {
    // Public - Browse
    Route::get('/', [JobController::class, 'index'])->name('index');

    // Protected routes - require authentication/unlocked feature access
    Route::middleware(['auth', 'check.email.required', 'feature.access:task_creation'])->group(function () {
        // Create job
        Route::get('/create', [JobController::class, 'create'])->name('create');
        Route::post('/store', [JobController::class, 'store'])->name('store');

        // My jobs
        Route::get('/my-jobs', [JobController::class, 'myJobs'])->name('my-jobs');
        Route::get('/{job}/edit', [JobController::class, 'edit'])->name('edit');
        Route::put('/{job}', [JobController::class, 'update'])->name('update');
        Route::delete('/{job}', [JobController::class, 'destroy'])->name('destroy');
        Route::post('/{job}/close', [JobController::class, 'close'])->name('close');

        // Applications
        Route::post('/applications/{application}/hire', [JobController::class, 'hireApplicant'])->name('hire');
        Route::post('/applications/{application}/reject', [JobController::class, 'rejectApplicant'])->name('reject');
    });

    // Basic applications and bookmarks are free; optional assistance is quoted separately.
    Route::middleware(['auth', 'check.email.required'])->group(function () {
        Route::get('/applications', [JobController::class, 'applications'])->name('applications');
        Route::post('/{job}/apply', [JobController::class, 'apply'])->name('apply');
        Route::post('/{job}/save', [JobController::class, 'save'])->name('save');
        Route::delete('/{job}/save', [JobController::class, 'unsave'])->name('unsave');
        Route::post('/applications/{application}/withdraw', [JobController::class, 'withdrawApplication'])->name('withdraw');
    });

    // Single job view (public)
    Route::get('/{job}', [JobController::class, 'show'])->name('show');
});

// Contracts and milestone workrooms
Route::prefix('contracts')->name('contracts.')->middleware(['auth', 'check.email.required'])->group(function () {
    Route::get('/', [\App\Http\Controllers\ContractController::class, 'index'])->name('index');
    Route::get('/{contract}', [\App\Http\Controllers\ContractController::class, 'show'])->name('show');
    Route::post('/{contract}/milestones', [\App\Http\Controllers\ContractController::class, 'storeMilestone'])->name('milestones.store');
    Route::post('/{contract}/milestones/{milestone}/fund', [\App\Http\Controllers\ContractController::class, 'fund'])->name('milestones.fund');
    Route::post('/{contract}/milestones/{milestone}/start', [\App\Http\Controllers\ContractController::class, 'start'])->name('milestones.start');
    Route::post('/{contract}/milestones/{milestone}/submit', [\App\Http\Controllers\ContractController::class, 'submit'])->name('milestones.submit');
    Route::post('/{contract}/milestones/{milestone}/revision', [\App\Http\Controllers\ContractController::class, 'requestRevision'])->name('milestones.revision');
    Route::post('/{contract}/milestones/{milestone}/approve', [\App\Http\Controllers\ContractController::class, 'approve'])->name('milestones.approve');
    Route::post('/{contract}/milestones/{milestone}/dispute', [\App\Http\Controllers\ContractController::class, 'dispute'])->middleware('throttle:10,1')->name('milestones.dispute');
    Route::post('/{contract}/review', [\App\Http\Controllers\ContractController::class, 'review'])->middleware('throttle:10,1')->name('review');
    Route::get('/{contract}/milestones/{milestone}/files/{fileIndex}', [\App\Http\Controllers\ContractController::class, 'download'])->where('fileIndex', '[0-9]+')->name('milestones.download');
});

// Escrow Management
Route::prefix('escrow')->name('escrow.')->group(function () {
    Route::middleware(['auth', 'check.email.required'])->group(function () {
        Route::get('/', [EscrowController::class, 'index'])->name('index');
        Route::get('/active', [EscrowController::class, 'active'])->name('active');
        Route::get('/released', [EscrowController::class, 'released'])->name('released');
        Route::get('/disputed', [EscrowController::class, 'disputed'])->name('disputed');
        Route::get('/{escrow}', [EscrowController::class, 'show'])->name('show');
        Route::post('/{escrow}/release', [EscrowController::class, 'release'])->name('release');
        Route::post('/{escrow}/cancel', [EscrowController::class, 'cancel'])->name('cancel');
    });
});

// Disputes
Route::prefix('disputes')->name('disputes.')->group(function () {
    Route::middleware(['auth', 'check.email.required'])->group(function () {
        Route::get('/', [DisputeController::class, 'index'])->name('index');
        Route::get('/create', [DisputeController::class, 'create'])->name('create');
        Route::post('/store', [DisputeController::class, 'store'])->name('store');
        Route::get('/{dispute}', [DisputeController::class, 'show'])->name('show');
        Route::post('/{dispute}/respond', [DisputeController::class, 'respond'])->name('respond');
        Route::post('/{dispute}/evidence', [DisputeController::class, 'submitEvidence'])->name('evidence');
    });
});

// Verification Center
// Verified badge: ID check with a small review fee (VerifiedBadgeController).
Route::middleware(['auth', 'check.email.required'])->group(function () {
    Route::get('/get-verified', [\App\Http\Controllers\VerifiedBadgeController::class, 'show'])->name('verified.show');
    Route::post('/get-verified', [\App\Http\Controllers\VerifiedBadgeController::class, 'submit'])->middleware('throttle:6,10')->name('verified.submit');
    Route::post('/get-verified/pay', [\App\Http\Controllers\VerifiedBadgeController::class, 'pay'])->middleware('throttle:10,1')->name('verified.pay');
    Route::get('/business', fn () => \App\Services\EmployerEarnings::businessPrice() > 0 ? view('business.show') : redirect()->route('jobs.create')->with('success', 'Posting jobs on SwiftKudi is free.'))->name('business.show');
    Route::post('/get-verified/business', [\App\Http\Controllers\VerifiedBadgeController::class, 'submitBusiness'])->middleware('throttle:6,10')->name('verified.business');
    Route::post('/get-verified/business/pay', [\App\Http\Controllers\VerifiedBadgeController::class, 'payBusiness'])->middleware('throttle:10,1')->name('verified.business.pay');
});

Route::prefix('verification')->name('verification.')->group(function () {
    Route::middleware(['auth', 'check.email.required'])->group(function () {
        Route::get('/', fn () => redirect()->route('verified.show'))->name('index');
        Route::post('/email', [VerificationController::class, 'submitEmail'])->name('email');
        Route::post('/phone', [VerificationController::class, 'submitPhone'])->name('phone');
        Route::post('/phone/verify-code', [VerificationController::class, 'verifyPhone'])->name('phone.verify-code');
        Route::post('/identity', [VerificationController::class, 'submitIdentity'])->name('identity');
        Route::post('/address', [VerificationController::class, 'submitAddress'])->name('address');
    });
});

// Boost & Promotion
Route::prefix('boost')->name('boost.')->group(function () {
    Route::middleware(['auth', 'check.email.required'])->group(function () {
        Route::get('/', [BoostController::class, 'index'])->name('index');
        Route::get('/items', [BoostController::class, 'getItems'])->name('items');
        Route::post('/activate', [BoostController::class, 'activate'])->name('activate');
        Route::post('/extend/{boost}', [BoostController::class, 'extend'])->name('extend');
        Route::delete('/cancel/{boost}', [BoostController::class, 'cancel'])->name('cancel');
    });
});

// CSRF token endpoint for AJAX keep-alives
Route::get('/_csrf-token', function(){
    return response()->json([
        'token' => csrf_token(),
        'session_lifetime' => config('session.lifetime')
    ]);
});

require __DIR__.'/auth.php';

Route::middleware(['auth','throttle:30,1'])->group(function(){
 Route::post('/assistance',[\App\Http\Controllers\AssistanceController::class,'store'])->name('assistance.store');
 Route::post('/assistance/{id}/accept',[\App\Http\Controllers\AssistanceController::class,'accept'])->whereNumber('id')->name('assistance.accept');
 Route::post('/assistance/{id}/cancel',[\App\Http\Controllers\AssistanceController::class,'cancel'])->whereNumber('id')->name('assistance.cancel');
});
Route::get('/admin/assistance',[\App\Http\Controllers\AssistanceController::class,'admin'])->name('admin.assistance');
Route::post('/admin/assistance/{id}',[\App\Http\Controllers\AssistanceController::class,'update'])->whereNumber('id')->name('admin.assistance.update');

// Direct platform-fee checkout never credits a customer wallet or pays a seller.
Route::middleware(['auth','verified'])->group(function(){
 Route::get('/platform-fees', [\App\Http\Controllers\PlatformFeeController::class,'index'])->name('platform-fees.index');
 Route::post('/fees/start', [\App\Http\Controllers\PlatformFeeController::class,'start'])->middleware('throttle:10,1')->name('fees.start');
 Route::post('/platform-fees/checkout', [\App\Http\Controllers\PlatformFeeController::class,'checkout'])->middleware('throttle:10,1')->name('platform-fees.checkout');
 Route::get('/platform-fees/callback', [\App\Http\Controllers\PlatformFeeController::class,'callback'])->middleware('throttle:30,1')->name('platform-fees.callback');
 Route::get('/connect-direct/{kind}/{id}', \App\Http\Controllers\DirectDealController::class)->whereNumber('id')->name('direct-deal');
});
Route::post('/webhooks/platform-fees/paystack',[\App\Http\Controllers\PlatformFeeController::class,'webhook'])->name('platform-fees.webhook');

// Members' reviews of SwiftKudi: public list of approved reviews; writing needs an account.
Route::get('/reviews', [\App\Http\Controllers\SiteReviewController::class, 'index'])->name('reviews.index');
Route::middleware('auth')->group(function () {
    Route::get('/reviews/write', [\App\Http\Controllers\SiteReviewController::class, 'create'])->name('reviews.create');
    Route::post('/reviews', [\App\Http\Controllers\SiteReviewController::class, 'store'])->middleware('throttle:5,1')->name('reviews.store');
});
