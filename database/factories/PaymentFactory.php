<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\Reminder;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        $transactionRef = 'PAY-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(6));

        return [
            'user_id' => User::factory(),
            'reminder_id' => null,
            'payable_type' => fn (array $attributes): string => ($attributes['reminder_id'] ?? null) !== null
                ? Reminder::class
                : User::class,
            'payable_id' => fn (array $attributes): int => (int) (($attributes['reminder_id'] ?? null) ?: $attributes['user_id']),
            'provider' => 'fedapay',
            'reference' => $transactionRef,
            'amount' => fake()->randomFloat(2, 1000, 50000),
            'currency' => 'XOF',
            'status' => 'pending',
            'channel' => fake()->randomElement(['card', 'momo', 'ussd']),
            'gateway' => 'fedapay',
            'gateway_transaction_id' => 'txn-' . Str::lower(Str::random(16)),
            'transaction_ref' => $transactionRef,
            'description' => fake()->sentence(3),
            'metadata' => null,
            'paid_at' => null,
            'refunded_at' => null,
            'callback_url' => 'https://example.com/callback',
            'cancel_url' => 'https://example.com/cancel',
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (): array => [
            'status' => 'approved',
            'paid_at' => now(),
        ]);
    }
}
