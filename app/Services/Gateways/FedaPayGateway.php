<?php

namespace App\Services\Gateways;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Payment;
use App\Models\ServiceRequest;
use App\Models\Setting;
use FedaPay\FedaPay;
use FedaPay\Transaction;
use FedaPay\Webhook;

class FedaPayGateway implements PaymentGatewayInterface
{
    public function __construct()
    {
        FedaPay::setApiKey($this->fedapaySetting('payment.fedapay.secret_key', 'services.fedapay.secret_key'));
        FedaPay::setEnvironment($this->normalizeEnvironment(
            $this->fedapaySetting('payment.fedapay.mode', 'services.fedapay.environment', 'sandbox')
        ));
    }

    public function getName(): string
    {
        return 'fedapay';
    }

    public function initiate(Payment $payment): array
    {
        $user = $payment->user;
        $serviceRequest = $payment->payable instanceof ServiceRequest
            ? $payment->payable->loadMissing('publicServiceRequest')
            : null;
        $guestRequest = $serviceRequest?->publicServiceRequest;
        $selectedMethod = (string) ($payment->metadata['fedapay_payment_method'] ?? 'card');

        $payload = [
            'description'  => $payment->description ?? "Paiement Autosûr #{$payment->id}",
            'amount'       => (int) $payment->amount,
            'currency'     => ['iso' => $payment->currency ?? 'XOF'],
            'callback_url' => $payment->callback_url,
            'custom_metadata' => array_merge(
                is_array($payment->metadata) ? $payment->metadata : [],
                ['payment_id' => $payment->id]
            ),
            'customer'     => [
                'firstname' => $user?->name ?? $guestRequest?->full_name ?? 'Client',
                'lastname'  => '',
                'email'     => $user?->email ?? $guestRequest?->email,
                'phone_number' => [
                    'number'  => $user?->phone ?? $guestRequest?->phone ?? '',
                    'country' => 'BJ',
                ],
            ],
        ];

        if (in_array($selectedMethod, ['mtn_open', 'moov'], true)) {
            $payload['mode'] = $selectedMethod;
        }

        $transaction = Transaction::create($payload);

        // generateToken() retourne un objet avec les propriétés token et url
        $token = $transaction->generateToken();

        return [
            'gateway_transaction_id' => (string) $transaction->id,
            'redirect_url'           => $token->url,
        ];
    }

    public function verify(string $gatewayTransactionId): array
    {
        $transaction = Transaction::retrieve((int) $gatewayTransactionId);

        return [
            'status'   => $transaction->status,
            'amount'   => (float) $transaction->amount,
            'metadata' => (array) $transaction,
        ];
    }

    public function validateWebhookSignature(string $rawPayload, string $signature): void
    {
        $secret = $this->fedapaySetting('payment.fedapay.webhook_secret', 'services.fedapay.webhook_secret');

        if ($secret === '') {
            throw new \RuntimeException('Secret webhook FedaPay non configuré.');
        }

        try {
            Webhook::constructEvent($rawPayload, $signature, $secret);
        } catch (\Throwable $exception) {
            throw new \RuntimeException('Signature webhook FedaPay invalide.', previous: $exception);
        }
    }

    public function parseWebhook(array $payload): array
    {
        // Payload FedaPay : {"id": ..., "name": "transaction.approved", "data": {"object": {...}}}
        $object = $payload['data']['object'] ?? [];

        return [
            'gateway_transaction_id' => (string) ($object['id'] ?? ''),
            'status'                 => $this->mapStatus($object['status'] ?? ''),
            'amount'                 => (float) ($object['amount'] ?? 0),
            'currency'               => (string) ($object['currency']['iso'] ?? ''),
        ];
    }

    public function refund(Payment $payment): void
    {
        // [?] L'API FedaPay v0.4 ne propose pas encore de méthode de remboursement direct via SDK.
        // Utiliser le tableau de bord FedaPay ou l'API REST manuellement.
        throw new \RuntimeException('Remboursement FedaPay non supporté via SDK v0.4. Procéder depuis le dashboard FedaPay.');
    }

    private function mapStatus(string $fedapayStatus): string
    {
        return match ($fedapayStatus) {
            'approved', 'transferred'                                       => 'approved',
            'refunded', 'approved_partially_refunded',
            'transferred_partially_refunded'                                => 'refunded',
            'declined', 'canceled', 'expired'                              => 'failed',
            default                                                         => 'pending',
        };
    }

    private function fedapaySetting(string $settingKey, string $configKey, string $default = ''): string
    {
        return (string) Setting::get($settingKey, config($configKey, $default));
    }

    private function normalizeEnvironment(string $value): string
    {
        return $value === 'live' ? 'live' : 'sandbox';
    }
}
