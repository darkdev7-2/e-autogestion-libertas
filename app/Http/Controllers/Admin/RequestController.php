<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RemindServiceRequestPaymentRequest;
use App\Http\Requests\StoreServiceQuoteRequest;
use App\Http\Requests\UpdateServiceRequestAssignmentRequest;
use App\Models\ServiceRequest;
use App\Models\Vehicle;
use App\Services\RequestService;
use App\Services\ServiceQuotePricing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RequestController extends Controller
{
    public function __construct(
        protected RequestService $requestService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', ServiceRequest::class);

        $filters = $request->validate(['type_vehicule' => ['nullable', 'string', Rule::in(array_keys(Vehicle::TYPES))]]);
        $vehicleType = $filters['type_vehicule'] ?? null;
        $matching = ServiceRequest::query()->forVehicleType($vehicleType);
        $requests = (clone $matching)->with(['client', 'partner', 'vehicle', 'publicServiceRequest'])
            ->withExists('payments')
            ->latest()
            ->orderByDesc('id')
            ->paginate(config('libertas.admin_list_per_page'))
            ->withQueryString();

        $counts = $matching->toBase()
            ->select('status')
            ->selectRaw('COUNT(*) AS total, COUNT(CASE WHEN partner_id IS NULL THEN 1 END) AS unassigned')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        return view('admin.requests.index', [
            'requests' => $requests,
            'vehicleType' => $vehicleType,
            'requestSummary' => [
                'pending' => (int) ($counts->get(ServiceRequest::STATUS_PENDING)?->total ?? 0),
                'quoted' => (int) ($counts->get(ServiceRequest::STATUS_QUOTED)?->total ?? 0),
                'in_progress' => (int) ($counts->get(ServiceRequest::STATUS_IN_PROGRESS)?->total ?? 0),
                'unassigned' => (int) $counts->sum('unassigned'),
            ],
        ]);
    }

    public function show(ServiceRequest $serviceRequest, ServiceQuotePricing $quotePricing)
    {
        $this->authorize('view', $serviceRequest);

        $serviceRequest = $this->requestService->loadForAdminShow($serviceRequest);
        $availablePartners = $this->requestService->availablePartners();
        $quoteOptions = $quotePricing->optionsFor($serviceRequest);
        $requiresCatalog = $quotePricing->requiresCatalog($serviceRequest);
        $quoteCatalogVersion = $quotePricing->catalogVersion($quoteOptions);

        return view('admin.requests.show', compact('serviceRequest', 'availablePartners', 'quoteOptions', 'requiresCatalog', 'quoteCatalogVersion'));
    }

    public function assign(UpdateServiceRequestAssignmentRequest $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        try {
            $serviceRequest = $this->requestService->assignPartner(
                $serviceRequest,
                $request->user(),
                $request->filled('partner_id') ? $request->integer('partner_id') : null,
            );
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors())->withInput();
        }

        $message = $serviceRequest->partner
            ? __('Dossier confié à :name.', ['name' => $serviceRequest->partner->name])
            : __('Dossier repris en interne.');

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
            $request->validated(),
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

    public function destroy(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $this->authorize('delete', $serviceRequest);

        $serviceRequest->loadMissing('publicServiceRequest');
        $publicServiceRequest = $serviceRequest->publicServiceRequest;

        try {
            $this->requestService->deleteRequest($serviceRequest);
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->errors()['deletion'][0] ?? __('La prestation ne peut pas être supprimée.'));
        }

        $redirect = $this->redirectFromAdminList($request, 'admin.requests.index', ['type_vehicule'])
            ?? ($publicServiceRequest ? redirect()->route('admin.public-service-requests.show', $publicServiceRequest)
                : redirect()->route('admin.requests.index'));
        $message = $publicServiceRequest
            ? __('Prestation supprimée. La demande publique peut de nouveau être qualifiée ou reconvertie.')
            : __('Prestation supprimée.');

        return $redirect->with('success', $message);
    }
}
