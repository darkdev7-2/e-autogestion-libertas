<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreServiceRequestRequest;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\RequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RequestController extends Controller
{
    public function __construct(
        protected RequestService $requestService
    ) {}

    public function index()
    {
        $this->authorize('viewClientDashboard', User::class);

        $requests = auth()->user()->serviceRequests()->with(['vehicle', 'publicServiceRequest'])->latest()->get();

        return view('client.requests.index', compact('requests'));
    }

    public function create(Request $request)
    {
        $this->authorize('create', ServiceRequest::class);

        $vehicles = $request->user()->vehicles;
        $type = $request->query('type_prestation');
        $vehicleId = filter_var($request->query('vehicle_id'), FILTER_VALIDATE_INT);
        $selectedType = in_array($type, ServiceRequest::requestTypes(), true) ? $type : '';
        $selectedVehicleId = $vehicleId && $vehicles->contains('id', $vehicleId) ? (string) $vehicleId : '';

        return view('client.requests.create', compact('vehicles', 'selectedType', 'selectedVehicleId'));
    }

    public function store(StoreServiceRequestRequest $request)
    {
        $this->authorize('create', ServiceRequest::class);

        $this->requestService->createRequest(auth()->user(), $request->validated());

        return redirect()->route('client.requests.index')->with('success', __('Votre demande a été envoyée. Vous recevrez un devis très bientôt.'));
    }

    public function show(ServiceRequest $serviceRequest)
    {
        $this->authorize('viewClientDashboard', User::class);
        $this->authorize('view', $serviceRequest);

        $serviceRequest->loadMissing(['vehicle', 'publicServiceRequest', 'renewalDocument']);

        return view('client.requests.show', compact('serviceRequest'));
    }

    public function pay(ServiceRequest $serviceRequest)
    {
        $this->authorize('pay', $serviceRequest);

        return redirect()->route('client.payments.create', [
            'service_request_id' => $serviceRequest->id,
        ]);
    }

    public function acceptIncluded(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $this->requestService->acceptIncludedQuote($serviceRequest, $request->user());

        return redirect()->route('client.requests.show', $serviceRequest)
            ->with('success', __('La prestation est confirmée.'));
    }
}
