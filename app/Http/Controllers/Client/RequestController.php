<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreServiceRequestRequest;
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

        $requests = auth()->user()->serviceRequests()->latest()->get();

        return view('client.requests.index', compact('requests'));
    }

    public function create()
    {
        $this->authorize('create', ServiceRequest::class);

        $vehicles = auth()->user()->vehicles;

        return view('client.requests.create', compact('vehicles'));
    }

    public function store(StoreServiceRequestRequest $request)
    {
        $this->authorize('create', ServiceRequest::class);

        $this->requestService->createRequest(auth()->user(), $request->validated());

        return redirect()->route('client.requests.index')->with('success', __('Votre demande a été envoyée. Vous recevrez un devis très bientôt.'));
    }

    public function show(ServiceRequest $serviceRequest)
    {
        $this->authorize('view', $serviceRequest);

        return view('client.requests.show', compact('serviceRequest'));
    }

    public function pay(ServiceRequest $serviceRequest)
    {
        $this->authorize('pay', $serviceRequest);

        return redirect()->route('client.payments.create', [
            'service_request_id' => $serviceRequest->id,
        ]);
    }
}
