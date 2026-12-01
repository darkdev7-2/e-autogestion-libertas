<?php

namespace App\Services;

use App\Mail\WeeklyAdminReport;
use App\Models\Document;
use App\Models\NotificationLog;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class WeeklyAdminReportService
{
    /**
     * @return array{
     *     queued:int,
     *     failed:int,
     *     admins:int,
     *     stats:array{
     *         new_clients:int,
     *         new_vehicles:int,
     *         open_tickets:int,
     *         expiring_docs_count:int,
     *         expiring_docs:\Illuminate\Support\Collection<int, array{title:string,vehicle:string,date:string}>
     *     }
     * }
     */
    public function send(): array
    {
        $stats = $this->buildStats();
        $admins = User::query()
            ->where('role', 'admin')
            ->get(['id', 'email']);

        $queued = 0;
        $failed = 0;

        foreach ($admins as $admin) {
            try {
                Mail::to($admin)->queue(new WeeklyAdminReport($stats));

                NotificationLog::create(NotificationLog::compatiblePayload([
                    'client_id' => $admin->id,
                    'type_notification' => 'admin_report',
                    'recipient_email' => $admin->email,
                    'subject' => 'Rapport hebdomadaire',
                    'canal' => 'email',
                    'statut_envoi' => 'queued',
                    'date_programmation' => now(),
                    'data' => [
                        'status' => 'queued',
                        'channel' => 'email',
                        'week_start' => $stats['window']['start'],
                        'week_end' => $stats['window']['end'],
                    ],
                ]));

                $queued++;
            } catch (\Throwable $exception) {
                $failed++;

                Log::error('WeeklyAdminReportService::send failed.', [
                    'admin_id' => $admin->id,
                    'email' => $admin->email,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return [
            'queued' => $queued,
            'failed' => $failed,
            'admins' => $admins->count(),
            'stats' => [
                'new_clients' => $stats['new_clients'],
                'new_vehicles' => $stats['new_vehicles'],
                'open_tickets' => $stats['open_tickets'],
                'expiring_docs_count' => $stats['expiring_docs_count'],
                'expiring_docs' => $stats['expiring_docs'],
            ],
        ];
    }

    /**
     * @return array{
     *     new_clients:int,
     *     new_vehicles:int,
     *     open_tickets:int,
     *     expiring_docs_count:int,
     *     expiring_docs:\Illuminate\Support\Collection<int, array{title:string,vehicle:string,date:string}>,
     *     window:array{start:string,end:string}
     * }
     */
    public function buildStats(): array
    {
        $lastWeekStart = CarbonImmutable::now()->subWeek()->startOfWeek();
        $lastWeekEnd = CarbonImmutable::now()->subWeek()->endOfWeek();
        $nextWeekEnd = CarbonImmutable::now()->addWeek()->endOfDay();

        return [
            'new_clients' => User::query()
                ->where('role', 'client')
                ->whereBetween('created_at', [$lastWeekStart, $lastWeekEnd])
                ->count(),
            'new_vehicles' => Vehicle::query()
                ->whereBetween('created_at', [$lastWeekStart, $lastWeekEnd])
                ->count(),
            'open_tickets' => Ticket::query()
                ->where('status', 'open')
                ->count(),
            'expiring_docs_count' => Document::query()
                ->whereBetween('expiry_date', [now(), $nextWeekEnd])
                ->count(),
            'expiring_docs' => Document::query()
                ->with('vehicle')
                ->whereBetween('expiry_date', [now(), $nextWeekEnd])
                ->get()
                ->map(function (Document $document): array {
                    return [
                        'title' => (string) $document->title,
                        'vehicle' => (string) ($document->vehicle?->immatriculation ?? 'N/A'),
                        'date' => filled($document->expiry_date)
                            ? Carbon::parse((string) $document->expiry_date)->format('d/m/Y')
                            : 'N/A',
                    ];
                }),
            'window' => [
                'start' => $lastWeekStart->toDateString(),
                'end' => $lastWeekEnd->toDateString(),
            ],
        ];
    }
}
