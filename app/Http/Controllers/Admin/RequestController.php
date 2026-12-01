<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RemindServiceRequestPaymentRequest;
use App\Http\Requests\StoreServiceQuoteRequest;
use App\Http\Requests\UpdateServiceRequestAssignmentRequest;
use App\Models\ServiceRequest;
use App\Services\RequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class RequestController extends Controller
{
    public function __construct(
        protected RequestService $requestService
    ) {}

    public function index()
    {
        $this->authorize('viewAny', ServiceRequest::class);

        $requests = ServiceRequest::with(['client', 'partner', 'vehicle', 'publicServiceRequest'])->latest()->get();

        return view('admin.requests.index', compact('requests'));
    }

    public function show(ServiceRequest $serviceRequest)
    {
        $this->authorize('view', $serviceRequest);

        $serviceRequest = $this->requestService->loadForAdminShow($serviceRequest);
        $availablePartners = $this->requestService->availablePartnersFor($serviceRequest);

        return view('admin.requests.show', compact('serviceRequest', 'availablePartners'));
    }

    public function assign(UpdateServiceRequestAssignmentRequest $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $this->authorize('assign', $serviceRequest);

        try {
            $serviceRequest = $this->requestService->assignPartner(
                $serviceRequest,
                $request->user(),
                $request->filled('partner_id') ? $request->integer('partner_id') : null,
            );
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors())->withInput();
        }

        $message = $serviceRequest->partner_id === null
            ? __('La prestation repasse en gestion interne AutoSûr.')
            : __('Affectation partenaire mise à jour.');

        return redirect()
            ->route('admin.requests.show', $serviceRequest)
            ->with('success', $message);
    }

    public function quote(StoreServiceQuoteRequest $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $this->authorize('quote', $serviceRequest);

        $this->requestService->provideQuote(
            $serviceRequest,
            auth()->user(),
            (float) $request->validated('amount'),
            $request->integer('partner_id') ?: null,
        );

        $message = $serviceRequest->isGuestRequest()
            ? __('Devis enregistré. Vous pouvez maintenant partager le lien public pour le paiement.')
            : __('Devis envoyé au client avec succès.');

        return redirect()->route('admin.requests.show', $serviceRequest)->with('success', $message);
    }

    public function remindPayment(RemindServiceRequestPaymentRequest $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $this->authorize('remindPayment', $serviceRequest);

        try {
            $this->requestService->remindPayment($serviceRequest, $request->user());
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return redirect()
            ->route('admin.requests.show', $serviceRequest)
            ->with('success', __('La relance de paiement a été traitée selon le canal disponible pour ce dossier.'));
    }

    public function complete(ServiceRequest $serviceRequest)
    {
        $this->authorize('complete', $serviceRequest);

        $this->requestService->completeRequest($serviceRequest, auth()->user());

        return redirect()->route('admin.requests.show', $serviceRequest)->with('success', __('Prestation marquée comme terminée.'));
    }

    public function destroy(ServiceRequest $serviceRequest): RedirectResponse
    {
        $this->authorize('delete', $serviceRequest);

        $serviceRequest->loadMissing('publicServiceRequest');
        $publicServiceRequest = $serviceRequest->publicServiceRequest;

        try {
            $this->requestService->deleteRequest($serviceRequest);
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->errors()['deletion'][0] ?? __('La prestation ne peut pas être supprimée.'));
        }

        if ($publicServiceRequest !== null) {
            return redirect()
                ->route('admin.public-service-requests.show', $publicServiceRequest)
                ->with('success', __('Prestation supprimée. La demande publique peut de nouveau être qualifiée ou reconvertie.'));
        }

        return redirect()
            ->route('admin.requests.index')
            ->with('success', __('Prestation supprimée.'));
    }
}
