<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

final class ClientPhone
{
    public static function normalize(string $phone): string
    {
        $phone = trim($phone);
        return (str_starts_with($phone, '+') ? '+' : '').preg_replace('/\D+/', '', $phone);
    }

    public static function key(string $phone): string
    {
        $digits = ltrim(self::normalize($phone), '+');
        if (preg_match('/^(?:229)?(?:01)?([0-9]{8})$/D', $digits, $match)) {
            return '22901'.$match[1];
        }

        return $digits;
    }

    public static function variants(string $phone): array
    {
        $key = self::key($phone);
        $numbers = [$key];
        if (strlen($key) === 13 && str_starts_with($key, '22901')) {
            $numbers = [$key, substr($key, 3), substr($key, 5), '229'.substr($key, 5)];
        }

        return [...$numbers, ...array_map(fn ($number) => '+'.$number, $numbers)];
    }

    public static function clients(string $phone): Builder
    {
        return User::query()->where('role', 'client')->where(function (Builder $query) use ($phone): void {
            $query->where('client_phone_key', self::key($phone))->orWhereIn('phone', self::variants($phone));
        });
    }

    public static function find(string $phone): ?User
    {
        $matches = self::clients($phone)->limit(2)->get();
        return $matches->count() === 1 ? $matches->first() : null;
    }

    public static function reserve(User $client): void
    {
        if (! filled($client->phone)) {
            $client->client_phone_key = null;
            return;
        }

        $key = self::key($client->phone);
        if (! preg_match('/^[1-9][0-9]{7,14}$/D', $key)) {
            throw ValidationException::withMessages(['phone' => __('client_phone.invalid_phone')]);
        }
        if (self::clients($client->phone)->withTrashed()->whereKeyNot($client->getKey())->exists()) {
            throw ValidationException::withMessages(['phone' => __('commercial.duplicate_phone')]);
        }
        $client->client_phone_key = $key;
    }
}
