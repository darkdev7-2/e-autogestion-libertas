<?php

use App\Http\Controllers\PaymentController;
use App\Http\Middleware\RequireProfessionalLoginCode;
use App\Http\Middleware\RestrictCommercialAccount;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', RequireProfessionalLoginCode::class, 'active.account', RestrictCommercialAccount::class, 'verified', 'throttle:10,1'])->group(function () {
    Route::get('/payments', [PaymentController::class, 'index'])->name('api.payments.index');
    Route::post('/payments', [PaymentController::class, 'store'])->name('api.payments.store');
    Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('api.payments.show');
});

Route::middleware(['auth', RequireProfessionalLoginCode::class, 'active.account', RestrictCommercialAccount::class, 'verified', 'app.role:admin', 'throttle:10,1'])->group(function () {
    Route::post('/payments/{payment}/refund', [PaymentController::class, 'refund'])->name('api.payments.refund');
});

Route::post('/webhooks/payments/{gateway}/{environment?}', [PaymentController::class, 'webhook'])
    ->where('gateway', 'fedapay')
    ->whereIn('environment', ['sandbox', 'live'])
    ->middleware('throttle:60,1')
    ->name('api.payments.webhook');

// API V1 Routes
Route::prefix('v1')->group(function () {
    // Public routes
    Route::post('auth/login', [\App\Http\Controllers\Api\V1\AuthController::class, 'login'])
        ->middleware('throttle:5,1');

    // Authenticated routes
    Route::middleware(['auth:sanctum', RequireProfessionalLoginCode::class, 'active.account', RestrictCommercialAccount::class])->group(function () {
        Route::post('auth/logout', [\App\Http\Controllers\Api\V1\AuthController::class, 'logout'])
            ->withoutMiddleware(['active.account', RequireProfessionalLoginCode::class]);

        // Documents
        Route::get('documents', [\App\Http\Controllers\Api\V1\DocumentController::class, 'index']);
        Route::post('documents', [\App\Http\Controllers\Api\V1\DocumentController::class, 'store']);
        Route::delete('documents/{id}', [\App\Http\Controllers\Api\V1\DocumentController::class, 'destroy']);

        // Payments
        Route::post('paiements/initier', [\App\Http\Controllers\Api\V1\PaymentController::class, 'initiate']);
    });

    Route::middleware(['auth:sanctum', RequireProfessionalLoginCode::class, 'active.account', RestrictCommercialAccount::class, 'app.role:admin', 'throttle:10,1'])->group(function () {
        Route::post('notifications/email', [\App\Http\Controllers\Api\V1\NotificationController::class, 'sendEmail']);
        Route::post('notifications/sms', [\App\Http\Controllers\Api\V1\NotificationController::class, 'sendSms']);
    });
});
