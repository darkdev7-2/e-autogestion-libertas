<?php

use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('mes-vehicules')->name('vehicles.')->group(function () {
    Route::get('/', [VehicleController::class, 'index'])->name('index');
    Route::get('/ajouter', [VehicleController::class, 'create'])->name('create');
    Route::post('/', [VehicleController::class, 'store'])->name('store');
    Route::get('/{vehicle}/modifier', [VehicleController::class, 'edit'])->whereNumber('vehicle')->name('edit');
    Route::patch('/{vehicle}', [VehicleController::class, 'update'])->whereNumber('vehicle')->name('update');
});
