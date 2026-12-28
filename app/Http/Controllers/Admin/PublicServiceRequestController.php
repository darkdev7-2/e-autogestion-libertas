<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ConvertPublicServiceRequestRequest;
use App\Http\Requests\UpdatePublicServiceRequestRequest;
use App\Models\PublicServiceRequest;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\PublicServiceRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PublicServiceRequestController extends Controller
{
    public function __construct(private readonly PublicServiceRequestService $publicServiceRequestService) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', PublicServiceRequest::class);

        $status = $request->string('status')->toString() ?: null;
        $search = $request->string('search')->toString() ?: null;

        $requests = $this->publicServiceRequestService->paginateForAdmin(
            status: $status,
            search: $search,
        );
        $summary = $this->publicServiceRequestService->summaryForAdmin($search);

        $requests->withQueryString();

        return view('admin.public-service-requests.index', compact('requests', 'summary', 'status', 'search'));
    }

    public function show(Request $request, PublicServiceRequest $publicServiceRequest): View
    {
        $this->authorize('view', $publicServiceRequest);

        $publicServiceRequest = $this->publicServiceRequestService->loadForAdminShow($publicServiceRequest);
        $clients = collect();
        $vehicles = collect();
        if (! $publicServiceRequest->convertedServiceRequest && $request->user()->can('convert', $publicServiceRequest)) {
            $clients = User::query()
                ->where('role', 'client')
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'phone']);
            $vehicles = Vehicle::query()
                ->with('user:id,name')
                ->orderBy('immatriculation')
                ->get(['id', 'user_id', 'immatriculation', 'make', 'model']);
        }

        return view('admin.public-service-requests.show', compact('publicServiceRequest', 'clients', 'vehicles'));
    }

    public function update(UpdatePublicServiceRequestRequest $request, PublicServiceRequest $publicServiceRequest): RedirectResponse
    {
        $this->authorize('update', $publicServiceRequest);

        $this->publicServiceRequestService->update($publicServiceRequest, $request->validated());

        return back()->with('success', __('Demande publique mise à jour.'));
    }

    public function convert(ConvertPublicServiceRequestRequest $request, PublicServiceRequest $publicServiceRequest): RedirectResponse
    {
        $this->authorize('convert', $publicServiceRequest);

        $client = $request->filled('client_id')
            ? User::query()->findOrFail($request->integer('client_id'))
            : null;
        $vehicle = $request->filled('vehicle_id')
            ? Vehicle::query()->findOrFail($request->integer('vehicle_id'))
            : null;

        $serviceRequest = $this->publicServiceRequestService->convertToServiceRequest(
            $publicServiceRequest,
            $client,
            $vehicle,
            $request->user(),
        );

        return redirect()->route('admin.requests.show', $serviceRequest)
            ->with('success', __('La demande publique a été convertie en prestation à piloter.'));
    }

    public function destroy(Request $request, PublicServiceRequest $publicServiceRequest): RedirectResponse
    {
        $this->authorize('delete', $publicServiceRequest);

        try {
            $this->publicServiceRequestService->delete($publicServiceRequest);
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->errors()['deletion'][0] ?? __('La demande publique ne peut pas être supprimée.'));
        }

        $redirect = $this->redirectFromAdminList($request, 'admin.public-service-requests.index', ['search', 'status'])
            ?? redirect()->route('admin.public-service-requests.index');

        return $redirect->with('success', __('Demande publique supprimée.'));
    }
}
