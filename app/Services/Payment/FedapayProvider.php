<?php

namespace App\Services\Payment;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Setting;

class FedapayProvider implements PaymentProviderInterface
{
    protected $publicKey;
    protected $secretKey;
    protected $sandbox;
    protected $baseUrl;


    public function __construct()
    {
        $this->publicKey = Setting::get('payment.fedapay.public_key', config('services.fedapay.public_key'));
        $this->secretKey = Setting::get('payment.fedapay.secret_key', config('services.fedapay.secret_key'));
        $mode = (string) Setting::get('payment.fedapay.mode', config('services.fedapay.environment', 'sandbox'));
        $this->sandbox = $mode !== 'live';
        $this->baseUrl = $this->sandbox ? 'https://sandbox-api.fedapay.com' : 'https://api.fedapay.com';
    }

    public function initiatePayment(array $data): array
    {
        // FedaPay API: Create Transaction
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->secretKey,
                'Content-Type' => 'application/json',
            ])->post("{$this->baseUrl}/v1/transactions", [
                        'description' => 'Paiement Service - ' . $data['transaction_ref'],
                        'amount' => $data['amount'],
                        'currency' => ['iso' => 'XOF'],
                        'callback_url' => $data['redirect_url'], // Redirect after success
                        'customer' => [
                            'firstname' => $data['name'],
                            'lastname' => '', // Split name if needed
                            'email' => $data['email'],
                            'phone_number' => [
                                'number' => $data['phone'] ?? '',
                                'country' => 'bj' // Assume Benin
                            ]
                        ]
                    ]);

            if ($response->successful()) {
                $token = $response->json('v1.transactions.token'); // Or url
                $url = $response->json('v1.transactions.url'); // Check exact key

                // Fallback if URL not direct
                if (!$url && isset($response['token'])) {
                    $url = "https://checkout.fedapay.com/{$response['token']}";
                }

                return [
                    'provider' => 'fedapay',
                    'url' => $url, // Redirection URL
                    'token' => $token,
                ];
            }

            Log::error('FedaPay Initiate Failed: ' . $response->body());

        } catch (\Exception $e) {
            Log::error("FedaPay Initiate Error: {$e->getMessage()}");
        }

        return ['error' => 'Failed to initiate payment'];
    }

    public function verifyPayment(string $transactionRef): array
    {
        // FedaPay: Verify by ID
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->secretKey,
            ])->get("{$this->baseUrl}/v1/transactions/{$transactionRef}"); // Transaction ID from Provider

            if ($response->successful()) {
                $status = $response->json('v1.transaction.status'); // approved, canceled, declined, pending, etc.

                $internalStatus = match ($status) {
                    'approved' => 'completed',
                    'canceled' => 'failed',
                    'declined' => 'failed',
                    default => 'pending',
                };

                return [
                    'status' => $internalStatus,
                    'amount' => $response->json('v1.transaction.amount'),
                    'transaction_id' => $response->json('v1.transaction.id'),
                    'raw_response' => $response->json(),
                ];
            }
        } catch (\Exception $e) {
            Log::error("FedaPay Verification Error: {$e->getMessage()}");
        }

        return ['status' => 'failed', 'raw_response' => []];
    }

    public function handleWebhook(Request $request): array
    {
        $transactionId = $request->input('entity.id');
        if ($transactionId) {
            return $this->verifyPayment($transactionId);
        }
        return ['status' => 'failed'];
    }
}
