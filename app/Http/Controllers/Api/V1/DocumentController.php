<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\Document;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class DocumentController extends BaseController
{
    protected $documentService;

    public function __construct(\App\Services\DocumentService $documentService)
    {
        $this->documentService = $documentService;
    }

    /**
     * Display a listing of the documents.
     * Optional query param: ?vehicle_id=1
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Document::query();

        if (!$user->isBackofficeUser()) {
            if ($user->hasAppRole('partner')) {
                $query->whereHas('vehicle.partners', function ($partnerQuery) use ($user): void {
                    $partnerQuery->where('users.id', $user->id);
                });
            } else {
                $query->where('user_id', $user->id);
            }
        }

        if ($request->has('vehicle_id')) {
            $query->where('vehicle_id', $request->vehicle_id);
        }

        $documents = $query->with('vehicle:id,immatriculation,marque,modele')->latest()->get();

        return $this->sendResponse($documents, 'Documents retrieved successfully.');
    }

    /**
     * Store a newly created document in storage.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'vehicle_id' => 'required|exists:vehicles,id',
            'type' => ['required', Rule::in(['assurance', 'visite_technique', 'vignette', 'carte_grise', 'permis', 'autre'])],
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120', // 5MB
            'expiry_date' => 'nullable|date',
            'start_date' => 'nullable|date|before_or_equal:expiry_date',
            'amount' => 'nullable|numeric|min:0',
            'title' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Error.', $validator->errors()->toArray(), 422);
        }

        // Authorization check: User must own the vehicle (if not admin)
        $user = $request->user();
        if (!$user->isBackofficeUser()) {
            $ownsVehicle = $user->vehicles()->where('vehicles.id', $request->vehicle_id)->exists();
            if (!$ownsVehicle) {
                return $this->sendError('Unauthorized. You do not own this vehicle.', [], 403);
            }
        }

        try {
            // Use Service
            $document = $this->documentService->create(
                userId:     (int) $user->id,
                vehicleId:  (int) $request->vehicle_id,
                type:       $request->type,
                title:      $request->title ?? null,
                expiryDate: $request->expiry_date ?? null,
                startDate:  $request->start_date ?? null,
                amount:     $request->filled('amount') ? (float) $request->amount : null,
                file:       $request->file('file')
            );

            return $this->sendResponse($document, 'Document uploaded successfully.');
        } catch (\Exception $e) {
            \Log::error("API Document Upload Error: " . $e->getMessage());
            return $this->sendError('Failed to upload document.', [], 500);
        }
    }

    /**
     * Remove the specified document.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(Request $request, $id): JsonResponse
    {
        $document = Document::find($id);

        if (!$document) {
            return $this->sendError('Document not found.');
        }

        // Authorization
        $user = $request->user();
        if (!$user->isBackofficeUser()) {
            $ownsVehicle = $user->vehicles()->where('vehicles.id', $document->vehicle_id)->exists();
            if (!$ownsVehicle) {
                return $this->sendError('Unauthorized.', [], 403);
            }
        }

        try {
            $this->documentService->delete($document);
            return $this->sendResponse([], 'Document deleted successfully.');
        } catch (\Exception $e) {
            return $this->sendError('Failed to delete document.', [], 500);
        }
    }
}
