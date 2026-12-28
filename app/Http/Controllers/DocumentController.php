<?php

namespace App\Http\Controllers;

use App\Http\Requests\DocumentIndexRequest;
use App\Http\Requests\StoreDocumentRequest;
use App\Http\Requests\UpdateDocumentRequest;
use App\Models\Document;
use App\Models\Vehicle;
use App\Services\DocumentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

class DocumentController extends Controller
{
    public function __construct(private readonly DocumentService $documentService) {}

    public function index(DocumentIndexRequest $request): View|Response
    {
        $this->authorize('viewAny', Document::class);

        $user = $request->user();
        $validated = $request->validated();
        $shouldPrint = (bool) ($validated['print'] ?? false);

        if ($shouldPrint) {
            $this->authorize('print', Document::class);

            return view('admin.documents.print', [
                'documents' => $this->documentService->getIndexDocumentsForUser($user, true),
            ]);
        }

        if ($user->isBackofficeUser()) {
            $documents = $this->documentService->getIndexDocumentsForUser($user);
            return view('admin.documents.index', compact('documents'));
        }

        $documents = $this->documentService->getIndexDocumentsForUser($user);

        return view('documents.index', compact('documents'));
    }

    public function create(): View
    {
        $this->authorize('create', Document::class);

        $user = auth()->user();
        $vehicles = $this->documentService->getVehiclesForForm($user);
        $vehiclesWithAssurance = $this->documentService->getVehiclesWithActiveAssuranceIds();

        if ($user->isBackofficeUser()) {
            return view('admin.documents.create', compact('vehicles', 'vehiclesWithAssurance'));
        }

        return view('documents.create', compact('vehicles', 'vehiclesWithAssurance'));
    }

    public function renew(Document $document): View
    {
        $this->authorize('view', $document);
        $this->authorize('create', Document::class);
        $vehicle = $document->vehicle;
        abort_if($vehicle === null, 404);
        $this->authorize('createForVehicle', [Document::class, $vehicle]);

        $user = auth()->user();
        $vehicles = $this->documentService->getVehiclesForForm($user);
        $vehiclesWithAssurance = $this->documentService->getVehiclesWithActiveAssuranceIds();
        $parentDocument = $document;

        if ($user->isBackofficeUser()) {
            return view('admin.documents.create', compact('vehicles', 'vehiclesWithAssurance', 'document', 'parentDocument'));
        }

        return view('documents.create', compact('vehicles', 'vehiclesWithAssurance', 'document', 'parentDocument'));
    }

    public function store(StoreDocumentRequest $request): RedirectResponse
    {
        $this->authorize('create', Document::class);

        $validated = $request->validated();

        $vehicle = Vehicle::query()->findOrFail($validated['vehicle_id']);
        $this->authorize('createForVehicle', [Document::class, $vehicle]);

        if ($this->documentService->hasDuplicate($validated['vehicle_id'], $validated['type'], $validated['expiry_date'] ?? null)) {
            return back()->withInput()->withErrors([
                'type' => __('Un document similaire existe déjà (même type et même date d\'expiration).'),
            ]);
        }

        $this->documentService->create(
            userId:     (int) $vehicle->user_id,
            vehicleId:  $validated['vehicle_id'],
            type:       $validated['type'],
            title:      $validated['title'] ?? null,
            expiryDate: $validated['expiry_date'] ?? null,
            startDate:  $validated['start_date'] ?? null,
            amount:     isset($validated['amount']) ? (float) $validated['amount'] : null,
            file:       $request->file('file')
        );

        return redirect()->route('documents.index')
            ->with('success', __('Document ajouté avec succès.'));
    }

    public function show(Document $document): Response
    {
        $this->authorize('view', $document);

        return $this->documentService->getFileResponse($document);
    }

    public function download(Document $document): Response
    {
        $this->authorize('view', $document);

        return $this->documentService->getDownloadResponse($document);
    }

    public function edit(Document $document): View
    {
        $this->authorize('update', $document);

        if (auth()->user()->isBackofficeUser()) {
            return view('admin.documents.edit', compact('document'));
        }

        return view('documents.edit', compact('document'));
    }

    public function update(UpdateDocumentRequest $request, Document $document): Response
    {
        $this->authorize('update', $document);

        $validated = $request->validated();
        $this->documentService->update(
            $document,
            $validated,
            $request->file('file'),
            $request->user()
        );

        return $this->respondToAdminEdit($request, back()->with('success', __('Document mis à jour avec succès.')));
    }

    public function archive(Document $document): RedirectResponse
    {
        $this->authorize('archive', $document);

        $this->documentService->archive($document);

        return back()->with('success', __('Document archivé avec succès.'));
    }

    public function destroy(Document $document): RedirectResponse
    {
        $this->authorize('delete', $document);

        $this->documentService->delete($document);

        return back()->with('success', __('Document supprimé avec succès.'));
    }

    public function regenerateEcheances(Document $document): RedirectResponse
    {
        $this->authorize('update', $document);

        $this->documentService->regenerateSchedule($document);

        return back()->with('success', __('Échéances recalculées.'));
    }
}
