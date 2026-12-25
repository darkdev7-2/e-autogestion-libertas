<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ServiceRequestWorkflowController extends Controller
{
    // Payments store a decimal (10, 2) amount. Quotes are whole francs.
    private const MAX_QUOTED_TOTAL = 99_999_999;

    public function mine(Request $request): Response
    {
        $actor = $request->user();
        abort_unless($actor->isActive() && $actor->role === 'client', 403);

        return $this->index('client', ServiceRequest::where('user_id', $actor->id));
    }

    public function adminIndex(Request $request): Response
    {
        $this->requireAdmin($request->user());

        return $this->index('admin', ServiceRequest::query());
    }

    public function brokerIndex(Request $request): Response
    {
        $actor = $request->user();
        $this->requireBroker($actor);

        return $this->index('broker', ServiceRequest::where('broker_id', $actor->id));
    }

    public function assign(Request $request, string $dossier): RedirectResponse
    {
        $actor = $request->user();
        $this->requireAdmin($actor);
        $data = $request->validate(['broker_id' => ['required', 'integer', 'min:1']]);

        DB::transaction(function () use ($actor, $dossier, $data) {
            $record = ServiceRequest::whereKey($dossier)->lockForUpdate()->firstOrFail();
            $broker = $this->activeBrokers()->whereKey($data['broker_id'])->lockForUpdate()->first();

            if (! $broker) {
                throw ValidationException::withMessages(['broker_id' => 'Choisissez un courtier actif.']);
            }

            if ((int) $record->broker_id !== $broker->id) {
                $previousBroker = $record->broker_id;
                $record->forceFill(['broker_id' => $broker->id])->save();

                AuditLog::logAction($actor->id, 'service_request.assigned', 'service_request', $record->id, [
                    'previous_broker_id' => $previousBroker,
                    'broker_id' => $broker->id,
                ]);
            }
        });

        return to_route('dossiers.admin');
    }

    public function validateQuote(Request $request, string $dossier): RedirectResponse
    {
        $actor = $request->user();
        $this->requireAdmin($actor);

        DB::transaction(function () use ($actor, $dossier, $request) {
            $record = ServiceRequest::whereKey($dossier)->lockForUpdate()->firstOrFail();
            $pricing = $this->pricing($record->type);

            if ($pricing === null) {
                throw ValidationException::withMessages(['external_amount' => 'Aucun tarif n’est défini pour cette démarche.']);
            }

            $maxExternalAmount = self::MAX_QUOTED_TOTAL - $pricing['fee'];
            $data = $request->validate(
                ['external_amount' => ['required', 'integer', 'min:0', "max:{$maxExternalAmount}"]],
                [],
                ['external_amount' => 'montant externe'],
            );

            $externalAmount = (int) $data['external_amount'];
            if ($record->quote_validated_at !== null && $record->quoted_service_fee === $pricing['fee']
                && $record->quoted_external_amount === $externalAmount) {
                return;
            }

            $record->forceFill([
                'quoted_service_fee' => $pricing['fee'],
                'quoted_external_amount' => $externalAmount,
                'quote_validated_at' => now(),
                'quote_validated_by' => $actor->id,
            ])->save();

            AuditLog::logAction($actor->id, 'service_request.quote_validated', 'service_request', $record->id, [
                'service_fee' => $pricing['fee'],
                'external_amount' => $externalAmount,
            ]);
        });

        return to_route('dossiers.admin');
    }

    public function updateStatus(Request $request, string $dossier): RedirectResponse
    {
        $actor = $request->user();
        $this->requireBroker($actor);

        DB::transaction(function () use ($actor, $request, $dossier) {
            $record = ServiceRequest::where('broker_id', $actor->id)
                ->whereKey($dossier)->lockForUpdate()->firstOrFail();
            $data = $request->validate([
                'status' => ['required', 'string', Rule::in([$record->status, ...$record->availableBrokerStatuses()])],
            ], [
                'status.in' => 'Ce changement de statut n’est pas disponible pour cette demande.',
            ]);

            if ($data['status'] !== $record->status) {
                $previousStatus = $record->status;
                $record->forceFill(['status' => $data['status']])->save();

                AuditLog::logAction($actor->id, 'service_request.status_changed', 'service_request', $record->id, [
                    'previous_status' => $previousStatus,
                    'status' => $record->status,
                ]);
            }
        });

        return to_route('dossiers.broker');
    }

    private function index(string $mode, Builder $query): Response
    {
        $dossiers = $query->with(['vehicle:id,client_id,brand,model,registration_number', 'vehicle.client:id,user_id'])
            ->orderByDesc('id')
            ->paginate(20)
            ->through(fn (ServiceRequest $dossier) => $this->serializeDossier($dossier, $mode));

        return Inertia::render('Dossiers/Index', [
            'mode' => $mode,
            'dossiers' => $dossiers,
            'brokers' => $mode === 'admin' ? $this->activeBrokers()->orderBy('name')->get(['id', 'name']) : [],
        ]);
    }

    private function serializeDossier(ServiceRequest $dossier, string $mode): array
    {
        $vehicle = $dossier->vehicle;
        $pricing = $this->pricing($dossier->type);
        $data = [
            'id' => $dossier->id,
            'label' => $pricing['label'] ?? 'Demande de service',
            'status' => $dossier->status,
            'description' => $dossier->description,
            'vehicle' => $vehicle?->client && (int) $vehicle->client->user_id === (int) $dossier->user_id
                ? ['brand' => $vehicle->brand, 'model' => $vehicle->model, 'registration' => $vehicle->registration_number]
                : null,
        ];

        if ($mode === 'broker') {
            return $data + ['availableStatuses' => $dossier->availableBrokerStatuses()];
        }

        $data['quote'] = $dossier->quote_validated_at ? [
            'fee' => $dossier->quoted_service_fee,
            'externalAmount' => $dossier->quoted_external_amount,
            'externalLabel' => $pricing['additionalCost'] ?? 'Montant externe',
            'total' => $dossier->quoted_service_fee + $dossier->quoted_external_amount,
        ] : null;

        if ($mode === 'admin') {
            $data['brokerId'] = $dossier->broker_id;
            $data['pricing'] = $pricing === null ? null : [
                ...$pricing,
                'maxExternalAmount' => self::MAX_QUOTED_TOTAL - $pricing['fee'],
            ];
        }

        return $data;
    }

    private function pricing(string $type): ?array
    {
        $key = match ($type) {
            'insurance', 'insurance_renewal' => 'insurance_renewal',
            'tvm' => 'tvm',
            'inspection', 'inspection_appointment' => 'inspection_appointment',
            'inspection_transport' => 'inspection_transport',
            default => null,
        };

        return $key !== null ? config("service_fees.{$key}") : null;
    }

    private function activeBrokers(): Builder
    {
        return User::where('role', 'broker')->where('status', 'active');
    }

    private function requireAdmin(User $user): void
    {
        abort_unless($user->isActive() && $user->isAdmin(), 403);
    }

    private function requireBroker(User $user): void
    {
        abort_unless($user->isActive() && $user->role === 'broker', 403);
    }
}
