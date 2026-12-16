<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Mobile app API (Sanctum bearer tokens). Read-mostly wrappers over the same models and
// services the website uses, so fees, the free allowance and the Pass behave identically.
Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/auth/login', [V1\AuthController::class, 'login'])->name('auth.login');
        Route::post('/auth/register', [V1\AuthController::class, 'register'])->name('auth.register');
        Route::post('/auth/google', [V1\AuthController::class, 'google'])->name('auth.google');
        Route::post('/auth/forgot-password', [V1\AuthController::class, 'forgotPassword'])->name('auth.forgot');
    });

    Route::get('/jobs', [V1\JobController::class, 'index'])->name('jobs.index');
    Route::get('/jobs/{job}', [V1\JobController::class, 'show'])->name('jobs.show');
    Route::get('/categories', [V1\JobController::class, 'categories'])->name('categories');
    Route::get('/services', [V1\ServiceController::class, 'index'])->name('services.index');
    Route::get('/onboarding', [V1\OnboardingController::class, 'options'])->name('onboarding.options');
    Route::get('/services/{service}', [V1\ServiceController::class, 'show'])->name('services.show');
    Route::get('/providers/{userId}', [V1\ProfileController::class, 'show'])->whereNumber('userId')->name('providers.show');
    Route::get('/pages/{slug}', [V1\PageController::class, 'show'])->name('pages.show');
    Route::get('/funding', [V1\FundingController::class, 'index'])->name('funding.index');
    Route::get('/funding/{id}', [V1\FundingController::class, 'show'])->whereNumber('id')->name('funding.show');
    Route::get('/reviews', [V1\ReviewController::class, 'index'])->name('reviews.index');
    Route::get('/investors', [V1\InvestorController::class, 'index'])->name('investors.index');
    Route::get('/investors/{id}', [V1\InvestorController::class, 'show'])->whereNumber('id')->name('investors.show');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [V1\AuthController::class, 'me'])->name('me');
        Route::post('/auth/logout', [V1\AuthController::class, 'logout'])->name('auth.logout');
        Route::post('/me/delete', [V1\AuthController::class, 'destroy'])->middleware('throttle:5,1')->name('me.delete');

        Route::get('/employer/options', [V1\EmployerController::class, 'options'])->name('employer.options');
        Route::get('/employer/jobs', [V1\EmployerController::class, 'index'])->name('employer.jobs');
        Route::post('/employer/jobs', [V1\EmployerController::class, 'store'])->middleware('throttle:10,1')->name('employer.store');
        Route::get('/employer/jobs/{job}', [V1\EmployerController::class, 'show'])->name('employer.show');
        Route::post('/employer/jobs/{job}/close', [V1\EmployerController::class, 'close'])->name('employer.close');
        Route::post('/employer/applications/{application}/hire', [V1\EmployerController::class, 'hire'])->middleware('throttle:10,1')->name('employer.hire');
        Route::post('/employer/applications/{application}/decline', [V1\EmployerController::class, 'decline'])->name('employer.decline');

        Route::post('/fees/checkout', [V1\FeeController::class, 'checkout'])->middleware('throttle:10,1')->name('fees.checkout');
        Route::post('/fees/verify', [V1\FeeController::class, 'verify'])->middleware('throttle:20,1')->name('fees.verify');
        Route::get('/boost', [V1\FeeController::class, 'boostOptions'])->name('boost.options');
        Route::post('/boost', [V1\FeeController::class, 'boost'])->middleware('throttle:10,1')->name('boost.start');
        Route::get('/feature-state', [V1\FeeController::class, 'featureOptions'])->name('feature.options');
        Route::post('/verified/business', [V1\VerifiedController::class, 'submitBusiness'])->middleware('throttle:6,10')->name('verified.business');
        Route::post('/onboarding', [V1\OnboardingController::class, 'store'])->middleware('throttle:20,1')->name('onboarding.store');
        Route::get('/me/profile', [V1\ProfileController::class, 'mine'])->name('profile.mine');
        Route::post('/me/profile', [V1\ProfileController::class, 'update'])->middleware('throttle:20,1')->name('profile.update');
        Route::post('/services/{service}/contact', [V1\ServiceController::class, 'contact'])->middleware('throttle:20,1')->name('services.contact');
        Route::post('/support', [V1\ChatController::class, 'support'])->middleware('throttle:20,1')->name('chat.support');
        Route::get('/messages/{message}/attachment', [V1\ChatController::class, 'attachment'])->name('chat.attachment');
        Route::get('/verified', [V1\VerifiedController::class, 'show'])->name('verified.show');
        Route::post('/verified', [V1\VerifiedController::class, 'submit'])->middleware('throttle:6,10')->name('verified.submit');
        Route::post('/verified/pay', [V1\VerifiedController::class, 'pay'])->middleware('throttle:10,1')->name('verified.pay');
        Route::post('/verified/verify-payment', [V1\VerifiedController::class, 'verifyPayment'])->middleware('throttle:20,1')->name('verified.verify');

        Route::post('/jobs/{job}/apply', [V1\JobController::class, 'apply'])->middleware('throttle:20,1')->name('jobs.apply');
        Route::post('/jobs/{job}/contact', [V1\JobController::class, 'contact'])->middleware('throttle:20,1')->name('jobs.contact');
        Route::post('/jobs/{job}/save', [V1\JobController::class, 'save'])->name('jobs.save');
        Route::delete('/jobs/{job}/save', [V1\JobController::class, 'unsave'])->name('jobs.unsave');
        Route::get('/applications', [V1\JobController::class, 'applications'])->name('applications');

        Route::get('/conversations', [V1\ChatController::class, 'index'])->name('chat.index');
        Route::post('/conversations', [V1\ChatController::class, 'start'])->middleware('throttle:20,1')->name('chat.start');
        Route::get('/conversations/{conversation}/messages', [V1\ChatController::class, 'messages'])->name('chat.messages');
        Route::post('/conversations/{conversation}/messages', [V1\ChatController::class, 'send'])->middleware('throttle:60,1')->name('chat.send');

        Route::post('/reports', [V1\ModerationController::class, 'report'])->middleware('throttle:10,1')->name('reports.store');
        Route::get('/blocks', [V1\ModerationController::class, 'blocks'])->name('blocks.index');
        Route::post('/blocks', [V1\ModerationController::class, 'block'])->middleware('throttle:20,1')->name('blocks.store');
        Route::delete('/blocks/{userId}', [V1\ModerationController::class, 'unblock'])->whereNumber('userId')->name('blocks.destroy');

        Route::get('/notifications', [V1\NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/{id}/read', [V1\NotificationController::class, 'read'])->name('notifications.read');
        Route::post('/notifications/read-all', [V1\NotificationController::class, 'readAll'])->name('notifications.read-all');

        Route::get('/me/review', [V1\ReviewController::class, 'mine'])->name('reviews.mine');
        Route::post('/reviews', [V1\ReviewController::class, 'store'])->middleware('throttle:5,1')->name('reviews.store');

        Route::get('/pass', [V1\PassController::class, 'show'])->name('pass.show');
        Route::post('/pass/checkout', [V1\PassController::class, 'checkout'])->middleware('throttle:10,1')->name('pass.checkout');
        Route::post('/pass/verify', [V1\PassController::class, 'verify'])->middleware('throttle:20,1')->name('pass.verify');
    });
});
