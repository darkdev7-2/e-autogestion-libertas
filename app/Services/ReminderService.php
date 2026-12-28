<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Echeance;
use App\Models\Reminder;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ReminderService
{
    // Calendrier principal persisté dans Echeance.
    private const REMINDER_OFFSETS = [30, 7, 1, 0];
    // Relances optionnelles planifiées uniquement dans Reminder.
    private const FOLLOW_UP_REMINDER_OFFSETS = [-3];
    private const REMINDER_COLUMNS = [
        'type_rappel_1',
        'type_rappel_2',
        'type_rappel_3',
        'type_rappel_4',
    ];

    public function __construct(private readonly NotificationService $notificationService) {}

    public function paginateForUser(User $user, int $perPage = 12): LengthAwarePaginator
    {
        return $this->queryForUser($user)
            ->with([
                'vehicle:id,user_id,immatriculation',
                'document:id,vehicle_id,title,type,expiry_date',
            ])
            ->orderBy('due_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function summaryForUser(User $user): array
    {
        $baseQuery = $this->queryForUser($user);

        return [
            'total' => (clone $baseQuery)->count(),
            'pending' => (clone $baseQuery)
                ->where('status', 'pending')
                ->count(),
            'due_today' => (clone $baseQuery)
                ->whereDate('due_date', today())
                ->count(),
            'overdue' => (clone $baseQuery)
                ->where('status', 'pending')
                ->whereDate('due_date', '<', today())
                ->count(),
            'next_due_date' => (clone $baseQuery)
                ->whereDate('due_date', '>=', today())
                ->orderBy('due_date')
                ->value('due_date'),
        ];
    }

    public function paginateForAdmin(array $filters = [], ?int $perPage = null): LengthAwarePaginator
    {
        $today = today(config('libertas.timezone_display'));

        return $this->buildAdminQuery($filters, $today->toDateString())
            ->with([
                'vehicle.user:id,name,email',
                'document:id,vehicle_id,title,type,expiry_date',
            ])
            ->orderByRaw("CASE
                WHEN status = 'pending' AND due_date < ? THEN 0
                WHEN status = 'failed' THEN 1
                WHEN status IN ('pending', 'queued') THEN 2
                ELSE 3
            END", [$today->addDay()->toDateString()])
            ->orderByRaw("CASE WHEN status IN ('pending', 'queued') THEN due_date END")
            ->orderByDesc('due_date')
            ->orderByDesc('id')
            ->paginate($perPage ?? config('libertas.admin_list_per_page'))
            ->withQueryString();
    }

    public function adminOverview(array $filters = []): array
    {
        $today = today(config('libertas.timezone_display'))->toDateString();
        $baseQuery = $this->buildAdminQuery(array_intersect_key($filters, ['search' => true, 'type' => true]), $today);
        $pending = (clone $baseQuery)->where('status', 'pending');

        return [
            'overdue' => (clone $pending)->whereDate('due_date', '<', $today)->count(),
            'due_today' => $pending->whereDate('due_date', $today)->count(),
            'failed' => (clone $baseQuery)->where('status', 'failed')->count(),
            'total' => $baseQuery->count(),
        ];
    }

    /**
     * Synchronise l'échéance métier et les rappels techniques pour un document.
     */
    public function scheduleForDocument(Document $document): void
    {
        if (!$document->expiry_date || !$document->vehicle) {
            return;
        }

        $this->syncEcheanceForDocument($document);
        $this->syncPendingReminders($document);
    }

    /**
     * Régénère intégralement l'échéance et les rappels d'un document.
     */
    public function regenerateForDocument(Document $document): void
    {
        $this->cancelPendingForDocument($document);
        $this->scheduleForDocument($document->fresh(['vehicle']));
    }

    /**
     * Annule l'échéance centrale d'un document sans perdre l'historique.
     */
    public function cancelEcheanceForDocument(Document $document): void
    {
        $document->echeance()?->update(['statut' => 'annulé']);
    }

    /**
     * Met à jour ou crée l'échéance centrale liée à un document.
     */
    public function syncEcheanceForDocument(Document $document): Echeance
    {
        /** @var Vehicle $vehicle */
        $vehicle = $document->vehicle;
        $offsets = $this->resolveEcheanceOffsets($document, $vehicle);
        $expiry = Carbon::parse($document->expiry_date);
        $rappelDates = $this->buildReminderDates($expiry, $offsets);

        return Echeance::updateOrCreate(
            ['document_id' => $document->id],
            [
                'vehicle_id' => $document->vehicle_id,
                'client_id' => $document->user_id,
                'date_echeance' => $expiry->toDateString(),
                'type_rappel_1' => $rappelDates['type_rappel_1'],
                'type_rappel_2' => $rappelDates['type_rappel_2'],
                'type_rappel_3' => $rappelDates['type_rappel_3'],
                'type_rappel_4' => $rappelDates['type_rappel_4'],
                'statut' => $this->resolveEcheanceStatus($document, $expiry),
            ]
        );
    }

    /**
     * Planifie les rappels envoyables sans créer de doublons.
     */
    private function syncPendingReminders(Document $document): void
    {
        /** @var Vehicle $vehicle */
        $vehicle = $document->vehicle;
        $offsets = $this->resolveReminderOffsets($document, $vehicle);
        $expiry = Carbon::parse($document->expiry_date);

        foreach ($offsets as $days) {
            $dueDate = $expiry->copy()->subDays($days);

            if (!$dueDate->isFuture() && !$dueDate->isToday()) {
                continue;
            }

            $type = $this->buildType($days);

            $exists = Reminder::where('document_id', $document->id)
                ->where('type', $type)
                ->where('status', 'pending')
                ->exists();

            if ($exists) {
                continue;
            }

            Reminder::create([
                'vehicle_id'  => $document->vehicle_id,
                'document_id' => $document->id,
                'type'        => $type,
                'due_date'    => $dueDate,
                'status'      => 'pending',
            ]);
        }
    }

    /**
     * Annule tous les rappels en attente pour un document.
     */
    public function cancelPendingForDocument(Document $document): void
    {
        Reminder::where('document_id', $document->id)
            ->where('status', 'pending')
            ->delete();
    }

    /**
     * Traite les rappels échus du jour et évite les doublons de traitement.
     */
    public function processDueReminders(): int
    {
        $processed = 0;

        $reminders = Reminder::query()
            ->whereDate('due_date', '<=', today())
            ->where('status', 'pending')
            ->whereHas('vehicle', function ($query) {
                $query->where('statut', 'actif');
            })
            ->with(['vehicle.user', 'document'])
            ->get();

        foreach ($reminders as $reminder) {
            $document = $reminder->document;
            $vehicle = $reminder->vehicle;
            $user = $vehicle?->user;

            if (!$document || !$vehicle) {
                $reminder->delete();

                continue;
            }

            if (!$user || $user->status !== 'active') {
                continue;
            }

            $daysRemaining = $this->resolveDaysRemaining($reminder, $document);

            $sent = $this->notificationService->sendDocumentReminder(
                $user,
                $document,
                $daysRemaining,
                [
                    'reminder_id' => $reminder->id,
                    'vehicle_id' => $vehicle->id,
                    'document_title' => $document->title,
                    'vehicle_registration' => $vehicle->immatriculation,
                ]
            );

            if ($sent) {
                $processed++;
            }
        }

        return $processed;
    }

    /**
     * Met à jour les statuts expirés sans toucher aux documents archivés.
     *
     * @return array{documents:int,echeances:int}
     */
    public function markExpiredRecords(): array
    {
        $documents = Document::query()
            ->whereNotNull('expiry_date')
            ->where('status', '!=', 'archived')
            ->where('status', '!=', 'expired')
            ->whereDate('expiry_date', '<', today())
            ->update(['status' => 'expired']);

        $echeances = Echeance::query()
            ->where('statut', 'actif')
            ->whereDate('date_echeance', '<', today())
            ->update(['statut' => 'expiré']);

        return [
            'documents' => $documents,
            'echeances' => $echeances,
        ];
    }

    /**
     * Détermine les décalages applicables selon le type de document et le véhicule.
     *
     * @return int[]
     */
    private function resolveEcheanceOffsets(Document $document, Vehicle $vehicle): array
    {
        $offsets = config('libertas.reminder_offsets', self::REMINDER_OFFSETS);

        return $this->applyDocumentRules($document, $vehicle, $offsets);
    }

    /**
     * Détermine les rappels techniques, incluant les éventuelles relances post-échéance.
     *
     * @return int[]
     */
    private function resolveReminderOffsets(Document $document, Vehicle $vehicle): array
    {
        $offsets = array_merge(
            config('libertas.reminder_offsets', self::REMINDER_OFFSETS),
            config('libertas.reminder_follow_up_offsets', self::FOLLOW_UP_REMINDER_OFFSETS)
        );

        return $this->applyDocumentRules($document, $vehicle, $offsets);
    }

    /**
     * @param  int[]  $offsets
     * @return int[]
     */
    private function applyDocumentRules(Document $document, Vehicle $vehicle, array $offsets): array
    {
        return match ($document->type) {
            // Vignette : échéances fixes Phase 2 — pas de rappel dynamique pour l'instant
            'vignette' => [],
            // Visite technique : non obligatoire pour moto/tricycle
            'visite_technique' => in_array(strtolower($vehicle->type_vehicule ?? ''), ['moto', 'tricycle'])
                ? []
                : array_values(array_unique($offsets)),
            default => array_values(array_unique($offsets)),
        };
    }

    private function buildType(int $days): string
    {
        if ($days < 0) {
            return 'expiry_overdue_' . abs($days) . 'd';
        }

        if ($days === 0) {
            return 'expiry_today';
        }

        return 'expiry_warning_' . $days . 'd';
    }

    /**
     * @param  int[]  $offsets
     * @return array<string, \Carbon\CarbonInterface|null>
     */
    private function buildReminderDates(Carbon $expiry, array $offsets): array
    {
        $dates = array_fill_keys(self::REMINDER_COLUMNS, null);

        foreach (array_values($offsets) as $index => $days) {
            if (!isset(self::REMINDER_COLUMNS[$index])) {
                break;
            }

            $dates[self::REMINDER_COLUMNS[$index]] = $expiry->copy()->subDays($days);
        }

        return $dates;
    }

    private function resolveEcheanceStatus(Document $document, Carbon $expiry): string
    {
        if ($document->status === 'archived') {
            return 'annulé';
        }

        if ($expiry->isPast()) {
            return 'expiré';
        }

        return 'actif';
    }

    private function resolveDaysRemaining(Reminder $reminder, Document $document): int
    {
        if (!$document->expiry_date) {
            return 0;
        }

        return (int) $reminder->due_date
            ->startOfDay()
            ->diffInDays($document->expiry_date->startOfDay(), false);
    }

    private function queryForUser(User $user): Builder
    {
        $query = Reminder::query();

        if ($user->isBackofficeUser()) {
            return $query;
        }

        if ($user->hasAppRole('partner')) {
            return $query->whereIn('vehicle_id', $user->assignedVehicles->modelKeys());
        }

        return $query->whereHas('vehicle', function (Builder $vehicleQuery) use ($user) {
            $vehicleQuery->where('user_id', $user->id);
        });
    }

    private function buildAdminQuery(array $filters, string $today): Builder
    {
        $query = Reminder::query();
        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->where(function (Builder $reminderQuery) use ($search) {
                $reminderQuery
                    ->where('type', 'like', '%' . $search . '%')
                    ->orWhereHas('vehicle', function (Builder $vehicleQuery) use ($search) {
                        $vehicleQuery
                            ->where('immatriculation', 'like', '%' . $search . '%')
                            ->orWhereHas('user', function (Builder $userQuery) use ($search) {
                                $userQuery
                                    ->where('name', 'like', '%' . $search . '%')
                                    ->orWhere('email', 'like', '%' . $search . '%');
                            });
                    })
                    ->orWhereHas('document', function (Builder $documentQuery) use ($search) {
                        $documentQuery
                            ->where('title', 'like', '%' . $search . '%')
                            ->orWhere('type', 'like', '%' . $search . '%');
                    });
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (!empty($filters['window'])) {
            match ($filters['window']) {
                'overdue' => $query->whereDate('due_date', '<', $today),
                'today' => $query->whereDate('due_date', $today),
                'upcoming' => $query->whereDate('due_date', '>', $today),
                default => null,
            };
        }

        return $query;
    }
}
