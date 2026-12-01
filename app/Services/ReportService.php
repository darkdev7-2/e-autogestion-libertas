<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Echeance;
use App\Models\NotificationLog;
use App\Models\Payment;
use App\Models\Reminder;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class ReportService
{
    /**
     * @return array<string, mixed>
     */
    public function adminOverview(string $period = '30d'): array
    {
        $days = $this->resolvePeriodDays($period);
        $start = now()->subDays($days - 1)->startOfDay();
        $end = now()->endOfDay();
        $deadlineEnd = now()->addDays($days)->endOfDay();

        return [
            'period' => $period,
            'period_days' => $days,
            'start' => $start,
            'end' => $end,
            'kpis' => [
                'vehicles' => Vehicle::query()->count(),
                'clients' => User::query()->where('role', 'client')->count(),
                'documents' => Document::query()->count(),
                'pending_reminders' => Reminder::query()->whereIn('status', ['pending', 'queued'])->count(),
                'approved_payments_count' => Payment::query()->where('status', 'approved')->count(),
                'approved_payments_amount' => (float) Payment::query()->where('status', 'approved')->sum('amount'),
                'open_tickets' => Ticket::query()->where('status', '!=', 'closed')->count(),
                'failed_notifications' => NotificationLog::query()->where('data->status', 'failed')->count(),
            ],
            'activity' => [
                'new_clients' => User::query()
                    ->where('role', 'client')
                    ->whereBetween('created_at', [$start, $end])
                    ->count(),
                'new_documents' => Document::query()
                    ->whereBetween('created_at', [$start, $end])
                    ->count(),
                'payments_started' => Payment::query()
                    ->whereBetween('created_at', [$start, $end])
                    ->count(),
                'notifications_sent' => NotificationLog::query()
                    ->where('data->status', 'sent')
                    ->whereBetween('created_at', [$start, $end])
                    ->count(),
            ],
            'upcoming_deadlines' => Echeance::query()
                ->with(['client:id,name,email', 'vehicle:id,immatriculation', 'document:id,title,type'])
                ->where('statut', 'actif')
                ->whereBetween('date_echeance', [now()->startOfDay(), $deadlineEnd])
                ->orderBy('date_echeance')
                ->limit(10)
                ->get(),
            'payment_statuses' => $this->countByStatus(Payment::query()->pluck('status')),
            'ticket_statuses' => $this->countByStatus(Ticket::query()->pluck('status')),
            'recent_failed_notifications' => NotificationLog::query()
                ->with('user:id,name,email')
                ->where('data->status', 'failed')
                ->latest()
                ->limit(5)
                ->get(),
        ];
    }

    private function resolvePeriodDays(string $period): int
    {
        return match ($period) {
            '7d' => 7,
            '90d' => 90,
            default => 30,
        };
    }

    /**
     * @param  Collection<int, string|null>  $statuses
     * @return array<string, int>
     */
    private function countByStatus(Collection $statuses): array
    {
        return $statuses
            ->map(fn (?string $status): string => $status ?: 'unknown')
            ->countBy()
            ->sortKeys()
            ->all();
    }
}
