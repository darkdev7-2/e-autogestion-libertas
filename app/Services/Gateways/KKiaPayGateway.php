<?php

namespace App\Services\Gateways;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;

/**
 * Intégration KKiaPay via API REST.
 * Documentation : https://docs.kkiapay.me
 * [?] Vérifier les endpoints et le format de payload dans la documentation officielle KKiaPay.
 */
class KKiaPayGateway implements PaymentGatewayInterface
{
    private const SANDBOX_BASE = 'https://api-sandbox.kkiapay.me';
    private const LIVE_BASE    = 'https://api.kkiapay.me';

    private string $baseUrl;
    private string $privateKey;
    private string $publicKey;
    private string $secretKey;

    public function __construct()
    {
        $isSandbox       = config('services.kkiapay.environment', 'sandbox') !== 'live';
        $this->baseUrl   = $isSandbox ? self::SANDBOX_BASE : self::LIVE_BASE;
        $this->privateKey = config('services.kkiapay.private_key');
        $this->publicKey  = config('services.kkiapay.public_key');
        $this->secretKey  = config('services.kkiapay.secret_key');
    }

    public function getName(): string
    {
        return 'kkiapay';
    }

    public function initiate(Payment $payment): array
    {
        $user = $payment->user;

        // [?] Vérifier le format exact de la requête dans la doc KKiaPay v2
        $response = Http::withHeaders([
            'x-private-key' => $this->privateKey,
            'Content-Type'  => 'application/json',
        ])->post("{$this->baseUrl}/api/v1/payments/initiate", [
            'amount'       => (int) $payment->amount,
            'reason'       => $payment->description ?? "Paiement Autosûr #{$payment->id}",
            'callback'     => $payment->callback_url,
            'data'         => (string) $payment->id,
            'phone'        => $user?->phone ?? '',
            'firstname'    => $user?->name ?? '',
            'lastname'     => '',
            'email'        => $user?->email ?? '',
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException("KKiaPay initiate échoué : " . $response->body());
        }

        $data = $response->json();

        return [
            'gateway_transaction_id' => (string) ($data['transactionId'] ?? $data['id'] ?? ''),
            'redirect_url'           => $data['paymentUrl'] ?? $data['payment_url'] ?? '',
        ];
    }

    public function verify(string $gatewayTransactionId): array
    {
        // [?] Vérifier l'endpoint de statut KKiaPay
        $response = Http::withHeaders([
            'x-private-key' => $this->privateKey,
        ])->get("{$this->baseUrl}/api/v1/payments/{$gatewayTransactionId}/status");

        if (!$response->successful()) {
            throw new \RuntimeException("KKiaPay verify échoué : " . $response->body());
        }

        $data = $response->json();

        return [
            'status'   => $this->mapStatus($data['status'] ?? ''),
            'amount'   => (float) ($data['amount'] ?? 0),
            'metadata' => $data,
        ];
    }

    public function validateWebhookSignature(string $rawPayload, string $signature): void
    {
        // KKiaPay signe les webhooks avec HMAC-SHA256 via le secret key
        // [?] Confirmer le nom exact de l'en-tête de signature (x-kkiapay-signature ?)
        $expected = hash_hmac('sha256', $rawPayload, $this->secretKey);

        if (!hash_equals($expected, $signature)) {
            throw new \RuntimeException('Signature webhook KKiaPay invalide.');
        }
    }

    public function parseWebhook(array $payload): array
    {
        // [?] Vérifier le format exact du payload webhook KKiaPay
        return [
            'gateway_transaction_id' => (string) ($payload['transactionId'] ?? $payload['id'] ?? ''),
            'status'                 => $this->mapStatus($payload['status'] ?? ''),
            'amount'                 => (float) ($payload['amount'] ?? 0),
        ];
    }

    public function refund(Payment $payment): void
    {
        // [?] Vérifier l'endpoint de remboursement KKiaPay
        $response = Http::withHeaders([
            'x-private-key' => $this->privateKey,
        ])->post("{$this->baseUrl}/api/v1/payments/{$payment->gateway_transaction_id}/refund", [
            'amount' => (int) $payment->amount,
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException("KKiaPay refund échoué : " . $response->body());
        }
    }

    private function mapStatus(string $status): string
    {
        return match (strtolower($status)) {
            'success', 'completed', 'approved' => 'approved',
            'refunded'                          => 'refunded',
            'failed', 'cancelled', 'canceled'   => 'failed',
            default                             => 'pending',
        };
    }
}
