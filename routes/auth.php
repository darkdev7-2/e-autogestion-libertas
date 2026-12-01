<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::redirect('register', 'client/register')
        ->name('register');

    Route::get('client/register', [RegisteredUserController::class, 'create'])
        ->defaults('auth_space', 'client')
        ->name('client.register');

    Route::post('client/register', [RegisteredUserController::class, 'store'])
        ->defaults('auth_space', 'client')
        ->middleware('throttle:5,1')
        ->name('client.register.store');

    Route::redirect('login', 'client/login')
        ->name('login');

    Route::get('client/login', [AuthenticatedSessionController::class, 'createClient'])
        ->name('client.login');

    Route::post('client/login', [AuthenticatedSessionController::class, 'storeClient'])
        ->defaults('auth_space', 'client')
        ->name('client.login.store');

    Route::get('partner/login', [AuthenticatedSessionController::class, 'createPartner'])
        ->name('partner.login');

    Route::post('partner/login', [AuthenticatedSessionController::class, 'storePartner'])
        ->defaults('auth_space', 'partner')
        ->name('partner.login.store');

    Route::get('admin/login', [AuthenticatedSessionController::class, 'createAdmin'])
        ->name('admin.login');

    Route::post('admin/login', [AuthenticatedSessionController::class, 'storeAdmin'])
        ->defaults('auth_space', 'admin')
        ->name('admin.login.store');

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->defaults('auth_space', 'client')
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->defaults('auth_space', 'client')
        ->middleware('throttle:3,1')
        ->name('password.email');

    Route::get('client/forgot-password', [PasswordResetLinkController::class, 'create'])
        ->defaults('auth_space', 'client')
        ->name('client.password.request');

    Route::post('client/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->defaults('auth_space', 'client')
        ->middleware('throttle:3,1')
        ->name('client.password.email');

    Route::get('partner/forgot-password', [PasswordResetLinkController::class, 'create'])
        ->defaults('auth_space', 'partner')
        ->name('partner.password.request');

    Route::post('partner/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->defaults('auth_space', 'partner')
        ->middleware('throttle:3,1')
        ->name('partner.password.email');

    Route::get('admin/forgot-password', [PasswordResetLinkController::class, 'create'])
        ->defaults('auth_space', 'admin')
        ->name('admin.password.request');

    Route::post('admin/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->defaults('auth_space', 'admin')
        ->middleware('throttle:3,1')
        ->name('admin.password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
