<?php

namespace App\Services;

use App\Models\Document;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DocumentRenewalService
{
    /**
     * @param  list<int>|null  $documentIds
     * @return Collection<int, array{document: Document, request: ?ServiceRequest}>
     */
    public function expiredDocumentsFor(User $client, ?array $documentIds = null): Collection
    {
        if ($documentIds === [] || ! $client->hasAppRole('client') || ! $client->isActive()) {
            return collect();
        }

        $documents = $client->vehicles()->active()
            ->when($documentIds !== null, fn ($query) => $query->whereHas('documents', fn ($query) => $query->whereKey($documentIds)))
            ->with(['documents' => fn ($query) => $query->where('user_id', $client->id)])
            ->get()
            ->flatMap(fn (Vehicle $vehicle) => Document::currentByVehicleType($vehicle->documents)
                ->when($documentIds !== null, fn (Collection $documents) => $documents->whereInStrict('id', $documentIds))
                ->filter(fn (Document $document) => $this->hasExpired($document))
                ->map(fn (Document $document) => $document->setRelation('vehicle', $vehicle))
                ->values())
            ->sortBy(fn (Document $document) => $document->expiry_date->toDateString())
            ->values();

        if ($documents->isEmpty()) {
            return collect();
        }

        $requests = $client->serviceRequests()
            ->whereIn('renewal_document_id', $documents->pluck('id'))
            ->get()
            ->groupBy('renewal_document_id');

        return $documents->map(fn (Document $document) => [
            'document' => $document,
            'request' => $requests->get($document->id)?->first(
                fn (ServiceRequest $request) => $request->renewal_expires_on?->toDateString() === $document->expiry_date->toDateString(),
            ),
        ]);
    }

    public function resolveDocument(User $client, Document $document, bool $lock = false): Document
    {
        abort_unless($client->isActive() && $client->hasAppRole('client'), 403);
        abort_unless($document->user_id === $client->id, 404);

        $vehicle = $client->vehicles()->active()
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->findOrFail($document->vehicle_id);

        $documents = $vehicle->documents()
            ->where('user_id', $client->id)
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->get();
        $current = Document::currentByVehicleType($documents)->get($document->vehicleDocumentType());

        abort_unless($current?->is($document) && $this->hasExpired($current), 404);

        return $current->setRelation('vehicle', $vehicle);
    }

    public function findRequest(User $client, Document $document): ?ServiceRequest
    {
        return $client->serviceRequests()
            ->where('renewal_document_id', $document->id)
            ->where('renewal_expires_on', $document->expiry_date->toDateString())
            ->first();
    }

    public function create(User $client, Document $document, string $shownExpiry, string $description): ServiceRequest
    {
        return DB::transaction(function () use ($client, $document, $shownExpiry, $description): ServiceRequest {
            // Serialize submissions for this vehicle and recheck the document under lock.
            $document = $this->resolveDocument($client, $document, lock: true);
            if ($shownExpiry !== $document->expiry_date->toDateString()) {
                throw ValidationException::withMessages([
                    'expiry_date' => __('L’échéance a changé. Vérifiez la date affichée avant de renvoyer la demande.'),
                ]);
            }

            return $this->findRequest($client, $document) ?? $client->serviceRequests()->create([
                'vehicle_id' => $document->vehicle_id,
                'renewal_document_id' => $document->id,
                'renewal_expires_on' => $shownExpiry,
                'type_prestation' => match ($document->vehicleDocumentType()) {
                    'assurance' => ServiceRequest::TYPE_ASSURANCE,
                    'visite_technique' => ServiceRequest::TYPE_VISITE_TECHNIQUE,
                    'tvm' => ServiceRequest::TYPE_TVM,
                    default => ServiceRequest::TYPE_AUTRE,
                },
                'description' => $description,
                'status' => ServiceRequest::STATUS_PENDING,
            ]);
        }, 3);
    }

    private function hasExpired(Document $document): bool
    {
        return $document->expiry_date !== null
            && $document->expiry_date->toDateString() < today(config('libertas.timezone_display'))->toDateString();
    }
}
