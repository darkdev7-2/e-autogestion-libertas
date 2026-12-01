<?php

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Payment;
use App\Models\Reminder;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Gateways\FedaPayGateway;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentService
{
    // -----------------------------------------------------------------------
    // Résolution dynamique de la passerelle
    // -----------------------------------------------------------------------

    private function resolveGateway(string $name): PaymentGatewayInterface
    {
        return match (strtolower($name)) {
            'fedapay' => app(FedaPayGateway::class),
            default => throw new \InvalidArgumentException("Passerelle de paiement [{$name}] non supportée."),
        };
    }

    public function paginateForUser(User $user, int $perPage = 15): LengthAwarePaginator
    {
        return $this->scopedQuery($user)
            ->with(['reminder.document', 'reminder.vehicle', 'user', 'payable'])
            ->latest()
            ->paginate($perPage);
    }

    public function paginateForPartner(User $partner, int $perPage = 15): LengthAwarePaginator
    {
        $assignedVehicleIds = $partner->assignedVehicles()->pluck('vehicles.id')->all();

        return Payment::query()
            ->with(['reminder.document', 'reminder.vehicle', 'user', 'payable'])
            ->where(function (Builder $query) use ($partner, $assignedVehicleIds): void {
                if ($assignedVehicleIds !== []) {
                    $query->whereHas('reminder.vehicle.partners', function (Builder $partnerQuery) use ($partner): void {
                        $partnerQuery->where('users.id', $partner->id);
                    });
                    $query->orWhere(function (Builder $serviceRequestQuery) use ($partner, $assignedVehicleIds): void {
                        $serviceRequestQuery
                            ->where('payable_type', ServiceRequest::class)
                            ->whereHasMorph('payable', [ServiceRequest::class], function (Builder $payableQuery) use ($partner, $assignedVehicleIds): void {
                                $payableQuery->where('partner_id', $partner->id)
                                    ->orWhereIn('vehicle_id', $assignedVehicleIds);
                            });
                    });

                    return;
                }

                $query->where(function (Builder $serviceRequestQuery) use ($partner): void {
                    $serviceRequestQuery
                        ->where('payable_type', ServiceRequest::class)
                        ->whereHasMorph('payable', [ServiceRequest::class], function (Builder $payableQuery) use ($partner): void {
                            $payableQuery->where('partner_id', $partner->id);
                        });
                });
            })
            ->orderByRaw("
                CASE
                    WHEN status = 'pending' THEN 0
                    WHEN status = 'failed' THEN 1
                    WHEN status = 'approved' THEN 2
                    ELSE 3
                END
            ")
            ->latest()
            ->paginate($perPage);
    }

    public function show(Payment $payment, User $user): Payment
    {
        if (!$this->canAccessPayment($user, $payment)) {
            throw new AuthorizationException("Vous n'êtes pas autorisé à consulter ce paiement.");
        }

        return $payment->loadMissing(['reminder.document', 'reminder.vehicle', 'user']);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function availableGateways(): array
    {
        return [
            ['value' => 'fedapay', 'label' => 'FedaPay'],
        ];
    }

    /**
     * @return array<int, array{value: string, label: string, hint: string}>
     */
    public function availableFedapayMethods(): array
    {
        return [
            [
                'value' => 'mtn_open',
                'label' => 'MTN Mobile Money',
                'hint' => __('Paiement Mobile Money via MTN Bénin.'),
            ],
            [
                'value' => 'moov',
                'label' => 'Moov Money',
                'hint' => __('Paiement Mobile Money via Moov Bénin.'),
            ],
            [
                'value' => 'card',
                'label' => __('Carte de crédit'),
                'hint' => __('Paiement sécurisé par Visa ou MasterCard via FedaPay.'),
            ],
        ];
    }

    /**
     * @return Collection<int, Reminder>
     */
    public function pendingRemindersForUser(User $user): Collection
    {
        return Reminder::query()
            ->with(['document', 'vehicle'])
            ->where('status', 'pending')
            ->whereHas('vehicle', function (Builder $query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->orderBy('due_date')
            ->get();
    }

    public function supportsRefund(Payment|string $paymentOrGateway): bool
    {
        return false;
    }

    // -----------------------------------------------------------------------
    // Initier un paiement
    // -----------------------------------------------------------------------

    /**
     * Crée un enregistrement Payment, initie la transaction auprès de la passerelle
     * et retourne l'URL de redirection vers la page de paiement.
     *
     * @return array{payment: Payment, redirect_url: string}
     */
    public function initiate(
        ?User $user,
        float $amount,
        string $description,
        string $gatewayName,
        string $callbackUrl,
        string $cancelUrl,
        ?int $reminderId = null,
        ?int $serviceRequestId = null,
        string $currency = 'XOF',
        array $metadata = [],
    ): array {
        $gatewayName = strtolower($gatewayName);
        $this->assertReminderOwnership($user, $reminderId);
        $serviceRequest = $this->resolveServiceRequestForInitiation($user, $serviceRequestId);

        if ($serviceRequest instanceof ServiceRequest && (float) $serviceRequest->amount !== $amount) {
            throw new AuthorizationException(__('Le montant demandé ne correspond pas au devis validé.'));
        }

        return DB::transaction(function () use ($user, $amount, $description, $gatewayName, $callbackUrl, $cancelUrl, $reminderId, $serviceRequestId, $currency, $metadata, $serviceRequest) {
            $transactionRef = $this->generateTransactionReference();

            $payment = Payment::create([
                'user_id' => $user?->id,
                'reminder_id' => $reminderId,
                'payable_type' => $serviceRequest instanceof ServiceRequest
                    ? ServiceRequest::class
                    : ($reminderId !== null ? Reminder::class : User::class),
                'payable_id' => $serviceRequest?->id ?? ($reminderId ?? $user?->id),
                'provider' => $gatewayName,
                'reference' => $transactionRef,
                'amount' => $amount,
                'currency' => $currency,
                'status' => 'pending',
                'gateway' => $gatewayName,
                'payment_method' => is_string($metadata['fedapay_payment_method'] ?? null)
                    ? (string) $metadata['fedapay_payment_method']
                    : null,
                'transaction_ref' => $transactionRef,
                'description' => $description,
                'callback_url' => $callbackUrl,
                'cancel_url' => $cancelUrl,
                'metadata' => $metadata === [] ? null : $metadata,
            ]);

            $gateway = $this->resolveGateway($gatewayName);

            try {
                $result = $gateway->initiate($payment);

                if (empty($result['gateway_transaction_id']) || empty($result['redirect_url'])) {
                    throw new \RuntimeException("Réponse passerelle incomplète pour {$gatewayName}.");
                }
            } catch (\Throwable $e) {
                Log::error("PaymentService::initiate — passerelle {$gatewayName} : {$e->getMessage()}", [
                    'payment_id' => $payment->id,
                ]);
                $payment->update(['status' => 'failed']);
                throw $e;
            }

            $payment->update([
                'gateway_transaction_id' => $result['gateway_transaction_id'],
            ]);

            Log::info("Payment#{$payment->id} initié via {$gatewayName}.", ['gateway_transaction_id' => $result['gateway_transaction_id']]);

            return [
                'payment'      => $payment->fresh(),
                'redirect_url' => $result['redirect_url'],
            ];
        });
    }

    // -----------------------------------------------------------------------
    // Traitement du webhook
    // -----------------------------------------------------------------------

    /**
     * Valide la signature, parse le payload et met à jour le Payment correspondant.
     * Idempotent : si le Payment est déjà dans l'état final, ne fait rien.
     */
    public function handleWebhook(string $gatewayName, array $payload, string $rawPayload, string $signature): void
    {
        $gatewayName = strtolower($gatewayName);
        $gateway = $this->resolveGateway($gatewayName);

        // Étape 1 — Vérification de la signature (lève une RuntimeException si invalide)
        $gateway->validateWebhookSignature($rawPayload, $signature);

        // Étape 2 — Extraction des données
        $data = $gateway->parseWebhook($payload);
        $gatewayTransactionId = $data['gateway_transaction_id'];

        if (empty($gatewayTransactionId)) {
            Log::warning("Webhook {$gatewayName} : gateway_transaction_id manquant.", $payload);
            return;
        }

        // Étape 3 — Trouver le Payment (idempotence)
        DB::transaction(function () use ($gatewayName, $gatewayTransactionId, $data, $payload) {
            $payment = Payment::query()
                ->where('gateway_transaction_id', $gatewayTransactionId)
                ->lockForUpdate()
                ->first();

            if (!$payment) {
                Log::warning("Webhook {$gatewayName} : aucun Payment trouvé pour gateway_transaction_id={$gatewayTransactionId}.");
                return;
            }

            $webhookAmount = (float) ($data['amount'] ?? 0);
            if ($webhookAmount > 0 && round($webhookAmount, 2) !== round((float) $payment->amount, 2)) {
                Log::warning("Webhook {$gatewayName} : montant incohérent pour Payment#{$payment->id}.", [
                    'expected_amount' => (float) $payment->amount,
                    'received_amount' => $webhookAmount,
                    'gateway_transaction_id' => $gatewayTransactionId,
                ]);

                return;
            }

            $webhookCurrency = strtoupper((string) ($data['currency'] ?? ''));
            if ($webhookCurrency !== '' && strtoupper((string) $payment->currency) !== $webhookCurrency) {
                Log::warning("Webhook {$gatewayName} : devise incohérente pour Payment#{$payment->id}.", [
                    'expected_currency' => strtoupper((string) $payment->currency),
                    'received_currency' => $webhookCurrency,
                    'gateway_transaction_id' => $gatewayTransactionId,
                ]);

                return;
            }

            if (in_array($payment->status, ['approved', 'refunded', 'failed'], true)) {
                Log::info("Webhook {$gatewayName} : Payment#{$payment->id} déjà en statut {$payment->status}. Ignoré.");
                return;
            }

            $updates = [
                'status'   => $data['status'],
                'metadata' => array_merge(
                    is_array($payment->metadata) ? $payment->metadata : [],
                    $payload
                ),
            ];

            if ($data['status'] === 'approved' && $payment->paid_at === null) {
                $updates['paid_at'] = now();
            }

            if ($data['status'] === 'refunded' && $payment->refunded_at === null) {
                $updates['refunded_at'] = now();
            }

            $payment->update($updates);

            if ($data['status'] === 'approved' && $payment->payable_type === \App\Models\ServiceRequest::class && $payment->payable) {
                app(\App\Services\RequestService::class)->markAsPaid($payment->payable);
            }

            if (
                $data['status'] === 'approved'
                && ($payment->metadata['purpose'] ?? null) === 'subscription_plan_change'
                && filled($payment->metadata['subscription_plan'] ?? null)
                && $payment->user instanceof User
            ) {
                app(SubscriptionService::class)->activateForUser(
                    $payment->user,
                    (string) $payment->metadata['subscription_plan'],
                    'payment',
                    false,
                );
            }

            Log::info("Payment#{$payment->id} mis à jour : statut={$data['status']}.", [
                'gateway_transaction_id' => $payment->gateway_transaction_id,
            ]);
        });
    }

    // -----------------------------------------------------------------------
    // Remboursement
    // -----------------------------------------------------------------------

    public function refund(Payment $payment): Payment
    {
        if (!$this->supportsRefund($payment)) {
            throw new \LogicException("Impossible de rembourser Payment#{$payment->id} : passerelle {$payment->gateway} non supportée.");
        }

        $gateway = $this->resolveGateway($payment->gateway);

        return DB::transaction(function () use ($payment, $gateway) {
            $lockedPayment = Payment::query()
                ->whereKey($payment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->isRefunded()) {
                throw new \LogicException("Impossible de rembourser Payment#{$lockedPayment->id} : déjà remboursé.");
            }

            if (!$lockedPayment->isPaid()) {
                throw new \LogicException("Impossible de rembourser Payment#{$lockedPayment->id} : statut={$lockedPayment->status}.");
            }

            $gateway->refund($lockedPayment);
            $lockedPayment->update([
                'status'      => 'refunded',
                'refunded_at' => now(),
            ]);

            Log::info("Payment#{$lockedPayment->id} remboursé via {$lockedPayment->gateway}.");

            return $lockedPayment->fresh();
        });
    }

    // -----------------------------------------------------------------------
    // Vérification de paiements pending bloqués (commande artisan)
    // -----------------------------------------------------------------------

    /**
     * Vérifie auprès de la passerelle les transactions pending sans webhook reçu.
     * Utilisé par `php artisan payments:check-pending`.
     */
    public function syncPendingPayments(): int
    {
        $synced = 0;

        Payment::query()
            ->where('status', 'pending')
            ->where('gateway', 'fedapay')
            ->whereNotNull('gateway_transaction_id')
            ->where('created_at', '<=', now()->subMinutes(15))
            ->each(function (Payment $payment) use (&$synced) {
                try {
                    $gateway = $this->resolveGateway($payment->gateway);
                    $result  = $gateway->verify($payment->gateway_transaction_id);
                    $status  = $result['status'];

                    if ($status !== 'pending') {
                        DB::transaction(function () use ($payment, $result, $status, &$synced) {
                            $lockedPayment = Payment::query()
                                ->whereKey($payment->getKey())
                                ->lockForUpdate()
                                ->first();

                            if (!$lockedPayment || !$lockedPayment->isPending()) {
                                return;
                            }

                            $verifiedAmount = (float) ($result['amount'] ?? 0);
                            if ($verifiedAmount > 0 && round($verifiedAmount, 2) !== round((float) $lockedPayment->amount, 2)) {
                                Log::warning("syncPendingPayments — montant incohérent pour Payment#{$lockedPayment->id}.", [
                                    'expected_amount' => (float) $lockedPayment->amount,
                                    'received_amount' => $verifiedAmount,
                                ]);

                                return;
                            }

                            $updates = [
                                'status' => $status,
                                'metadata' => $result['metadata'],
                            ];

                            if ($status === 'approved' && $lockedPayment->paid_at === null) {
                                $updates['paid_at'] = now();
                            }

                            if ($status === 'refunded' && $lockedPayment->refunded_at === null) {
                                $updates['refunded_at'] = now();
                            }

                            $lockedPayment->update($updates);
                            $synced++;

                            if ($status === 'approved' && $lockedPayment->payable_type === ServiceRequest::class && $lockedPayment->payable) {
                                app(RequestService::class)->markAsPaid($lockedPayment->payable);
                            }

                            if (
                                $status === 'approved'
                                && ($lockedPayment->metadata['purpose'] ?? null) === 'subscription_plan_change'
                                && filled($lockedPayment->metadata['subscription_plan'] ?? null)
                                && $lockedPayment->user instanceof User
                            ) {
                                app(SubscriptionService::class)->activateForUser(
                                    $lockedPayment->user,
                                    (string) $lockedPayment->metadata['subscription_plan'],
                                    'payment',
                                    false,
                                );
                            }

                            Log::info("Payment#{$lockedPayment->id} synchronisé : {$status}.");
                        });
                    }
                } catch (\Throwable $e) {
                    Log::error("syncPendingPayments — Payment#{$payment->id} : {$e->getMessage()}");
                }
            });

        return $synced;
    }

    private function scopedQuery(User $user): Builder
    {
        $query = Payment::query();

        if (!$this->userCanViewAllPayments($user)) {
            $query->where('user_id', $user->id);
        }

        return $query;
    }

    private function canAccessPayment(User $user, Payment $payment): bool
    {
        return $this->userCanViewAllPayments($user) || $payment->user_id === $user->id;
    }

    private function userCanViewAllPayments(User $user): bool
    {
        return $user->isBackofficeUser();
    }

    private function userCanInitiateForAnyReminder(User $user): bool
    {
        return $user->hasAnyAppRole(['admin', 'prestataire']);
    }

    private function assertReminderOwnership(?User $user, ?int $reminderId): void
    {
        if ($reminderId === null) {
            return;
        }

        if (! $user instanceof User) {
            throw new AuthorizationException("Vous n'êtes pas autorisé à payer ce rappel.");
        }

        $reminder = Reminder::query()
            ->with('vehicle:id,user_id')
            ->find($reminderId);

        if (!$reminder || !$reminder->vehicle) {
            throw new AuthorizationException("Le rappel sélectionné est introuvable.");
        }

        if (!$this->userCanInitiateForAnyReminder($user) && $reminder->vehicle->user_id !== $user->id) {
            throw new AuthorizationException("Vous n'êtes pas autorisé à payer ce rappel.");
        }
    }

    private function resolveServiceRequestForInitiation(?User $user, ?int $serviceRequestId): ?ServiceRequest
    {
        if ($serviceRequestId === null) {
            return null;
        }

        $serviceRequest = ServiceRequest::query()
            ->with('publicServiceRequest')
            ->find($serviceRequestId);

        if (! $serviceRequest instanceof ServiceRequest) {
            throw new AuthorizationException("La prestation sélectionnée est introuvable.");
        }

        if ($serviceRequest->status !== ServiceRequest::STATUS_QUOTED || $serviceRequest->amount === null) {
            throw new AuthorizationException("Cette prestation n'est pas prête pour le paiement.");
        }

        if ($user instanceof User) {
            if (! $this->userCanInitiateForAnyReminder($user) && $serviceRequest->user_id !== $user->id) {
                throw new AuthorizationException("Vous n'êtes pas autorisé à payer cette prestation.");
            }

            return $serviceRequest;
        }

        if (! $serviceRequest->isGuestRequest() || ! $serviceRequest->hasPublicAccess()) {
            throw new AuthorizationException("Cette prestation n'est pas accessible publiquement.");
        }

        return $serviceRequest;
    }

    private function generateTransactionReference(): string
    {
        do {
            $reference = 'PAY-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(6));
        } while (Payment::query()->where('transaction_ref', $reference)->exists());

        return $reference;
    }
}
