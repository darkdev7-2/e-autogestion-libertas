<?php

use App\Http\Controllers\RenewalController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/notifications', [RenewalController::class, 'index'])->name('notifications.index');

    Route::prefix('/notifications/vehicules/{vehicle}/renouveler/{type}/{expiry}')
        ->where(['vehicle' => '[0-9]+', 'expiry' => '[0-9]{4}-[0-9]{2}-[0-9]{2}'])
        ->group(function () {
            Route::get('/', [RenewalController::class, 'create'])->name('renewals.create');
            Route::post('/', [RenewalController::class, 'store'])->name('renewals.store');
        });
});
