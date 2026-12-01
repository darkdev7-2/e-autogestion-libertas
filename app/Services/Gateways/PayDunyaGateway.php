<?php

namespace App\Services\Gateways;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Payment;
use Paydunya\Checkout\CheckoutInvoice;
use Paydunya\Checkout\Store;
use Paydunya\Setup;

class PayDunyaGateway implements PaymentGatewayInterface
{
    public function __construct()
    {
        Setup::setMasterKey(config('services.paydunya.master_key'));
        Setup::setPrivateKey(config('services.paydunya.private_key'));
        Setup::setToken(config('services.paydunya.token'));
        Setup::setPublicKey(config('services.paydunya.public_key'));
        Setup::setMode(config('services.paydunya.environment', 'test')); // 'test' ou 'live'
    }

    public function getName(): string
    {
        return 'paydunya';
    }

    public function initiate(Payment $payment): array
    {
        // Configurer le store PayDunya pour ce paiement
        Store::setCallbackUrl($payment->callback_url ?? '');
        Store::setCancelUrl($payment->cancel_url ?? '');
        Store::setReturnUrl($payment->callback_url ?? '');
        Store::setName(config('app.name'));

        $invoice = new CheckoutInvoice();
        $invoice->addItem(
            $payment->description ?? "Paiement Autosûr",
            1,
            (float) $payment->amount,
            (float) $payment->amount
        );
        $invoice->setTotalAmount((float) $payment->amount);

        $created = $invoice->create();

        if (!$created) {
            throw new \RuntimeException("PayDunya initiate échoué : " . ($invoice->response_text ?? 'Erreur inconnue'));
        }

        return [
            'gateway_transaction_id' => $invoice->token,
            'redirect_url'           => $invoice->getInvoiceUrl(),
        ];
    }

    public function verify(string $gatewayTransactionId): array
    {
        $invoice = new CheckoutInvoice();
        $confirmed = $invoice->confirm($gatewayTransactionId);

        $status = $confirmed
            ? $this->mapStatus($invoice->status)
            : 'pending';

        return [
            'status'   => $status,
            'amount'   => (float) $invoice->getTotalAmount(),
            'metadata' => ['token' => $gatewayTransactionId, 'receipt_url' => $invoice->receipt_url ?? null],
        ];
    }

    /**
     * Le hash PayDunya est sha512(masterKey) — valeur statique indépendante du contenu du payload.
     * Il sert uniquement à filtrer les requêtes sans connaissance de la clé.
     * L'intégrité réelle est garantie par $invoice->confirm() dans parseWebhook(),
     * qui valide le token auprès de l'API PayDunya et retourne les données officielles.
     * Les données du payload brut (montant, statut) ne sont jamais utilisées telles quelles.
     */
    public function validateWebhookSignature(string $rawPayload, string $signature): void
    {
        $payload = $this->decodePayload($rawPayload);
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;
        $receivedHash = (string) ($data['hash'] ?? '');
        $masterKey = (string) config('services.paydunya.master_key', '');

        if ($masterKey === '') {
            throw new \RuntimeException('MasterKey PayDunya non configurée.');
        }

        if ($receivedHash === '') {
            throw new \RuntimeException('Hash webhook PayDunya manquant.');
        }

        // hash('sha512', masterKey) est le mécanisme d'authentification défini par PayDunya.
        // L'intégrité du montant et du statut est garantie par confirm() ci-dessous.
        $expectedHash = hash('sha512', $masterKey);

        if (!hash_equals($expectedHash, $receivedHash)) {
            throw new \RuntimeException('Hash webhook PayDunya invalide.');
        }
    }

    public function parseWebhook(array $payload): array
    {
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;
        $invoiceData = is_array($data['invoice'] ?? null) ? $data['invoice'] : [];
        $token = (string) ($invoiceData['token'] ?? $data['token'] ?? '');

        if ($token === '') {
            throw new \RuntimeException('Token PayDunya manquant dans le webhook.');
        }

        $invoice = new CheckoutInvoice();

        // confirm() valide le token auprès de l'API PayDunya et est la source de vérité
        // pour le statut et le montant — les valeurs du payload brut sont ignorées.
        if (!$invoice->confirm($token)) {
            throw new \RuntimeException("Impossible de confirmer la transaction PayDunya [{$token}].");
        }

        return [
            'gateway_transaction_id' => $token,
            'status'                 => $this->mapStatus((string) ($invoice->status ?? '')),
            'amount'                 => (float) ($invoice->getTotalAmount() ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function decodePayload(string $rawPayload): array
    {
        $decoded = json_decode($rawPayload, true);

        if (is_array($decoded)) {
            return $decoded;
        }

        parse_str($rawPayload, $parsed);

        if (!is_array($parsed) || $parsed === []) {
            throw new \RuntimeException('Payload webhook PayDunya invalide.');
        }

        return $parsed;
    }

    public function refund(Payment $payment): void
    {
        // PayDunya ne propose pas de remboursement automatique via l'API standard.
        throw new \RuntimeException('Remboursement PayDunya non supporté via API. Procéder depuis le dashboard PayDunya.');
    }

    private function mapStatus(string $status): string
    {
        return match (strtolower($status)) {
            'completed', 'success' => 'approved',
            'cancelled', 'failed'  => 'failed',
            default                => 'pending',
        };
    }
}
