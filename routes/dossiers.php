<?php

use App\Http\Controllers\ServiceRequestWorkflowController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/mes-demandes', [ServiceRequestWorkflowController::class, 'mine'])->name('dossiers.mine');

    Route::prefix('admin/dossiers')->name('dossiers.admin')->group(function () {
        Route::get('/', [ServiceRequestWorkflowController::class, 'adminIndex']);
        Route::patch('/{dossier}/affectation', [ServiceRequestWorkflowController::class, 'assign'])
            ->whereNumber('dossier')->name('.assign');
        Route::patch('/{dossier}/montant', [ServiceRequestWorkflowController::class, 'validateQuote'])
            ->whereNumber('dossier')->name('.quote');
    });

    Route::prefix('courtier/dossiers')->name('dossiers.broker')->group(function () {
        Route::get('/', [ServiceRequestWorkflowController::class, 'brokerIndex']);
        Route::patch('/{dossier}/statut', [ServiceRequestWorkflowController::class, 'updateStatus'])
            ->whereNumber('dossier')->name('.status');
    });
});
