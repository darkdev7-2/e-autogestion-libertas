<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Reminder;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Gateways\FedaPayGateway;
use App\Services\Gateways\FedaPayConfiguration;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;

class PaymentService
{
    // -----------------------------------------------------------------------
    // Résolution dynamique de la passerelle
    // -----------------------------------------------------------------------

    public function __construct(
        private readonly FedaPayGateway $fedapay,
        private readonly FedaPayConfiguration $fedapayConfiguration,
        private readonly SubscriptionService $subscriptions,
    ) {}

    public function paginateForUser(User $user, int $perPage = 15, ?string $status = null): LengthAwarePaginator
    {
        return $this->scopedQuery($user)
            ->with(['reminder.document', 'reminder.vehicle', 'user', 'payable'])
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function paginateForPartner(User $partner, int $perPage = 15): LengthAwarePaginator
    {
        return Payment::query()
            ->with(['reminder.document', 'reminder.vehicle', 'user', 'payable'])
            ->where(fn (Builder $query) => $query
                ->whereHasMorph('payable', [ServiceRequest::class], fn (Builder $requests) => $requests->assignedTo($partner))
                ->orWhere(fn (Builder $reminderPayments) => $reminderPayments
                    ->where(fn (Builder $type) => $type->whereNull('payable_type')
                        ->orWhere('payable_type', '!=', ServiceRequest::class))
                    ->whereHas('reminder.vehicle.partners', fn (Builder $users) => $users->whereKey($partner->id))))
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

    public function fedapayCheckoutAvailable(): bool
    {
        return $this->fedapayConfiguration->allowsCheckout($this->fedapayConfiguration->active());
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
        if (strtolower($gatewayName) !== 'fedapay') {
            throw new InvalidArgumentException('Passerelle de paiement non supportée.');
        }

        if (! is_finite($amount) || $amount < 1 || $amount > 99_999_999 || floor($amount) !== $amount) {
            throw ValidationException::withMessages(['amount' => __('Saisissez un montant entier et positif en FCFA.')]);
        }
        if ($currency !== 'XOF') {
            throw ValidationException::withMessages(['currency' => __('FedaPay utilise la devise XOF pour les paiements Autosûr.')]);
        }

        $profile = $this->fedapayConfiguration->active();
        if (! $this->fedapayConfiguration->allowsCheckout($profile)) {
            throw new RuntimeException('Les nouveaux paiements FedaPay sont indisponibles.');
        }

        $this->assertReminderOwnership($user, $reminderId);
        $environment = $profile['environment'];
        $payment = DB::transaction(function () use ($user, $amount, $description, $callbackUrl, $cancelUrl, $reminderId, $serviceRequestId, $currency, $metadata, $environment): Payment {
            $serviceRequest = $this->resolveServiceRequestForInitiation($user, $serviceRequestId);
            if ($serviceRequest instanceof ServiceRequest && (float) $serviceRequest->amount !== $amount) {
                throw new AuthorizationException(__('Le montant demandé ne correspond pas au devis validé.'));
            }

            $purchasePlan = ($metadata['purpose'] ?? null) === 'subscription_plan_change' ? ($metadata['subscription_plan'] ?? null) : null;
            if ($purchasePlan !== null && ! $this->subscriptions->salesEnabledInTransaction()) {
                throw ValidationException::withMessages(['subscription' => __('subscription_sales.paused')]);
            }

            $pending = Payment::query()
                ->where('gateway', 'fedapay')->whereIn('gateway_environment', array_unique([$environment, 'live']))
                ->whereNotNull('gateway_transaction_id')
                ->where(fn (Builder $query) => $query->where('status', 'pending')
                    ->orWhere(fn (Builder $retryable) => $retryable->whereIn('status', ['failed', 'cancelled'])
                        ->whereIn('metadata->fedapay_status', ['declined', 'canceled', 'cancelled'])));
            if ($serviceRequest instanceof ServiceRequest) {
                $pending->whereMorphedTo('payable', $serviceRequest);
            } elseif ($user instanceof User && $purchasePlan !== null) {
                User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
                $pending->where('user_id', $user->id)
                    ->where('metadata->purpose', 'subscription_plan_change')
                    ->where('metadata->subscription_plan', $purchasePlan);
            }

            if ($serviceRequest instanceof ServiceRequest || $purchasePlan !== null) {
                $existing = $pending->where('amount', $amount)->where('currency', $currency)
                    ->orderByRaw("CASE WHEN gateway_environment = 'live' THEN 0 ELSE 1 END")
                    ->latest('id')->lockForUpdate()->first();
                if ($existing instanceof Payment) {
                    if ($existing->gateway_environment !== $environment) {
                        throw new RuntimeException('Un paiement FedaPay en production est déjà en attente.');
                    }

                    return $existing;
                }
            }

            $reference = $this->generateTransactionReference();
            $payment = Payment::create([
                'user_id' => $user?->id,
                'reminder_id' => $reminderId,
                'payable_type' => $serviceRequest instanceof ServiceRequest
                    ? ServiceRequest::class
                    : ($reminderId !== null ? Reminder::class : User::class),
                'payable_id' => $serviceRequest?->id ?? ($reminderId ?? $user?->id),
                'provider' => 'fedapay',
                'reference' => $reference,
                'amount' => $amount,
                'currency' => $currency,
                'status' => 'pending',
                'gateway' => 'fedapay',
                'gateway_environment' => $environment,
                'payment_method' => $metadata['fedapay_payment_method'] ?? null,
                'transaction_ref' => $reference,
                'description' => $description,
                'callback_url' => $callbackUrl,
                'cancel_url' => $cancelUrl,
                'metadata' => $metadata === [] ? null : $metadata,
            ]);

            $payment->update(['gateway_transaction_id' => $this->fedapay->createTransaction($payment)]);

            return $payment;
        });

        // Keep the transaction ID when generating the checkout link fails.
        $url = $this->fedapay->checkoutUrl($payment);
        if (in_array($payment->status, ['failed', 'cancelled'], true)) {
            Payment::query()->whereKey($payment->id)->where('status', $payment->status)->update(['status' => 'pending']);
        }

        return ['payment' => $payment->refresh(), 'redirect_url' => $url];
    }

    public function handleWebhook(string $rawPayload, #[\SensitiveParameter] string $signature, ?string $environment): void
    {
        $event = null;
        $configured = false;
        foreach ($environment === null ? FedaPayConfiguration::ENVIRONMENTS : [$environment] as $candidate) {
            if ($this->fedapayConfiguration->credentials($candidate)['webhook_secret'] === '') {
                continue;
            }

            $configured = true;
            try {
                $event = $this->fedapay->signedEvent($rawPayload, $signature, $candidate);
                $environment = $candidate;
                break;
            } catch (InvalidArgumentException) {
                // The legacy endpoint can receive events from either environment.
            }
        }

        if (! $configured) {
            throw new RuntimeException('Secret webhook FedaPay indisponible.');
        }
        if ($event === null) {
            throw new InvalidArgumentException('Notification FedaPay invalide.');
        }

        $name = $event['name'] ?? null;
        if (! in_array($name, [
            'transaction.approved', 'transaction.transferred', 'transaction.canceled',
            'transaction.declined', 'transaction.expired', 'transaction.refunded',
        ], true)) {
            return;
        }

        $object = $event['entity'] ?? $event['data']['object'] ?? $event['data'] ?? [];
        $id = $object['id'] ?? null;
        if ((! is_string($id) && ! is_int($id)) || ! ctype_digit((string) $id)) {
            throw new InvalidArgumentException('Identifiant FedaPay absent de la notification.');
        }

        $payment = Payment::query()->where('gateway', 'fedapay')->where('gateway_environment', $environment)
            ->where('gateway_transaction_id', (string) $id)->first();

        if ($payment instanceof Payment && ! $payment->isRefunded()
            && (! $payment->isPaid()
                || in_array($name, ['transaction.refunded', 'transaction.transferred'], true)
                || ($name === 'transaction.approved' && $this->needsFedapayPaymentMethod($payment)))) {
            $this->reconcile($payment);
        }
    }

    public function reconcileReturn(?User $user, ?ServiceRequest $serviceRequest, mixed $reference, mixed $gatewayId, ?string $purpose = null): ?Payment
    {
        $reference = is_string($reference) && strlen($reference) <= 255 ? $reference : null;
        $gatewayId = is_string($gatewayId) && ctype_digit($gatewayId) && strlen($gatewayId) <= 64 ? $gatewayId : null;
        if (! filled($reference) && $gatewayId === null) {
            return null;
        }

        $query = Payment::query()->where('gateway', 'fedapay')->where('user_id', $user?->id);
        if ($serviceRequest !== null) {
            $query->whereMorphedTo('payable', $serviceRequest);
        }
        if ($purpose !== null) {
            $query->where('metadata->purpose', $purpose);
        }
        if (filled($reference)) {
            $query->where('reference', $reference);
        }
        if (filled($gatewayId)) {
            $query->where('gateway_transaction_id', $gatewayId);
        }

        $payments = $query->whereNotNull('gateway_transaction_id')->limit(2)->get();
        if ($payments->count() !== 1) {
            return null;
        }

        $payment = $payments->first();
        if (in_array($payment->status, ['pending', 'cancelled', 'failed'], true)
            || $this->needsFedapayPaymentMethod($payment)) {
            try {
                $this->reconcile($payment);
            } catch (RuntimeException) {
                // The webhook or scheduled reconciliation can retry.
            }
        }

        return $payment->refresh();
    }

    private function needsFedapayPaymentMethod(Payment $payment): bool
    {
        return $payment->isPaid() && ! $payment->isRefunded()
            && $payment->payment_method === null
            && $this->recordsFedapayPaymentMethod($payment);
    }

    private function recordsFedapayPaymentMethod(Payment $payment): bool
    {
        return in_array($payment->metadata['purpose'] ?? null, [
            'subscription_plan_change', 'client_payment', 'public_service_request_payment',
        ], true);
    }

    public function refreshRefundStatus(Payment $payment): void
    {
        if (! $payment->canReconcilePartialRefund()) {
            throw new RuntimeException('Paiement non admissible au rapprochement.');
        }

        $this->reconcile($payment, requireSettled: true);
    }

    private function reconcile(Payment $payment, bool $requireSettled = false): bool
    {
        if (app()->isProduction() && $payment->gateway_environment !== 'live') {
            return false;
        }

        $verified = $this->fedapay->verify($payment);
        $status = $verified['status'];
        if ($requireSettled && ! in_array($status, ['approved', 'refunded'], true)) {
            throw new RuntimeException('Statut de paiement FedaPay incohérent.');
        }
        if ($status === 'pending') {
            return false;
        }

        if (! is_numeric($verified['amount']) || (float) $verified['amount'] !== (float) $payment->amount
            || $verified['currency'] !== $payment->currency
            || ($verified['reference'] !== null && $verified['reference'] !== $payment->reference)
            || ($verified['legacy_payment_id'] !== null && (string) $verified['legacy_payment_id'] !== (string) $payment->id)) {
            Log::warning('FedaPay a renvoyé des données incohérentes pour le paiement.', ['payment_id' => $payment->id]);
            if ($requireSettled) {
                throw new RuntimeException('Données de paiement FedaPay incohérentes.');
            }

            return false;
        }

        return DB::transaction(function () use ($payment, $status, $verified): bool {
            $request = $payment->payable_type === ServiceRequest::class
                ? ServiceRequest::query()->lockForUpdate()->find($payment->payable_id)
                : null;
            $plan = ($payment->metadata['purpose'] ?? null) === 'subscription_plan_change'
                ? ($payment->metadata['subscription_plan'] ?? null) : null;
            if ($plan !== null && $payment->user_id !== null) {
                User::query()->whereKey($payment->user_id)->lockForUpdate()->first();
            }

            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $providerStatus = $verified['provider_status'];
            $partialRefund = in_array($providerStatus, Payment::FEDAPAY_PARTIAL_REFUND_STATUSES, true);
            $alreadyPaid = $locked->isPaid();
            if ($locked->isRefunded()) {
                return false;
            }

            if ($status === 'approved' && $this->recordsFedapayPaymentMethod($locked)
                && (! $alreadyPaid || $locked->payment_method === null)
                && ($verified['payment_method'] !== null || $plan !== null)) {
                $locked->payment_method = $verified['payment_method'];
            }

            if (($locked->status === $status && ($locked->metadata['fedapay_status'] ?? null) === $providerStatus)
                || ($alreadyPaid && $status !== 'refunded' && ! $partialRefund)) {
                return $locked->isDirty('payment_method') && $locked->save();
            }

            $locked->status = $status;
            $locked->metadata = [...($locked->metadata ?? []), 'fedapay_status' => $providerStatus];
            if ($status === 'approved') {
                $locked->paid_at ??= now();
            }
            if ($status === 'refunded') {
                $locked->refunded_at ??= now();
            }
            $locked->save();

            if ($status === 'approved' && ! $alreadyPaid && $request instanceof ServiceRequest) {
                app(RequestService::class)->markAsPaid($request);
            }

            if ($status === 'approved' && ! $alreadyPaid && $plan !== null && $locked->user instanceof User) {
                $this->subscriptions->activateForUser($locked->user, $plan, 'payment', false);
            }

            return true;
        }, 3);
    }

    public function recordRefundReconciliation(Payment $payment, User $admin, int $amount, string $evidence, int $revision): void
    {
        DB::transaction(function () use ($payment, $admin, $amount, $evidence, $revision): void {
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if (! $locked->canReconcilePartialRefund()) {
                throw ValidationException::withMessages(['refunded_amount' => __('payment_refunds.ineligible')]);
            }

            $latest = $locked->refundReconciliations()->latest('id')->first();
            if ($latest?->refunded_amount === $amount && $latest->evidence === $evidence) {
                return;
            }
            if ((int) $latest?->id !== $revision) {
                throw ValidationException::withMessages(['refund_revision' => __('payment_refunds.stale')]);
            }
            if ($amount < 0 || $amount > (int) $locked->amount) {
                throw ValidationException::withMessages(['refunded_amount' => __('payment_refunds.invalid_amount')]);
            }

            $locked->refundReconciliations()->create([
                'refunded_amount' => $amount, 'evidence' => $evidence, 'recorded_by' => $admin->id,
            ]);
        }, 3);
    }

    public function refund(Payment $payment): Payment
    {
        if (!$this->supportsRefund($payment)) {
            throw new \LogicException("Impossible de rembourser Payment#{$payment->id} : passerelle {$payment->gateway} non supportée.");
        }

        $gateway = $this->fedapay;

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
            ->where('status', 'pending')->where('gateway', 'fedapay')
            ->whereNotNull('gateway_transaction_id')->whereNotNull('gateway_environment')
            ->where('created_at', '<=', now()->subMinutes(15))
            ->eachById(function (Payment $payment) use (&$synced): void {
                try {
                    if ($this->reconcile($payment)) {
                        $synced++;
                    }
                } catch (RuntimeException) {
                    Log::warning('Vérification FedaPay indisponible.', ['payment_id' => $payment->id]);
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
            ->lockForUpdate()
            ->find($serviceRequestId);

        if (! $serviceRequest instanceof ServiceRequest) {
            throw new AuthorizationException("La prestation sélectionnée est introuvable.");
        }

        if (! $serviceRequest->hasPayableQuote()) {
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
