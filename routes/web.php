<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CommercialClientController;
use App\Http\Controllers\CommercialClientImportController;
use App\Http\Controllers\CommercialClientSubmissionController;
use App\Http\Controllers\CommercialController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ClientController as AdminClientController;
use App\Http\Controllers\VehicleController as AdminVehicleController;
use App\Http\Controllers\DocumentController as AdminDocumentController;
use App\Http\Controllers\Admin\TicketController as AdminTicketController;
use App\Http\Controllers\Client\TicketController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\Client\DashboardController as ClientDashboardController;
use App\Http\Controllers\Client\NotificationLogController as ClientNotificationLogController;
use App\Http\Controllers\Client\NotificationPreferenceController;
use App\Http\Controllers\Client\PaymentController as ClientPaymentController;
use App\Http\Controllers\Client\ReferralController as ClientReferralController;
use App\Http\Controllers\Client\ReminderController as ClientReminderController;
use App\Http\Controllers\Client\SubscriptionController as ClientSubscriptionController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\PlanServiceFeeController;
use App\Http\Controllers\Admin\ReferralController as AdminReferralController;
use App\Http\Controllers\Admin\ReminderController as AdminReminderController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\ServiceFeeController;
use App\Http\Controllers\Admin\ServiceLocationController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Admin\SubscriptionController as AdminSubscriptionController;
use App\Http\Controllers\NearbyServiceController;
use App\Models\ServiceFee;
use App\Models\ServiceLocation;
use App\Services\PublicSeoSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

Route::get('/', [\App\Http\Controllers\PublicController::class, 'home'])->name('home');
Route::get('/solutions', [\App\Http\Controllers\PublicController::class, 'solutions'])->name('public.solutions');
Route::get('/solutions/fleet', [\App\Http\Controllers\PublicController::class, 'solutionFleet'])->name('public.solutions.fleet');
Route::get('/solutions/gestion-de-flotte', [\App\Http\Controllers\PublicController::class, 'legacySolutionFleet'])->name('public.solutions.fleet.legacy');
Route::get('/solutions/particuliers', [\App\Http\Controllers\PublicController::class, 'solutionParticuliers'])->name('public.solutions.particuliers');
Route::get('/solutions/assurances-documents', [\App\Http\Controllers\PublicController::class, 'solutionDocuments'])->name('public.solutions.documents');
Route::get('/solutions/rappels-automatiques', [\App\Http\Controllers\PublicController::class, 'solutionRappels'])->name('public.solutions.rappels');
Route::get('/tarifs', [\App\Http\Controllers\PublicController::class, 'tarifs'])->name('public.tarifs');
Route::get('/services-a-proximite', [NearbyServiceController::class, 'index'])->name('public.nearby.index');
Route::post('/services-a-proximite/recherche', [NearbyServiceController::class, 'nearest'])
    ->middleware('throttle:30,1')->name('public.nearby.nearest');
Route::get('/a-propos', [\App\Http\Controllers\PublicController::class, 'about'])->name('public.about');
Route::get('/aide', [\App\Http\Controllers\PublicController::class, 'help'])->name('public.help');
Route::get('/mentions-legales', [\App\Http\Controllers\PublicController::class, 'legal'])->name('public.legal');
Route::get('/confidentialite', [\App\Http\Controllers\PublicController::class, 'privacy'])->name('public.privacy');
Route::get('/contact', [\App\Http\Controllers\PublicController::class, 'contact'])->name('public.contact');
Route::post('/contact', [\App\Http\Controllers\PublicController::class, 'submitContact'])
    ->middleware('throttle:3,1') // Anti-spam: 3 attempts per minute
    ->name('public.contact.submit');
Route::get('/visite-technique', [\App\Http\Controllers\PublicController::class, 'technicalVisit'])->name('public.technical-visit');
Route::post('/visite-technique', [\App\Http\Controllers\PublicController::class, 'submitTechnicalVisit'])
    ->middleware('throttle:3,1')
    ->name('public.technical-visit.submit');
Route::get('/visite-technique/dossier/{token}', [\App\Http\Controllers\PublicServiceRequestPortalController::class, 'show'])
    ->middleware('throttle:20,1')
    ->name('public.technical-visit.dossier.show');
Route::get('/visite-technique/dossier/{token}/paiement', [\App\Http\Controllers\PublicServiceRequestPortalController::class, 'payment'])
    ->middleware('throttle:20,1')
    ->name('public.technical-visit.dossier.payment');
Route::post('/visite-technique/dossier/{token}/paiement', [\App\Http\Controllers\PublicServiceRequestPortalController::class, 'storePayment'])
    ->middleware('throttle:5,1')
    ->name('public.technical-visit.dossier.payment.store');
Route::get('/visite-technique/dossier/{token}/succes', [\App\Http\Controllers\PublicServiceRequestPortalController::class, 'success'])
    ->middleware('throttle:20,1')
    ->name('public.technical-visit.dossier.success');
Route::get('/visite-technique/dossier/{token}/annule', [\App\Http\Controllers\PublicServiceRequestPortalController::class, 'cancelled'])
    ->middleware('throttle:20,1')
    ->name('public.technical-visit.dossier.cancelled');

// Language Switcher
Route::get('locale/{lang}', function (Request $request, string $lang) {
    $availableLocales = config('app.available_locales', ['fr', 'en']);
    $defaultLocale = config('app.locale', 'fr');

    $locale = in_array($lang, $availableLocales, true)
        ? $lang
        : $defaultLocale;

    $request->session()->put('locale', $locale);
    App::setLocale($locale);
    $request->setLocale($locale);

    $previousUrl = url()->previous();
    $currentUrl = $request->fullUrl();

    if (! is_string($previousUrl) || $previousUrl === '' || $previousUrl === $currentUrl) {
        return redirect()->route('home');
    }

    return redirect()->to($previousUrl);
})->middleware('throttle:30,1')->name('locale.switch');

Route::get('/dashboard', function () {
    $user = auth()->user();

    if (! $user instanceof \App\Models\User || ! $user->hasRecognizedDashboardRole()) {
        return redirect()->route('profile.edit');
    }

    return redirect()->route($user->dashboardRouteName());
})->middleware(['auth', 'active.account', 'verified'])->name('dashboard');

Route::middleware(['auth', 'active.account'])->group(function () {
    Route::get('/app/tableau-de-bord', [ClientDashboardController::class, 'index'])
        ->middleware('verified')
        ->name('client.dashboard');

    Route::middleware('verified.client-sensitive')->group(function () {
        Route::get('/vehicles/create', [\App\Http\Controllers\VehicleController::class, 'create'])->name('vehicles.create');
        Route::post('/vehicles', [\App\Http\Controllers\VehicleController::class, 'store'])->name('vehicles.store');
    });

    Route::resource('vehicles', \App\Http\Controllers\VehicleController::class)->except(['create', 'store']);

    // Documents (Client)
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::get('/documents/{document}/renew', [DocumentController::class, 'renew'])
        ->middleware('verified.client-sensitive')
        ->name('documents.renew');
    Route::patch('/documents/{document}/archive', [DocumentController::class, 'archive'])->name('documents.archive');
    Route::middleware('verified.client-sensitive')->group(function () {
        Route::get('/documents/create', [DocumentController::class, 'create'])->name('documents.create');
        Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
    });
    Route::resource('documents', DocumentController::class)->except(['create', 'store']);

    // Tickets (Client)
    Route::post('/tickets/{ticket}/reply', [TicketController::class, 'reply'])->name('tickets.reply');
    Route::get('/tickets/messages/{message}/attachment', [TicketController::class, 'downloadAttachment'])
        ->name('tickets.messages.download');
    Route::resource('tickets', TicketController::class);

    // Service Requests (Client)
    Route::get('/app/requests/{serviceRequest}/pay', [\App\Http\Controllers\Client\RequestController::class, 'pay'])
        ->middleware('app.role:client')
        ->name('client.requests.pay');
    Route::post('/app/requests/{serviceRequest}/accept-included', [\App\Http\Controllers\Client\RequestController::class, 'acceptIncluded'])
        ->middleware('app.role:client')
        ->name('client.requests.accept-included');
    Route::resource('requests', \App\Http\Controllers\Client\RequestController::class)
        ->middleware('app.role:client')
        ->only(['index', 'create', 'store', 'show'])
        ->parameters(['requests' => 'serviceRequest'])
        ->names('client.requests');
    Route::middleware('verified.client-sensitive')
        ->controller(\App\Http\Controllers\Client\RenewalRequestController::class)
        ->group(function () {
            Route::get('/app/documents/{document}/renouvellement', 'create')->name('client.requests.renewal.create');
            Route::post('/app/documents/{document}/renouvellement', 'store')->name('client.requests.renewal.store');
        });

    Route::get('/app/preferences/notifications', [NotificationPreferenceController::class, 'edit'])
        ->name('notification-preferences.edit');
    Route::patch('/app/preferences/notifications', [NotificationPreferenceController::class, 'update'])
        ->name('notification-preferences.update');

    Route::get('/app/notifications', [ClientNotificationLogController::class, 'index'])
        ->name('client.notifications.index');

    Route::get('/app/reminders', [ClientReminderController::class, 'index'])->name('client.reminders.index');

    Route::get('/app/payments', [ClientPaymentController::class, 'index'])->name('client.payments.index');
    Route::get('/app/payments/create', [ClientPaymentController::class, 'create'])->name('client.payments.create');
    Route::post('/app/payments', [ClientPaymentController::class, 'store'])->name('client.payments.store');
    Route::get('/app/payments/success', [ClientPaymentController::class, 'success'])->name('client.payments.success');
    Route::get('/app/payments/cancelled', [ClientPaymentController::class, 'cancelled'])->name('client.payments.cancelled');
    Route::get('/app/payments/{payment}', [ClientPaymentController::class, 'show'])->name('client.payments.show');
    Route::get('/app/abonnement', [ClientSubscriptionController::class, 'show'])
        ->name('client.subscription.show');
    Route::post('/app/abonnement/checkout', [ClientSubscriptionController::class, 'checkout'])
        ->middleware('verified.client-sensitive')
        ->name('client.subscription.checkout');
    Route::get('/app/parrainage', [ClientReferralController::class, 'index'])
        ->name('client.referrals.index');

    Route::get('/search', [\App\Http\Controllers\SearchController::class, 'index'])->name('search');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Admin Routes
Route::middleware(['auth', 'active.account', 'app.role:admin|prestataire|collaborateur'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [AdminDashboardController::class, 'index']); // Alias for backward compatibility

    // Vehicles (Admin)
    Route::post('/vehicles/{vehicle}/partners', [\App\Http\Controllers\Admin\VehicleAssignmentController::class, 'store'])->name('vehicles.partners.store');
    Route::delete('/vehicles/{vehicle}/partners/{partner}', [\App\Http\Controllers\Admin\VehicleAssignmentController::class, 'destroy'])->name('vehicles.partners.destroy');
    Route::delete('/vehicles/{vehicle}/orphan', [AdminVehicleController::class, 'destroyOrphan'])->name('vehicles.orphans.destroy');
    Route::get('/vehicles/export', [AdminVehicleController::class, 'export'])->name('vehicles.export');
    Route::resource('vehicles', AdminVehicleController::class);

    // Users (Admin)
    Route::patch('/users/{user}/toggle-status', [\App\Http\Controllers\Admin\UserController::class, 'toggleStatus'])->name('users.toggle-status');
    Route::resource('users', \App\Http\Controllers\Admin\UserController::class);

    // Documents (Admin)
    Route::post('/documents/{document}/regenerate-echeances', [AdminDocumentController::class, 'regenerateEcheances'])->name('documents.regenerate-echeances');
    Route::get('/documents/{document}/download', [AdminDocumentController::class, 'download'])->name('documents.download');
    Route::resource('documents', AdminDocumentController::class);

    // Clients (Admin)
    Route::get('/clients/import-template', [AdminClientController::class, 'downloadTemplate'])->name('clients.import-template');
    Route::post('/clients/import', [AdminClientController::class, 'import'])->name('clients.import');
    Route::patch('/clients/{client}/lifecycle', [AdminClientController::class, 'updateLifecycle'])->name('clients.lifecycle.update');
    Route::resource('clients', AdminClientController::class);

    Route::get('/public-service-requests', [\App\Http\Controllers\Admin\PublicServiceRequestController::class, 'index'])->name('public-service-requests.index');
    Route::get('/public-service-requests/{publicServiceRequest}', [\App\Http\Controllers\Admin\PublicServiceRequestController::class, 'show'])->name('public-service-requests.show');
    Route::patch('/public-service-requests/{publicServiceRequest}', [\App\Http\Controllers\Admin\PublicServiceRequestController::class, 'update'])->name('public-service-requests.update');
    Route::post('/public-service-requests/{publicServiceRequest}/convert', [\App\Http\Controllers\Admin\PublicServiceRequestController::class, 'convert'])->name('public-service-requests.convert');
    Route::delete('/public-service-requests/{publicServiceRequest}', [\App\Http\Controllers\Admin\PublicServiceRequestController::class, 'destroy'])->name('public-service-requests.destroy');

    // Notifications (Admin)
    Route::get('/settings', [AdminSettingsController::class, 'index'])->name('settings.index');
    Route::patch('/settings/subscriptions', [AdminSettingsController::class, 'updateSubscriptionSales'])
        ->name('settings.subscriptions.update');
    Route::patch('/settings/seo/{page}', [AdminSettingsController::class, 'updateSeo'])
        ->whereIn('page', array_keys(PublicSeoSettings::PAGES))->name('settings.seo.update');
    Route::middleware('can:manage,'.ServiceLocation::class)->group(function () {
        Route::resource('etablissements-partenaires', ServiceLocationController::class)
            ->parameters(['etablissements-partenaires' => 'location'])
            ->names('service-locations')->except('show');
    });
    Route::middleware('can:manageCommercials,'.\App\Models\User::class)
        ->controller(CommercialController::class)->prefix('commerciaux')->name('commercials.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/attributions', 'updateAttribution')->name('attributions.update');
            Route::controller(CommercialClientSubmissionController::class)->prefix('demandes')->name('submissions.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/{submission}', 'show')->whereNumber('submission')->name('show');
                Route::post('/{submission}/approve', 'approve')->whereNumber('submission')->name('approve');
            });
            Route::get('/{commercial}', 'show')->whereNumber('commercial')->withTrashed()->name('show');
        });
    Route::get('/subscriptions', [AdminSubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::middleware('can:manage,'.ServiceFee::class)->group(function () {
        Route::get('/subscriptions/{plan:code}/service-fees', [PlanServiceFeeController::class, 'index'])
            ->name('subscriptions.service-fees.index');
        Route::get('/subscriptions/{plan:code}/service-fees/{serviceFee}/edit', [PlanServiceFeeController::class, 'edit'])
            ->withoutScopedBindings()
            ->name('subscriptions.service-fees.edit');
        Route::patch('/subscriptions/{plan:code}/service-fees/{serviceFee}', [PlanServiceFeeController::class, 'update'])
            ->withoutScopedBindings()
            ->name('subscriptions.service-fees.update');
    });
    Route::get('/subscriptions/plans/{plan}/edit', [AdminSubscriptionController::class, 'editPlan'])->name('subscriptions.plans.edit');
    Route::patch('/subscriptions/plans/{plan}', [AdminSubscriptionController::class, 'updatePlan'])->name('subscriptions.plans.update');
    Route::get('/subscriptions/clients/{client}/edit', [AdminSubscriptionController::class, 'editClient'])->name('subscriptions.clients.edit');
    Route::patch('/subscriptions/clients/{client}', [AdminSubscriptionController::class, 'updateClient'])->name('subscriptions.clients.update');
    Route::post('/settings/maintenance/{action}', [AdminSettingsController::class, 'runMaintenance'])->name('settings.maintenance.run');
    Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
    Route::get('/reminders', [AdminReminderController::class, 'index'])->name('reminders.index');
    Route::get('/notifications', [\App\Http\Controllers\Admin\NotificationLogController::class, 'index'])->name('notifications.index');
    Route::middleware('can:manageIntegrations,'.\App\Models\User::class)
        ->controller(\App\Http\Controllers\Admin\IntegrationController::class)
        ->prefix('integrations')->name('integrations.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'update')->name('update');
            Route::post('/test', 'test')->middleware('throttle:6,1,integration-messaging:')->name('test');
            Route::post('/fedapay', 'updateFedapay')->name('fedapay.update');
            Route::post('/fedapay/test', 'testFedapay')->middleware('throttle:5,1')->name('fedapay.test');
        });

    // Payments (Admin)
    Route::get('/payments', [AdminPaymentController::class, 'index'])->name('payments.index');
    Route::get('/payments/{payment}', [AdminPaymentController::class, 'show'])->name('payments.show');
    Route::post('/payments/{payment}/refund-reconciliation', [AdminPaymentController::class, 'recordRefundReconciliation'])
        ->name('payments.refund-reconciliation');
    Route::post('/payments/{payment}/refund-status', [AdminPaymentController::class, 'refreshRefundStatus'])
        ->middleware('throttle:6,1')->name('payments.refund-status');
    Route::post('/payments/{payment}/refund', [AdminPaymentController::class, 'refund'])->name('payments.refund');

    // Referrals (Admin)
    Route::get('/referrals', [AdminReferralController::class, 'index'])->name('referrals.index');
    Route::patch('/referrals/{parrainage}/validate', [AdminReferralController::class, 'validateSponsorship'])->name('referrals.validate');
    Route::patch('/referrals/{parrainage}/reject', [AdminReferralController::class, 'rejectSponsorship'])->name('referrals.reject');
    Route::delete('/referrals/{parrainage}', [AdminReferralController::class, 'destroy'])->name('referrals.destroy');

    // Tickets (Admin)
    Route::post('/tickets/{ticket}/reply', [AdminTicketController::class, 'reply'])->name('tickets.reply');
    Route::get('/tickets/messages/{message}/attachment', [AdminTicketController::class, 'downloadAttachment'])
        ->name('tickets.messages.download');
    Route::patch('/tickets/{ticket}/status', [AdminTicketController::class, 'updateStatus'])->name('tickets.status');
    Route::resource('tickets', AdminTicketController::class);

    // Requests (Admin)
    Route::patch('/service-fees/{serviceFee}/publication', [ServiceFeeController::class, 'publication'])
        ->middleware('can:manage,'.ServiceFee::class)
        ->name('service-fees.publication');
    Route::resource('service-fees', ServiceFeeController::class)
        ->middleware('can:manage,'.ServiceFee::class)
        ->except('show')
        ->parameters(['service-fees' => 'serviceFee']);
    Route::patch('/requests/{serviceRequest}/assignment', [\App\Http\Controllers\Admin\RequestController::class, 'assign'])->name('requests.assign');
    Route::post('/requests/{serviceRequest}/quote', [\App\Http\Controllers\Admin\RequestController::class, 'quote'])->name('requests.quote');
    Route::post('/requests/{serviceRequest}/payment-reminder', [\App\Http\Controllers\Admin\RequestController::class, 'remindPayment'])->name('requests.remind-payment');
    Route::post('/requests/{serviceRequest}/complete', [\App\Http\Controllers\Admin\RequestController::class, 'complete'])->name('requests.complete');
    Route::delete('/requests/{serviceRequest}', [\App\Http\Controllers\Admin\RequestController::class, 'destroy'])->name('requests.destroy');
    Route::resource('requests', \App\Http\Controllers\Admin\RequestController::class)
        ->only(['index', 'show'])
        ->parameters(['requests' => 'serviceRequest']);
});

Route::middleware(['auth', 'active.account', 'app.role:commercial'])->prefix('commercial')->name('commercial.')->group(function () {
    Route::get('/', [CommercialController::class, 'dashboard'])->name('dashboard');
    Route::get('/clients', [CommercialController::class, 'dashboard'])->name('clients.index');
    Route::controller(CommercialClientSubmissionController::class)->prefix('demandes')->name('submissions.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{submission}', 'show')->whereNumber('submission')->name('show');
    });
    Route::controller(CommercialClientController::class)->prefix('clients')->name('clients.')->group(function () {
        Route::middleware('can:registerReferredClient,'.\App\Models\User::class)->group(function () {
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::controller(CommercialClientImportController::class)->prefix('import')->name('import.')->group(function () {
                Route::get('/', 'create')->name('create');
                Route::get('/template', 'downloadTemplate')->name('template');
                Route::post('/preview', 'preview')->name('preview');
                Route::post('/confirm', 'confirm')->name('confirm');
            });
        });
        Route::get('/{client}', 'show')->whereNumber('client')->name('show');
    });
});

// Partner Routes
Route::middleware(['auth', 'active.account', 'verified', 'app.role:partner'])->prefix('partner')->name('partner.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Partner\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [\App\Http\Controllers\Partner\DashboardController::class, 'index']); // Alias

    Route::get('/vehicles', [\App\Http\Controllers\Partner\VehicleController::class, 'index'])->name('vehicles.index');
    Route::get('/vehicles/{vehicle}', [\App\Http\Controllers\Partner\VehicleController::class, 'show'])->name('vehicles.show');

    Route::get('/documents', [\App\Http\Controllers\Partner\DocumentController::class, 'index'])->name('documents.index');

    Route::get('/payments', [\App\Http\Controllers\Partner\PaymentController::class, 'index'])->name('payments.index');

    // Requests (Partner)
    Route::post('/requests/{serviceRequest}/start', [\App\Http\Controllers\Partner\RequestController::class, 'start'])->name('requests.start');
    Route::post('/requests/{serviceRequest}/complete', [\App\Http\Controllers\Partner\RequestController::class, 'complete'])->name('requests.complete');
    Route::resource('requests', \App\Http\Controllers\Partner\RequestController::class)
        ->only(['index', 'show'])
        ->parameters(['requests' => 'serviceRequest']);
});

require __DIR__ . '/auth.php';
