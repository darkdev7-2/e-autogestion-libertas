<?php

namespace App\Services\Payment;

use InvalidArgumentException;

class PaymentService
{
    public function driver(string $provider): PaymentProviderInterface
    {
        return match ($provider) {
            'fedapay' => new FedapayProvider(),
            default => throw new InvalidArgumentException("Payment provider [{$provider}] not supported."),
        };
    }

    // Add specific high-level methods if needed, or let controller call driver() directly.
    // For simplicity, we can let controller call driver().
}
