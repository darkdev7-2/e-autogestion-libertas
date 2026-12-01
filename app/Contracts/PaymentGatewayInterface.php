<?php

namespace App\Contracts;

use App\Models\Payment;

interface PaymentGatewayInterface
{
    /**
     * Retourne le nom interne de la passerelle (fedapay).
     */
    public function getName(): string;

    /**
     * Initie une transaction et retourne les données nécessaires à la redirection.
     *
     * @return array{gateway_transaction_id: string, redirect_url: string}
     *
     * @throws \RuntimeException si l'API retourne une erreur
     */
    public function initiate(Payment $payment): array;

    /**
     * Vérifie le statut d'une transaction auprès de la passerelle.
     *
     * @return array{status: string, amount: float, metadata: array}
     */
    public function verify(string $gatewayTransactionId): array;

    /**
     * Valide la signature du webhook entrant.
     * Doit lever une \RuntimeException si la signature est invalide.
     */
    public function validateWebhookSignature(string $rawPayload, string $signature): void;

    /**
     * Extrait les données utiles du payload webhook.
     *
     * @param  array<string, mixed> $payload
     * @return array{gateway_transaction_id: string, status: string, amount: float}
     */
    public function parseWebhook(array $payload): array;

    /**
     * Demande un remboursement auprès de la passerelle.
     *
     * @throws \RuntimeException si le remboursement échoue
     */
    public function refund(Payment $payment): void;
}
