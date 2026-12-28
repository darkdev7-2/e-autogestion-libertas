<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\CommercialAttribution;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CommercialAttributionService
{
    public function activeCommercials(): Builder
    {
        return User::query()->where('role', 'commercial')->where('status', 'active')->whereNotNull('commercial_code');
    }

    public function attributeRegistration(User $client, string $code, bool $fromLink): void
    {
        $commercial = $this->activeCommercials()->where('commercial_code', $code)->lockForUpdate()->first();

        if ($commercial === null) {
            throw ValidationException::withMessages(['commercial_code' => __('commercial.invalid_code')]);
        }

        $this->attribute($client, $commercial, $fromLink ? 'link' : 'code');
    }

    public function attributeDirectRegistration(User $client, User $commercial): void
    {
        $active = $this->activeCommercials()->whereKey($commercial->id)->lockForUpdate()->first(['id']);
        if ($active === null) {
            throw ValidationException::withMessages(['submission' => __('commercial.inactive_commercial')]);
        }

        $this->attribute($client, $active, 'direct');
    }

    private function attribute(User $client, User $commercial, string $source): void
    {
        CommercialAttribution::create([
            'client_id' => $client->id,
            'commercial_id' => $commercial->id,
            'source' => $source,
        ]);
    }

    public function recordActivation(int $clientId): void
    {
        CommercialAttribution::query()->where('client_id', $clientId)->whereNull('activated_at')
            ->whereExists(fn ($query) => $query->from('users')->whereColumn('users.id', 'commercial_attributions.client_id')
                ->where('users.role', 'client')->where(fn ($query) => $query->whereNotNull('users.email_verified_at')
                    ->orWhere(fn ($query) => $query->whereNull('users.email')->whereNotNull('users.phone_verified_at')))->whereNull('users.deleted_at'))
            ->whereExists(fn ($query) => $query->from('vehicles')->whereColumn('vehicles.user_id', 'commercial_attributions.client_id'))
            ->update(['activated_at' => now()]);
    }

    public function correct(User $admin, string $email, ?int $commercialId, string $reason): void
    {
        DB::transaction(function () use ($admin, $email, $commercialId, $reason): void {
            $commercial = $commercialId === null ? null : $this->activeCommercials()->whereKey($commercialId)->lockForUpdate()->first();
            if ($commercialId !== null && $commercial === null) {
                throw ValidationException::withMessages(['commercial_id' => __('commercial.inactive_commercial')]);
            }

            $client = filter_var($email, FILTER_VALIDATE_EMAIL)
                ? User::query()->where('role', 'client')->whereRaw('LOWER(email) = ?', [$email])->lockForUpdate()->first()
                : \App\Support\ClientPhone::find($email);
            if ($client === null) {
                throw ValidationException::withMessages(['client_email' => __('commercial.client_not_found')]);
            }

            $attribution = CommercialAttribution::firstOrNew(['client_id' => $client->id]);
            if ($attribution->commercial_id === $commercialId) {
                return;
            }

            $previous = User::withTrashed()->find($attribution->commercial_id);
            $attribution->fill(['commercial_id' => $commercialId, 'source' => 'admin'])->save();
            $this->recordActivation($client->id);

            ActivityLog::create([
                'user_id' => $admin->id,
                'action' => 'commercial_attribution_updated',
                'subject_type' => User::class,
                'subject_id' => $client->id,
                'description' => __('commercial.correction_history', [
                    'client' => $client->name,
                    'from' => $previous ? "$previous->name ($previous->commercial_code)" : '—',
                    'to' => $commercial ? "$commercial->name ($commercial->commercial_code)" : '—',
                    'reason' => $reason,
                ]),
            ]);
        }, 3);
    }
}
