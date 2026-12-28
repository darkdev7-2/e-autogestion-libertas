<?php

namespace App\Services;

use App\Models\Document;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class DocumentService
{
    public function __construct(
        private readonly ReminderService $reminderService,
        private readonly ProtectedStorageService $protectedStorageService
    ) {}

    public function getIndexDocumentsForUser(User $user, bool $print = false): LengthAwarePaginator|Collection
    {
        if ($user->isBackofficeUser()) {
            $query = Document::query()->with('user')->latest()->orderByDesc('id');

            if ($print) {
                return $query->with(['vehicle' => fn ($vehicles) => $vehicles->withTrashed()])->get();
            }

            return $query->with('vehicle')->paginate(config('libertas.admin_list_per_page'));
        }

        if ($user->hasAppRole('partner')) {
            return $this->paginateForPartner($user);
        }

        return $user->documents()
            ->where('status', '!=', 'archived')
            ->with('vehicle')
            ->latest()
            ->paginate(20);
    }

    public function paginateForPartner(User $partner, int $perPage = 20): LengthAwarePaginator
    {
        return Document::query()
            ->where('status', '!=', 'archived')
            ->whereHas('vehicle.partners', function (Builder $query) use ($partner): void {
                $query->where('users.id', $partner->id);
            })
            ->with(['vehicle.user'])
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('expiry_date')
            ->latest('id')
            ->paginate($perPage);
    }

    public function getVehiclesForForm(User $user): Collection
    {
        if ($user->isBackofficeUser()) {
            return Vehicle::query()->with('user')->get();
        }

        return $user->vehicles()->get();
    }

    /**
     * @return list<int>
     */
    public function getVehiclesWithActiveAssuranceIds(): array
    {
        return Vehicle::query()
            ->whereHas('documents', function ($query): void {
                $query->where('type', 'assurance')->where('status', 'valid');
            })
            ->pluck('id')
            ->all();
    }

    /**
     * Crée un document, expire l'ancien du même type, stocke le fichier, planifie les rappels.
     */
    public function create(
        int $userId,
        int $vehicleId,
        string $type,
        ?string $title,
        ?string $expiryDate,
        ?string $startDate,
        ?float $amount,
        UploadedFile $file
    ): Document {
        return DB::transaction(function () use ($vehicleId, $type, $title, $expiryDate, $startDate, $amount, $file) {
            $vehicle = $this->lockVehicle($vehicleId);
            $resolvedUserId = (int) $vehicle->user_id;

            // Auto-expiration du document précédent du même type
            Document::where('vehicle_id', $vehicleId)
                ->where('type', $type)
                ->where('status', 'valid')
                ->update(['status' => 'expired']);

            $path = $this->storeFile($file, $vehicleId, $type);

            $resolvedTitle = $title ?? ucfirst(str_replace('_', ' ', $type)) . ' - ' . now()->format('d/m/Y');

            $document = Document::create([
                'user_id'     => $resolvedUserId,
                'vehicle_id'  => $vehicleId,
                'type'        => $type,
                'title'       => $resolvedTitle,
                'file_path'   => $path,
                'expiry_date' => $expiryDate,
                'start_date'  => $startDate,
                'amount'      => $amount,
                'status'      => 'valid',
            ]);

            Log::info("Document#{$document->id} créé par User#{$resolvedUserId} pour Véhicule#{$vehicleId}.");

            $this->reminderService->scheduleForDocument($document);

            return $document;
        });
    }

    /**
     * Met à jour un document. Remplace le fichier si fourni, recalcule les rappels si la date d'expiration change.
     *
     * @param array<string, mixed> $validated
     */
    public function update(Document $document, array $validated, ?UploadedFile $file, ?User $actor = null): Document
    {
        return DB::transaction(function () use ($document, $validated, $file, $actor) {
            if ($actor !== null && !$actor->isElevatedBackofficeUser()) {
                unset($validated['status']);
            }

            $resolvedVehicleId = (int) ($validated['vehicle_id'] ?? $document->vehicle_id);
            if ($resolvedVehicleId > 0) {
                $validated['user_id'] = (int) $this->lockVehicle($resolvedVehicleId)->user_id;
            }

            if ($file !== null) {
                $this->protectedStorageService->delete($document->file_path);
                $validated['file_path'] = $this->storeFile($file, $document->vehicle_id, $document->type);
            }

            $oldExpiry = $document->expiry_date?->toDateString();

            unset($validated['file']);
            $document->fill($validated);
            $document->save();

            $newExpiry = isset($validated['expiry_date']) ? (string) $validated['expiry_date'] : null;

            if ($newExpiry !== null && $newExpiry !== $oldExpiry) {
                $this->reminderService->regenerateForDocument($document->fresh(['vehicle']));
            } elseif ($document->wasChanged(['status', 'vehicle_id'])) {
                $this->reminderService->syncEcheanceForDocument($document->fresh(['vehicle']));
            }

            return $document;
        });
    }

    /**
     * Archive un document et supprime ses rappels en attente.
     */
    public function archive(Document $document): void
    {
        DB::transaction(function () use ($document) {
            $document->update(['status' => 'archived']);
            $this->reminderService->cancelPendingForDocument($document);
            $this->reminderService->cancelEcheanceForDocument($document);
        });
    }

    /**
     * Supprime définitivement un document (soft delete) et son fichier.
     */
    public function delete(Document $document): void
    {
        DB::transaction(function () use ($document) {
            $this->protectedStorageService->delete($document->file_path);
            $document->reminders()->delete();
            $this->reminderService->cancelEcheanceForDocument($document);
            $document->delete();
        });
    }

    /**
     * Retourne une URL temporaire signée pour visualisation.
     */
    public function getFileResponse(Document $document): Response
    {
        return $this->protectedStorageService->inlineResponse($document->file_path);
    }

    /**
     * Force le téléchargement du fichier.
     */
    public function getDownloadResponse(Document $document): Response
    {
        $extension = pathinfo($document->file_path, PATHINFO_EXTENSION);
        $basename = Str::slug($document->title ?: 'document');
        $downloadName = $basename !== ''
            ? $basename . ($extension !== '' ? ".{$extension}" : '')
            : basename($document->file_path);

        return $this->protectedStorageService->downloadResponse($document->file_path, $downloadName);
    }

    /**
     * Vérifie si un document similaire (même type + même date d'expiration) existe déjà.
     */
    public function hasDuplicate(int $vehicleId, string $type, ?string $expiryDate): bool
    {
        return Document::where('vehicle_id', $vehicleId)
            ->where('type', $type)
            ->where('expiry_date', $expiryDate)
            ->where('status', '!=', 'archived')
            ->exists();
    }

    public function regenerateSchedule(Document $document): void
    {
        DB::transaction(function () use ($document) {
            $this->lockVehicle($document->vehicle_id);
            $this->reminderService->regenerateForDocument($document->fresh(['vehicle']));
        });
    }

    private function lockVehicle(int $vehicleId): Vehicle
    {
        // Respecter le même ordre de verrouillage que la suppression du compte.
        $ownerId = Vehicle::query()->whereKey($vehicleId)->value('user_id');
        $owner = User::withTrashed()->lockForUpdate()->findOrFail($ownerId);

        return $owner->vehicles()->lockForUpdate()->findOrFail($vehicleId);
    }

    private function storeFile(UploadedFile $file, int $vehicleId, string $type): string
    {
        return $this->protectedStorageService->store($file, "documents/{$vehicleId}/{$type}");
    }
}
