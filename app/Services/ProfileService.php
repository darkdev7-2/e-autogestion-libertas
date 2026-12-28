<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProfileService
{
    public function __construct(private readonly VehicleService $vehicleService) {}

    /**
     * @param array<string, mixed> $validated
     */
    public function update(User $user, array $validated): User
    {
        return DB::transaction(function () use ($user, $validated): User {
            $user->fill($validated);

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            $user->save();

            if ($user->hasAppRole('client')) {
                $user->client()->updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'adresse' => $validated['address'] ?? null,
                        'ville' => $validated['city'] ?? null,
                    ]
                );
            }

            Log::info("[Action Log] USER#{$user->id} updated profile information.");

            return $user;
        });
    }

    public function delete(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $this->vehicleService->deleteOwnedBy($user);
            $user->delete();
        }, 3);
    }
}
