<?php

namespace App\Observers;

use App\Models\Document;
use App\Models\Parrainage;

class DocumentObserver
{
    /**
     * Aligne toujours le document sur le propriétaire réel du véhicule.
     */
    public function saving(Document $document): void
    {
        if (!$document->vehicle_id) {
            return;
        }

        $vehicleOwnerId = $document->relationLoaded('vehicle')
            ? $document->vehicle?->user_id
            : $document->vehicle()->value('user_id');

        if ($vehicleOwnerId === null) {
            return;
        }

        if ((int) $document->user_id !== (int) $vehicleOwnerId) {
            $document->user_id = (int) $vehicleOwnerId;
            $document->unsetRelation('user');
        }
    }

    /**
     * Handle the Document "created" event.
     */
    public function created(Document $document): void
    {
        $this->checkSponsorshipValidation($document);
    }

    /**
     * Handle the Document "updated" event.
     */
    public function updated(Document $document): void
    {
        $this->checkSponsorshipValidation($document);
    }

    /**
     * Check if sponsorship can be validated.
     */
    protected function checkSponsorshipValidation(Document $document)
    {
        $user = $document->user;

        // Ensure user exists and has a pending sponsorship
        if (!$user || !$user->sponsorship) {
            return;
        }

        $sponsorship = $user->sponsorship;

        if ($sponsorship->statut !== 'pending') {
            return;
        }

        // Logic Option A: 1 Vehicle + 1 Valid Document
        // Check if user has vehicles
        if ($user->vehicles()->doesntExist()) {
            return;
        }

        // Check if this document (or any document) is valid
        // We assume 'valid' means future expiry and not archived.
        // Or simply checking if the current document is being saved as active/valid.
        // Let's check if the user has ANY active document now.
        $hasActiveDoc = $user->documents()
            ->whereDate('expiry_date', '>', now())
            ->exists();

        if ($hasActiveDoc) {
            $sponsorship->update([
                'statut' => 'validated',
                'date_validation' => now(),
                'reward_awarded' => true, // Triggers reward (Phase 3)
            ]);
        }
    }
}
