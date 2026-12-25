<?php

namespace App\Http\Controllers;

use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class RenewalController extends Controller
{
    private const DOCUMENTS = [
        'insurance' => ['date' => 'insurance_expiry', 'label' => 'Assurance', 'service' => 'insurance_renewal'],
        'tvm' => ['date' => 'tvm_due_at', 'label' => 'TVM', 'service' => 'tvm'],
        'inspection' => ['date' => 'inspection_due_at', 'label' => 'Visite technique', 'service' => 'inspection_appointment'],
    ];

    public function index(Request $request): Response
    {
        $user = $this->activeUser($request);
        $today = now('Africa/Porto-Novo')->toDateString();
        $vehicles = $user->vehicles()->orderBy('vehicles.id')->get();
        $requests = $user->serviceRequests()
            ->whereIn('vehicle_id', $vehicles->modelKeys())
            ->whereNotNull('renewal_expires_on')
            ->get(['vehicle_id', 'type', 'renewal_expires_on', 'status'])
            ->keyBy(fn (ServiceRequest $serviceRequest) => $this->noticeKey(
                $serviceRequest->vehicle_id,
                $serviceRequest->type,
                $serviceRequest->renewal_expires_on,
            ));

        $notices = [];

        foreach ($vehicles as $vehicle) {
            foreach (array_keys(self::DOCUMENTS) as $type) {
                $notice = $this->notice($vehicle, $type, $today);

                if ($notice === null) {
                    continue;
                }

                $existing = $requests->get($this->noticeKey($vehicle->id, $type, $notice['expiredOn']));
                $notices[] = $notice + ['requestStatus' => $existing?->status];
            }
        }

        return Inertia::render('Notifications/Index', [
            'notices' => collect($notices)->sortBy('expiredOn')->values(),
        ]);
    }

    public function create(Request $request, string $vehicle, string $type, string $expiry): Response
    {
        $user = $this->activeUser($request);
        $ownedVehicle = $user->vehicles()->findOrFail($vehicle);
        $notice = $this->requestedNotice($ownedVehicle, $type, $expiry);
        $service = config('service_fees.'.self::DOCUMENTS[$type]['service']);
        $status = $user->serviceRequests()->where($this->reference($ownedVehicle, $type, $expiry))->value('status');

        return Inertia::render('Renewals/Create', [
            'renewal' => $notice + [
                'service' => $service['label'],
                'fee' => $service['fee'],
                'additionalCost' => $service['additionalCost'],
                'requestStatus' => $status,
            ],
        ]);
    }

    public function store(Request $request, string $vehicle, string $type, string $expiry): RedirectResponse
    {
        $user = $this->activeUser($request);

        DB::transaction(function () use ($user, $vehicle, $type, $expiry) {
            $ownedVehicle = $user->vehicles()->lockForUpdate()->findOrFail($vehicle);
            $notice = $this->requestedNotice($ownedVehicle, $type, $expiry);
            $service = config('service_fees.'.self::DOCUMENTS[$type]['service']);

            $renewal = ServiceRequest::unguarded(fn () => ServiceRequest::query()->firstOrCreate(
                $this->reference($ownedVehicle, $type, $expiry),
                [
                    'user_id' => $user->id,
                    'status' => 'pending',
                    'description' => "{$service['label']} pour {$notice['registrationNumber']}, échéance du {$notice['expiredOn']}.",
                ],
            ));

            abort_unless((int) $renewal->user_id === $user->id, 409);
        });

        return to_route('renewals.create', ['vehicle' => $vehicle, 'type' => $type, 'expiry' => $expiry]);
    }

    private function activeUser(Request $request): User
    {
        $user = $request->user();

        abort_unless($user->isActive() && $user->role === 'client', 403);

        return $user;
    }

    private function notice(Vehicle $vehicle, string $type, string $today): ?array
    {
        $document = self::DOCUMENTS[$type] ?? null;

        if ($document === null) {
            return null;
        }

        $expiry = $vehicle->getAttribute($document['date'])?->toDateString();

        if ($expiry === null || $expiry >= $today) {
            return null;
        }

        return [
            'vehicleId' => $vehicle->id,
            'vehicleName' => trim($vehicle->brand.' '.$vehicle->model),
            'registrationNumber' => $vehicle->registration_number,
            'type' => $type,
            'document' => $document['label'],
            'expiredOn' => $expiry,
        ];
    }

    private function requestedNotice(Vehicle $vehicle, string $type, string $expiry): array
    {
        $notice = $this->notice($vehicle, $type, now('Africa/Porto-Novo')->toDateString());

        abort_unless(($notice['expiredOn'] ?? null) === $expiry, 404);

        return $notice;
    }

    private function reference(Vehicle $vehicle, string $type, string $expiry): array
    {
        return ['vehicle_id' => $vehicle->id, 'type' => $type, 'renewal_expires_on' => $expiry];
    }

    private function noticeKey(int $vehicle, string $type, string $expiry): string
    {
        return "{$vehicle}:{$type}:{$expiry}";
    }
}
