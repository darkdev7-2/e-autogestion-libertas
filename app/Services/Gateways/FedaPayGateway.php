<?php

namespace App\Services\Gateways;

use App\Models\Payment;
use App\Models\ServiceRequest;
use FedaPay\WebhookSignature;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class FedaPayGateway
{
    public function __construct(private readonly FedaPayConfiguration $configuration) {}

    public function createTransaction(Payment $payment): string
    {
        $user = $payment->user;
        $guest = $payment->payable instanceof ServiceRequest ? $payment->payable->publicServiceRequest : null;
        $name = trim((string) ($user?->name ?? $guest?->full_name ?? ''));
        $names = explode(' ', $name, 2);
        $phone = preg_replace('/\D/', '', (string) ($user?->phone ?? $guest?->phone ?? ''));
        if (str_starts_with($phone, '229') && in_array(strlen($phone), [11, 13], true)) {
            $phone = substr($phone, 3);
        }

        $customer = array_filter([
            'firstname' => $names[0],
            'lastname' => $names[1] ?? null,
            'email' => $user?->email ?? $guest?->email,
            'phone_number' => $phone === '' ? null : ['number' => $phone, 'country' => 'BJ'],
        ]);
        $payload = [
            'description' => $payment->description,
            'amount' => (int) $payment->amount,
            'currency' => ['iso' => $payment->currency],
            'callback_url' => url()->query($payment->callback_url, ['payment_reference' => $payment->reference]),
            'merchant_reference' => $payment->reference,
            'custom_metadata' => ['payment_reference' => $payment->reference],
        ];
        if ($customer !== []) {
            $payload['customer'] = $customer;
        }
        if (in_array($payment->payment_method, ['mtn_open', 'moov'], true)) {
            $payload['mode'] = $payment->payment_method;
        }

        $data = $this->request($payment->gateway_environment, 'POST', 'transactions', $payload);
        $transaction = $this->resource($data, 'transaction');
        $id = (string) ($transaction['id'] ?? '');
        if (! ctype_digit($id)) {
            throw new RuntimeException('Identifiant de transaction FedaPay absent.');
        }

        return $id;
    }

    public function checkoutUrl(Payment $payment): string
    {
        $id = $this->transactionId($payment->gateway_transaction_id);
        $data = $this->request($payment->gateway_environment, 'POST', "transactions/{$id}/token");
        $url = $data['url'] ?? null;
        $host = is_string($url) ? (string) parse_url($url, PHP_URL_HOST) : '';
        if (! is_string($url) || parse_url($url, PHP_URL_SCHEME) !== 'https' || ! str_ends_with(strtolower($host), '.fedapay.com')) {
            throw new RuntimeException('Lien de paiement FedaPay indisponible.');
        }

        return $url;
    }

    public function verify(Payment $payment): array
    {
        $id = $this->transactionId($payment->gateway_transaction_id);
        $data = $this->request($payment->gateway_environment, 'GET', "transactions/{$id}", ['include' => 'currency']);
        $transaction = $this->resource($data, 'transaction');
        if ((string) ($transaction['id'] ?? '') !== $id) {
            throw new RuntimeException('Identifiant de transaction FedaPay inattendu.');
        }

        $providerStatus = $transaction['status'] ?? null;
        $mode = is_string($transaction['mode'] ?? null) ? strtolower(trim($transaction['mode'])) : '';

        return [
            'status' => match ($providerStatus) {
                'approved', 'transferred', 'approved_partially_refunded', 'transferred_partially_refunded' => 'approved',
                'refunded' => 'refunded',
                'canceled', 'cancelled' => 'cancelled',
                'declined', 'expired' => 'failed',
                default => 'pending',
            },
            'provider_status' => $providerStatus,
            'payment_method' => preg_match('/\A[a-z0-9][a-z0-9_-]{0,63}\z/', $mode) === 1 ? $mode : null,
            'amount' => $transaction['amount'] ?? null,
            'currency' => $this->currency($payment, $transaction, $data),
            'reference' => $transaction['custom_metadata']['payment_reference'] ?? $transaction['merchant_reference'] ?? null,
            'legacy_payment_id' => $transaction['custom_metadata']['payment_id'] ?? null,
        ];
    }

    public function signedEvent(string $rawPayload, #[\SensitiveParameter] string $signature, string $environment): array
    {
        $secret = $this->configuration->credentials($environment)['webhook_secret'];
        if ($secret === '') {
            throw new RuntimeException('Secret webhook FedaPay indisponible.');
        }

        try {
            WebhookSignature::verifyHeader($rawPayload, $signature, $secret, 300);
            $event = json_decode($rawPayload, true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($event)) {
                throw new InvalidArgumentException;
            }

            return $event;
        } catch (\Exception) {
            throw new InvalidArgumentException('Notification FedaPay invalide.');
        }
    }

    public function testConnection(string $environment): void
    {
        $this->request($environment, 'GET', 'transactions/search');
    }

    public function refund(Payment $payment): void
    {
        throw new RuntimeException('Remboursements à effectuer depuis le tableau de bord FedaPay.');
    }

    private function transactionId(?string $id): string
    {
        if ($id === null || ! ctype_digit($id)) {
            throw new RuntimeException('Identifiant de transaction FedaPay invalide.');
        }

        return $id;
    }

    private function currency(Payment $payment, array $transaction, array $data): ?string
    {
        $currency = $transaction['currency'] ?? null;
        if (is_array($currency) && ($iso = $this->currencyIso($currency)) !== null) {
            return $iso;
        }

        $id = (string) ($transaction['currency_id'] ?? '');
        if (! ctype_digit($id)) {
            return null;
        }

        $included = $data['v1/currency'] ?? $data['currencies'] ?? [];
        if (($iso = $this->currencyFromResources($included, $id)) !== null) {
            return $iso;
        }

        $resource = $this->resource($this->request($payment->gateway_environment, 'GET', "currencies/{$id}"), 'currency');

        return $this->currencyFromResources($resource, $id);
    }

    private function currencyFromResources(array $items, string $id): ?string
    {
        foreach (array_is_list($items) ? $items : [$items] as $item) {
            if (is_array($item) && (string) ($item['id'] ?? '') === $id) {
                return $this->currencyIso($item);
            }
        }

        return null;
    }

    private function currencyIso(array $currency): ?string
    {
        $iso = $currency['iso'] ?? $currency['name'] ?? null;
        if (is_string($iso) && preg_match('/^[A-Z]{3}$/D', $iso)) {
            return $iso;
        }

        return (string) ($currency['code'] ?? '') === '952' ? 'XOF' : null;
    }

    private function resource(array $data, string $name): array
    {
        $resource = $data['v1/'.$name] ?? $data[$name] ?? $data;

        return is_array($resource) ? $resource : [];
    }

    private function request(string $environment, string $method, string $path, array $data = []): array
    {
        $secret = $this->configuration->credentials($environment)['secret_key'];
        if ($secret === '') {
            throw new RuntimeException('Clé secrète FedaPay indisponible.');
        }

        $base = match ($environment) {
            'sandbox' => 'https://sandbox-api.fedapay.com/v1',
            'live' => 'https://api.fedapay.com/v1',
            default => throw new RuntimeException('Environnement FedaPay invalide.'),
        };
        try {
            $request = Http::withToken($secret)->acceptJson()->asJson()->withoutRedirecting()->connectTimeout(4)->timeout(12);
            $response = $method === 'GET' ? $request->get("{$base}/{$path}", $data) : $request->post("{$base}/{$path}", $data);
        } catch (ConnectionException) {
            throw new RuntimeException('Connexion à FedaPay indisponible.');
        }

        $body = $response->json();
        if (! $response->successful() || ! is_array($body)) {
            throw new RuntimeException('Réponse FedaPay inattendue (HTTP '.$response->status().').');
        }

        return $body;
    }
}
