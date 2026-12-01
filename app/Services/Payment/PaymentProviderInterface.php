<?php

namespace App\Services\Payment;

use Illuminate\Http\Request;

interface PaymentProviderInterface
{
    /**
     * Initiate a payment transaction.
     *
     * @param array $data (amount, transaction_ref, email, phone, name, redirect_url)
     * @return array (redirect_url, transaction_id_provider, etc.)
     */
    public function initiatePayment(array $data): array;

    /**
     * Verify a payment status via API (callback).
     *
     * @param string $transactionRef
     * @return array (status, amount, transaction_id, raw_response)
     */
    public function verifyPayment(string $transactionRef): array;

    /**
     * Handle webhook notification from provider.
     *
     * @param Request $request
     * @return array (status, transaction_ref, transaction_id)
     */
    public function handleWebhook(Request $request): array;
}
