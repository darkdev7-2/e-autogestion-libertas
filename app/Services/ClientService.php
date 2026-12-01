<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Echeance;
use App\Models\Reminder;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\ClientsImport;
use App\Exports\ClientsTemplateExport;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ClientService
{
    public function __construct(private readonly DocumentService $documentService) {}

    public function paginateForAdminIndex(
        ?string $search,
        ?string $status,
        string $sortField,
        int $perPage = 15
    ): LengthAwarePaginator {
        return User::query()
            ->where('role', 'client')
            ->withCount('vehicles')
            ->when($search !== null && $search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $searchQuery) use ($search): void {
                    $searchQuery
                        ->where('name', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%')
                        ->orWhere('phone', 'like', '%' . $search . '%');
                });
            })
            ->when($status !== null && $status !== '', function (Builder $query) use ($status): void {
                $query->where('status', $status);
            })
            ->orderBy($sortField, 'desc')
            ->paginate($perPage);
    }

    public function loadForAdminShow(User $client): User
    {
        return $client
            ->load([
                'client',
                'notificationPreference',
                'vehicles' => fn ($query) => $query->latest(),
                'documents' => fn ($query) => $query->with('vehicle')->latest(),
                'tickets' => fn ($query) => $query->withCount('messages')->latest(),
                'payments' => fn ($query) => $query
                    ->with(['reminder.vehicle', 'reminder.document'])
                    ->latest(),
            ])
            ->loadCount(['vehicles', 'documents', 'tickets', 'payments']);
    }

    /**
     * Crée un client, son profil et envoie l'invitation par email (lien de définition de mot de passe).
     */
    public function create(
        string $name,
        string $email,
        string $phone,
        ?string $address,
        ?string $city
    ): User {
        return DB::transaction(function () use ($name, $email, $phone, $address, $city) {
            $user = User::create([
                'name'     => $name,
                'email'    => $email,
                'phone'    => $phone,
                'role'     => 'client',
                'status'   => 'active',
                'password' => Hash::make(Str::random(16)),
            ]);

            $user->syncAppRole('client');

            $user->client()->create([
                'adresse' => $address,
                'ville'   => $city,
            ]);

            try {
                // Flux invitation : le client définit lui-même son mot de passe via le lien
                $token = Password::createToken($user);
                $user->sendPasswordResetNotification($token);
            } catch (\Exception $e) {
                Log::error("[Import] Échec de l'envoi de l'invitation pour {$email}. Erreur : " . $e->getMessage());
            }

            return $user;
        });
    }

    /**
     * Met à jour le profil d'un client. Renvoie une vérification email si l'adresse change.
     *
     * @param array<string, mixed> $data
     */
    public function update(User $client, array $data, int $adminId): User
    {
        return DB::transaction(function () use ($client, $data, $adminId) {
            $emailChanged = $client->email !== $data['email'];
            $statusChanged = $client->status !== $data['status'];

            $client->fill([
                'name'   => $data['name'],
                'email'  => $data['email'],
                'phone'  => $data['phone'],
            ]);

            if ($emailChanged) {
                $client->email_verified_at = null;
            }

            $client->save();

            if ($emailChanged) {
                $client->sendEmailVerificationNotification();
            }

            $client->client()->updateOrCreate(
                ['user_id' => $client->id],
                ['adresse' => $data['address'] ?? null, 'ville' => $data['city'] ?? null]
            );

            if ($statusChanged) {
                $this->setClientStatus($client, (string) $data['status'], $adminId);
            }

            Log::info("[Audit] ADMIN#{$adminId} a mis à jour le CLIENT#{$client->id}.");

            return $client;
        });
    }

    public function applyLifecycleAction(User $client, string $action, int $adminId): User
    {
        return DB::transaction(function () use ($client, $action, $adminId): User {
            return match ($action) {
                'verify' => $this->markClientVerified($client, $adminId),
                'resend_verification' => $this->resendVerificationLink($client, $adminId),
                'resend_invitation' => $this->resendInvitationLink($client, $adminId),
                'suspend' => $this->setClientStatus($client, 'inactive', $adminId),
                'reactivate' => $this->setClientStatus($client, 'active', $adminId),
                default => throw new \InvalidArgumentException("Unsupported client lifecycle action [{$action}]"),
            };
        });
    }

    /**
     * Archive le client (soft delete) et archive tous ses véhicules.
     */
    public function archive(User $client): void
    {
        DB::transaction(function () use ($client) {
            $client->vehicles()->update(['statut' => 'archive']);
            $client->delete();
        });
    }

    /**
     * Importe des clients à partir d'un fichier Excel/CSV.
     */
    public function import(UploadedFile $file): void
    {
        Excel::import(new ClientsImport($this), $file);
    }

    /**
     * Génère et télécharge le modèle Excel d'importation.
     */
    public function downloadTemplate(): \Symfony\Component\HttpFoundation\BinaryFileResponse|\Illuminate\Http\Response
    {
        return Excel::download(new ClientsTemplateExport, 'modele_import_clients.xlsx');
    }

    private function markClientVerified(User $client, int $adminId): User
    {
        if (! $client->hasVerifiedEmail()) {
            $client->markEmailAsVerified();
        }

        Log::info("[Audit] ADMIN#{$adminId} a validé le CLIENT#{$client->id}.");

        return $client->refresh();
    }

    private function resendVerificationLink(User $client, int $adminId): User
    {
        if (! $client->hasVerifiedEmail()) {
            $client->sendEmailVerificationNotification();
        }

        Log::info("[Audit] ADMIN#{$adminId} a renvoyé le lien de vérification au CLIENT#{$client->id}.");

        return $client->refresh();
    }

    private function resendInvitationLink(User $client, int $adminId): User
    {
        $token = Password::createToken($client);
        $client->sendPasswordResetNotification($token);

        Log::info("[Audit] ADMIN#{$adminId} a renvoyé l'invitation d'activation au CLIENT#{$client->id}.");

        return $client->refresh();
    }

    private function setClientStatus(User $client, string $status, int $adminId): User
    {
        if ($client->status === $status) {
            return $client->refresh();
        }

        $client->forceFill([
            'status' => $status,
        ])->save();

        if ($status === 'inactive') {
            $this->suspendClientSchedules($client);
        } else {
            $this->restoreClientSchedules($client);
        }

        Log::info("[Audit] ADMIN#{$adminId} a défini le statut {$status} pour le CLIENT#{$client->id}.");

        return $client->refresh();
    }

    private function suspendClientSchedules(User $client): void
    {
        Echeance::query()
            ->where('client_id', $client->id)
            ->where('statut', '!=', 'annulé')
            ->update(['statut' => 'annulé']);

        Reminder::query()
            ->where('status', 'pending')
            ->whereHas('document', function (Builder $query) use ($client): void {
                $query->where('user_id', $client->id);
            })
            ->delete();
    }

    private function restoreClientSchedules(User $client): void
    {
        $documents = $client->documents()
            ->where('status', '!=', 'archived')
            ->whereNotNull('expiry_date')
            ->whereHas('vehicle', function (Builder $query): void {
                $query->where('statut', 'actif');
            })
            ->with('vehicle')
            ->get();

        $documents->each(function (Document $document): void {
            $this->documentService->regenerateSchedule($document);
        });
    }
}
