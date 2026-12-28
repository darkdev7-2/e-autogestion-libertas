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
use Illuminate\Database\Eloquent\Builder;

class ReportService
{
    /**
     * @return array<string, mixed>
     */
    public function adminOverview(string $period = '30d'): array
    {
        $days = $this->resolvePeriodDays($period);
        $today = CarbonImmutable::today(config('libertas.timezone_display'));
        $start = $today->subDays($days - 1);
        $tomorrow = $today->addDay();
        $deadlineEnd = $today->addDays($days);
        $approvedPayments = Payment::query()->where('status', 'approved')->where('currency', 'XOF')
            ->where(fn (Builder $query) => $query->where('gateway_environment', 'live')->orWhereNull('gateway_environment'));
        $failedNotifications = NotificationLog::query()->deliveryStatusIs('failed');

        return [
            'period' => $period,
            'period_days' => $days,
            'start' => $start,
            'end' => $today,
            'deadline_end' => $deadlineEnd,
            'kpis' => [
                'vehicles' => Vehicle::query()->count(),
                'clients' => User::query()->where('role', 'client')->count(),
                'documents' => Document::query()->count(),
                'pending_reminders' => Reminder::query()->whereIn('status', ['pending', 'queued'])->count(),
                'approved_payments_count' => (clone $approvedPayments)->count(),
                'approved_payments_amount' => (float) $approvedPayments->sum('amount'),
                'open_tickets' => Ticket::query()->where('status', '!=', 'closed')->count(),
                'failed_notifications' => (clone $failedNotifications)->count(),
            ],
            'activity' => [
                'new_clients' => User::query()
                    ->where('role', 'client')
                    ->where('created_at', '>=', $start->utc())->where('created_at', '<', $tomorrow->utc())
                    ->count(),
                'new_documents' => Document::query()
                    ->where('created_at', '>=', $start->utc())->where('created_at', '<', $tomorrow->utc())
                    ->count(),
                'payments_started' => Payment::query()
                    ->where('created_at', '>=', $start->utc())->where('created_at', '<', $tomorrow->utc())
                    ->count(),
                'notifications_sent' => NotificationLog::query()
                    ->where('data->status', 'sent')
                    ->where('created_at', '>=', $start->utc())->where('created_at', '<', $tomorrow->utc())
                    ->count(),
            ],
            'upcoming_deadlines' => Echeance::query()
                ->with(['client:id,name,email', 'vehicle:id,immatriculation', 'document:id,title,type'])
                ->active()
                ->where('date_echeance', '>=', $today->toDateString())
                ->where('date_echeance', '<', $deadlineEnd->addDay()->toDateString())
                ->orderBy('date_echeance')->orderBy('id')
                ->limit(config('libertas.admin_list_per_page'))
                ->get(),
            'payment_statuses' => $this->countByStatus(Payment::query()),
            'ticket_statuses' => $this->countByStatus(Ticket::query()),
            'recent_failed_notifications' => $failedNotifications
                ->with('user:id,name,email')
                ->latest()->orderByDesc('id')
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
     * @return array<string, int>
     */
    private function countByStatus(Builder $query): array
    {
        return $query->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')->orderBy('status')->pluck('total', 'status')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }
}
