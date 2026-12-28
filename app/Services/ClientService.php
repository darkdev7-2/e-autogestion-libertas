<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Echeance;
use App\Models\Reminder;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\ClientsImport;
use App\Exports\ClientsTemplateExport;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ClientService
{
    public function __construct(
        private readonly DocumentService $documentService,
        private readonly CommercialAttributionService $commercialAttributions,
    ) {}

    public function paginateForAdminIndex(
        ?string $search,
        ?string $status,
        string $sortField,
        ?int $perPage = null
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
                    if (preg_match('/^\+?[0-9 .()\-]{8,32}$/D', $search)) {
                        $searchQuery->orWhereIn('phone', \App\Support\ClientPhone::variants($search));
                    }
                });
            })
            ->when($status !== null && $status !== '', function (Builder $query) use ($status): void {
                $query->where('status', $status);
            })
            ->orderBy($sortField, 'desc')
            ->orderByDesc('id')
            ->paginate($perPage ?? config('libertas.admin_list_per_page'));
    }

    public function loadForAdminShow(User $client): User
    {
        return $client->load([
            'client',
            'vehicles' => fn ($query) => $query->latest(),
            'documents' => fn ($query) => $query->with('vehicle')->latest(),
            'serviceRequests' => fn ($query) => $query->with('vehicle')->latest(),
            'tickets' => fn ($query) => $query->withCount('messages')->latest(),
            'payments' => fn ($query) => $query->latest(),
        ]);
    }

    /**
     * Crée un client, son profil et envoie l'invitation par email (lien de définition de mot de passe).
     */
    public function create(
        string $name,
        ?string $email,
        string $phone,
        ?string $address,
        ?string $city
    ): User {
        return DB::transaction(function () use ($name, $email, $phone, $address, $city) {
            $client = $this->createAccount($name, $email, $phone, $address, $city);
            if ($client->email !== null) {
                $this->trySendInvitation($client);
            }

            return $client;
        });
    }

    /**
     * @param array{name: string, email: ?string, phone: string, address?: string|null, city?: string|null} $details
     */
    public function createByCommercial(User $commercial, array $details): User
    {
        try {
            return DB::transaction(function () use ($commercial, $details): User {
                $client = $this->createAccount(
                    $details['name'], $details['email'], $details['phone'], $details['address'] ?? null, $details['city'] ?? null,
                );
                $this->commercialAttributions->attributeDirectRegistration($client, $commercial);

                return $client;
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            if ($details['email'] !== null && User::withTrashed()->whereRaw('LOWER(email) = ?', [$details['email']])->exists()) {
                throw ValidationException::withMessages(['email' => __('commercial.duplicate_email')]);
            }

            if (\App\Support\ClientPhone::clients($details['phone'])->withTrashed()->exists()) {
                throw ValidationException::withMessages(['phone' => __('commercial.duplicate_phone')]);
            }
            throw $exception;
        }
    }

    private function createAccount(string $name, ?string $email, string $phone, ?string $address, ?string $city): User
    {
        $client = User::create([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'role' => 'client',
            'status' => 'active',
            'password' => Hash::make(Str::random(16)),
        ]);
        $client->client()->create(['adresse' => $address, 'ville' => $city]);

        return $client;
    }

    public function trySendInvitation(User $client): bool
    {
        try {
            $this->sendInvitation($client);

            return true;
        } catch (\Exception $exception) {
            Log::warning('Impossible d’envoyer l’invitation du client.', ['client_id' => $client->id, 'exception' => $exception::class]);

            return false;
        }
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

            $client->save();

            if ($emailChanged && $client->email !== null) {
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
            if ($client->usesPhoneAccess() && ! in_array($action, ['suspend', 'reactivate'], true)) {
                throw ValidationException::withMessages(['action' => __('commercial.phone_created')]);
            }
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
     * Importe des clients à partir d'un fichier Excel/CSV.
     */
    public function import(UploadedFile $file): int
    {
        $import = new ClientsImport;
        Excel::import($import, $file);

        if ($import->clients === []) {
            throw ValidationException::withMessages(['file' => __('client_import.empty')]);
        }

        $clients = DB::transaction(fn () => array_map(
            fn (array $details) => $this->createAccount(...$details),
            $import->clients,
        ));

        $failedInvitations = 0;
        foreach ($clients as $client) {
            if ($client->email !== null && ! $this->trySendInvitation($client)) {
                $failedInvitations++;
            }
        }

        return $failedInvitations;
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
        $this->sendInvitation($client);

        Log::info("[Audit] ADMIN#{$adminId} a renvoyé l'invitation d'activation au CLIENT#{$client->id}.");

        return $client->refresh();
    }

    private function sendInvitation(User $client): void
    {
        $client->sendPasswordResetNotification(Password::createToken($client));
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
