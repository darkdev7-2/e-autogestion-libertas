<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreServiceQuoteRequest;
use App\Models\ServiceRequest;
use App\Services\RequestService;

class RequestController extends Controller
{
    public function __construct(
        protected RequestService $requestService
    ) {}

    public function index()
    {
        $this->authorize('viewAny', ServiceRequest::class);

        $partner = auth()->user();
        $assignedVehicleIds = $partner->assignedVehicles()->pluck('vehicles.id');

        $requests = ServiceRequest::with(['client', 'vehicle', 'partner', 'publicServiceRequest'])
            ->where(function ($query) use ($partner, $assignedVehicleIds) {
                $query->where('partner_id', $partner->id);

                if ($assignedVehicleIds->isNotEmpty()) {
                    $query->orWhere(function ($unassignedQuery) use ($assignedVehicleIds) {
                        $unassignedQuery
                            ->whereNull('partner_id')
                            ->whereIn('vehicle_id', $assignedVehicleIds);
                    });
                }
            })
            ->latest()
            ->get();

        return view('partner.requests.index', compact('requests'));
    }

    public function show(ServiceRequest $serviceRequest)
    {
        $this->authorize('view', $serviceRequest);

        $serviceRequest->loadMissing(['client', 'vehicle', 'partner', 'publicServiceRequest']);
        return view('partner.requests.show', compact('serviceRequest'));
    }

    public function quote(StoreServiceQuoteRequest $request, ServiceRequest $serviceRequest)
    {
        $this->authorize('quote', $serviceRequest);

        $this->requestService->provideQuote(
            $serviceRequest,
            auth()->user(),
            (float) $request->validated('amount'),
        );

        $message = $serviceRequest->isGuestRequest()
            ? __('Devis enregistré. L’équipe AutoSûr pourra ensuite partager le lien public de paiement.')
            : __('Devis envoyé au client avec succès.');

        return redirect()->route('partner.requests.show', $serviceRequest)->with('success', $message);
    }

    public function complete(ServiceRequest $serviceRequest)
    {
        $this->authorize('complete', $serviceRequest);

        $this->requestService->completeRequest($serviceRequest, auth()->user());

        return redirect()->route('partner.requests.show', $serviceRequest)->with('success', __('Prestation marquée comme terminée.'));
    }
}
