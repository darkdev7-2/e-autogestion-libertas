<?php

namespace App\Services\Payment;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Setting;

class KkiapayProvider implements PaymentProviderInterface
{
    protected $publicKey;
    protected $privateKey;
    protected $secret;
    protected $sandbox;
    protected $baseUrl;


    public function __construct()
    {
        $this->publicKey = Setting::get('payment.kkiapay.public_key', config('services.kkiapay.public_key'));
        $this->privateKey = Setting::get('payment.kkiapay.private_key', config('services.kkiapay.private_key'));
        $this->secret = Setting::get('payment.kkiapay.secret', config('services.kkiapay.secret'));
        $this->sandbox = Setting::get('payment.kkiapay.mode', 'test') === 'test';
        $this->baseUrl = 'https://api.kkiapay.me'; // Standard API URL
    }

    public function initiatePayment(array $data): array
    {
        // KKiaPay usually works via SDK/Widget on frontend, or API for backend init.
        // Assuming Backend initiation or generating signed URL arguments.
        // For MVP, we pass necessary data for the frontend widget or redirect.

        // This method prepares the parameters needed for the payment page/widget.
        return [
            'provider' => 'kkiapay',
            'public_key' => $this->publicKey,
            'amount' => $data['amount'],
            'transaction_ref' => $data['transaction_ref'],
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? '',
            'callback_url' => $data['redirect_url'], // URL to redirect after payment
            'sandbox' => $this->sandbox,
        ];
    }

    public function verifyPayment(string $transactionRef): array
    {
        // Call KKiaPay API to verify transaction status
        try {
            $response = Http::withHeaders([
                'x-api-key' => $this->publicKey,
                'x-private-key' => $this->privateKey,
                'x-secret' => $this->secret,
            ])->get("{$this->baseUrl}/api/v1/transactions/verify/{$transactionRef}");

            if ($response->successful()) {
                $status = $response->json('status');
                // Map provider status to internal status
                $internalStatus = match ($status) {
                    'SUCCESS' => 'completed',
                    'FAILED' => 'failed',
                    default => 'pending',
                };

                return [
                    'status' => $internalStatus,
                    'amount' => $response->json('amount'),
                    'transaction_id' => $response->json('transactionId'), // Provider ID
                    'raw_response' => $response->json(),
                ];
            }
        } catch (\Exception $e) {
            Log::error("KKiaPay Verification Error: {$e->getMessage()}");
        }

        return ['status' => 'failed', 'raw_response' => []];
    }

    public function handleWebhook(Request $request): array
    {
        // Verify signature (HMAC usually)
        // For KKiaPay, currently assuming simple data match or header check
        // Real implementation requires checking X-Signature if available

        $transactionId = $request->input('transactionId');

        // Use verifyPayment to be sure
        return $this->verifyPayment($transactionId);
    }
}
