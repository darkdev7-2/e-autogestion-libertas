<?php

namespace App\Services;

use App\Models\PublicServiceRequest;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RequestService
{
    /**
     * @param NotificationService $notificationService
     */
    public function __construct(
        protected NotificationService $notificationService,
        protected PublicServiceRequestService $publicServiceRequestService,
    ) {}

    /**
     * Create a new service request from a client
     */
    public function createRequest(User $client, array $data): ServiceRequest
    {
        return DB::transaction(function () use ($client, $data) {
            $request = ServiceRequest::create([
                'user_id' => $client->id,
                'vehicle_id' => $data['vehicle_id'] ?? null,
                'type_prestation' => $data['type_prestation'],
                'description' => $data['description'],
                'status' => ServiceRequest::STATUS_PENDING,
            ]);

            // Notify admins or available partners?
            // For now, let's just create it.

            return $request;
        });
    }

    public function loadForAdminShow(ServiceRequest $serviceRequest): ServiceRequest
    {
        $serviceRequest = $serviceRequest->load([
            'client',
            'partner',
            'vehicle',
            'publicServiceRequest.convertedBy',
            'payments' => fn ($query) => $query->latest('id'),
        ]);

        if ($serviceRequest->isGuestRequest()) {
            $serviceRequest = $this->publicServiceRequestService->ensureGuestPortalAccess($serviceRequest);
        }

        return $serviceRequest;
    }

    /**
     * Provide a quote (amount) and assign a partner
     */
    public function provideQuote(ServiceRequest $request, User $adminOrPartner, float $amount, ?int $partnerId = null): ServiceRequest
    {
        if ($request->status !== ServiceRequest::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'status' => __('La prestation doit être en attente avant émission du devis.'),
            ]);
        }

        return DB::transaction(function () use ($request, $adminOrPartner, $amount, $partnerId) {
            $resolvedPartnerId = $this->resolvePartnerId($request, $adminOrPartner, $partnerId);

            $request->update([
                'partner_id' => $resolvedPartnerId,
                'amount' => $amount,
                'status' => ServiceRequest::STATUS_QUOTED,
            ]);

            if ($request->client instanceof User) {
                // Notify authenticated client when the quote is ready.
                $this->notificationService->sendToUser($request->client, [
                    'type' => 'request_quoted',
                    'request_id' => $request->id,
                    'amount' => $amount,
                    'message' => "Un devis de {$amount} CFA a été émis pour votre demande de prestation. Connectez-vous pour payer."
                ]);
            }

            return $request;
        });
    }

    public function assignPartner(ServiceRequest $request, User $actor, ?int $partnerId): ServiceRequest
    {
        if (in_array($request->status, [
            ServiceRequest::STATUS_COMPLETED,
            ServiceRequest::STATUS_CANCELLED,
        ], true)) {
            throw ValidationException::withMessages([
                'partner_id' => __('Cette prestation ne peut plus être réaffectée à ce stade.'),
            ]);
        }

        return DB::transaction(function () use ($request, $actor, $partnerId): ServiceRequest {
            $resolvedPartnerId = $this->resolveAssignmentPartnerId($request, $partnerId);
            $previousPartnerId = $request->partner_id;

            $request->update([
                'partner_id' => $resolvedPartnerId,
            ]);

            $request->loadMissing('partner');

            if (
                $resolvedPartnerId !== null
                && $resolvedPartnerId !== $previousPartnerId
                && $request->partner instanceof User
            ) {
                $this->notificationService->sendToUser($request->partner, [
                    'type' => 'request_assigned',
                    'subject' => __('Nouvelle prestation assignée'),
                    'message' => __('Une prestation :reference vous a été assignée. Ouvrez votre espace partenaire pour la piloter.', [
                        'reference' => $request->referenceNumber(),
                    ]),
                    'request_id' => $request->id,
                ]);
            }

            return $request->fresh();
        });
    }

    /**
     * Mark request as paid (called by PaymentService/Webhook)
     */
    public function markAsPaid(ServiceRequest $request): void
    {
        if (in_array($request->status, [ServiceRequest::STATUS_IN_PROGRESS, ServiceRequest::STATUS_COMPLETED], true)) {
            return;
        }

        if ($request->status !== ServiceRequest::STATUS_QUOTED) {
            return;
        }

        DB::transaction(function () use ($request): void {
            $request->update(['status' => ServiceRequest::STATUS_IN_PROGRESS]);

            // Notify partner that they can start working
            if ($request->partner) {
                $this->notificationService->sendToUser($request->partner, [
                    'type' => 'request_paid',
                    'message' => "Le client a payé pour la prestation #{$request->id}. Vous pouvez commencer."
                ]);
            }
        });
    }

    /**
     * Complete the service request
     */
    public function completeRequest(ServiceRequest $request, User $completedBy): ServiceRequest
    {
        if ($request->status === ServiceRequest::STATUS_COMPLETED) {
            return $request;
        }

        if ($request->status !== ServiceRequest::STATUS_IN_PROGRESS) {
            throw ValidationException::withMessages([
                'status' => __('La prestation doit être payée avant d’être clôturée.'),
            ]);
        }

        if ($completedBy->hasAppRole('partner') && $request->partner_id !== $completedBy->id) {
            throw ValidationException::withMessages([
                'partner_id' => __('Cette prestation n’est pas assignée à ce partenaire.'),
            ]);
        }

        return DB::transaction(function () use ($request): ServiceRequest {
            $request->update(['status' => ServiceRequest::STATUS_COMPLETED]);

            if ($request->client instanceof User) {
                // Notify authenticated client when the prestation is completed.
                $this->notificationService->sendToUser($request->client, [
                    'type' => 'request_completed',
                    'message' => "Votre prestation #{$request->id} est terminée !"
                ]);
            }

            return $request;
        });
    }

    public function remindPayment(ServiceRequest $request, User $actor): void
    {
        if ($request->status !== ServiceRequest::STATUS_QUOTED) {
            throw ValidationException::withMessages([
                'status' => __('La relance de paiement est disponible uniquement après émission du devis.'),
            ]);
        }

        if ((float) $request->amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => __('Le devis doit comporter un montant avant toute relance.'),
            ]);
        }

        if ($request->payments()->where('status', 'approved')->exists()) {
            throw ValidationException::withMessages([
                'payment' => __('Le paiement est déjà confirmé pour cette prestation.'),
            ]);
        }

        $request->loadMissing(['client', 'publicServiceRequest']);

        $amountLabel = number_format((float) $request->amount, 0, ',', ' ') . ' FCFA';

        if ($request->client instanceof User) {
            $this->notificationService->sendToUser($request->client, [
                'type' => 'request_payment_reminder',
                'subject' => __('Relance de paiement AutoSûr'),
                'message' => __('Votre devis :reference d’un montant de :amount est prêt. Connectez-vous à votre espace AutoSûr pour finaliser le paiement.', [
                    'reference' => $request->referenceNumber(),
                    'amount' => $amountLabel,
                ]),
                'request_id' => $request->id,
                'amount' => $request->amount,
            ]);

            return;
        }

        if (! $request->publicServiceRequest instanceof PublicServiceRequest || ! $request->hasPublicAccess()) {
            $request = $this->publicServiceRequestService->ensureGuestPortalAccess($request);

            if (! $request->hasPublicAccess()) {
                throw ValidationException::withMessages([
                    'payment' => __('Aucun canal public sécurisé n’est disponible pour relancer ce dossier.'),
                ]);
            }
        }

        $paymentUrl = route('public.technical-visit.dossier.payment', $request->public_access_token);
        $subject = __('Relance paiement AutoSûr');
        $message = __('AutoSûr : votre devis :reference de :amount est prêt. Finalisez le règlement ici : :url', [
            'reference' => $request->referenceNumber(),
            'amount' => $amountLabel,
            'url' => $paymentUrl,
        ]);

        if (filled($request->publicServiceRequest->email)) {
            $this->notificationService->queueManualEmail(
                $request->publicServiceRequest->email,
                $subject,
                $message,
                $actor,
            );

            return;
        }

        if (filled($request->publicServiceRequest->phone)) {
            $this->notificationService->queueManualSms(
                $request->publicServiceRequest->phone,
                $message,
                $actor,
            );

            return;
        }

        throw ValidationException::withMessages([
            'payment' => __('Aucun email ni numéro de téléphone n’est disponible pour relancer ce dossier.'),
        ]);
    }

    public function deleteRequest(ServiceRequest $request): void
    {
        if (! in_array($request->status, [
            ServiceRequest::STATUS_PENDING,
            ServiceRequest::STATUS_QUOTED,
        ], true)) {
            throw ValidationException::withMessages([
                'deletion' => __('Seules les prestations encore en attente ou déjà chiffrées peuvent être supprimées.'),
            ]);
        }

        if ($request->payments()->exists()) {
            throw ValidationException::withMessages([
                'deletion' => __('Cette prestation ne peut plus être supprimée, car un paiement a déjà été initié ou confirmé.'),
            ]);
        }

        $request->loadMissing('publicServiceRequest');

        DB::transaction(function () use ($request): void {
            $publicServiceRequest = $request->publicServiceRequest;

            $request->delete();

            if ($publicServiceRequest instanceof PublicServiceRequest) {
                $publicServiceRequest->update([
                    'status' => PublicServiceRequest::STATUS_QUALIFIED,
                    'converted_service_request_id' => null,
                    'converted_by_user_id' => null,
                ]);
            }
        });
    }

    /**
     * @return Collection<int, User>
     */
    public function availablePartnersFor(ServiceRequest $request): Collection
    {
        if ($request->vehicle) {
            $assignedPartners = $request->vehicle->partners()
                ->where('role', 'partner')
                ->orderBy('name')
                ->get();

            if ($assignedPartners->isNotEmpty()) {
                return $assignedPartners;
            }
        }

        return User::query()
            ->where('role', 'partner')
            ->orderBy('name')
            ->get();
    }

    private function resolveAssignmentPartnerId(ServiceRequest $request, ?int $partnerId): ?int
    {
        if ($partnerId === null) {
            return null;
        }

        $isEligiblePartner = $this->availablePartnersFor($request)
            ->contains(fn (User $partner): bool => $partner->id === $partnerId);

        if (! $isEligiblePartner) {
            throw ValidationException::withMessages([
                'partner_id' => __('Le partenaire sélectionné ne peut pas traiter cette prestation.'),
            ]);
        }

        return $partnerId;
    }

    private function resolvePartnerId(ServiceRequest $request, User $actor, ?int $partnerId): ?int
    {
        if ($actor->hasAppRole('partner')) {
            return $actor->id;
        }

        if ($partnerId === null) {
            return $request->partner_id;
        }

        $isEligiblePartner = $this->availablePartnersFor($request)
            ->contains(fn (User $partner): bool => $partner->id === $partnerId);

        if (!$isEligiblePartner) {
            throw ValidationException::withMessages([
                'partner_id' => __('Le partenaire sélectionné ne peut pas traiter cette prestation.'),
            ]);
        }

        return $partnerId;
    }

}
