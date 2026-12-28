<?php

namespace App\Services;

use App\Models\NotificationLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;

class NotificationLogService
{
    public function paginateForAdmin(?int $perPage = null, array $filters = []): LengthAwarePaginator
    {
        return $this->adminQuery($filters)
            ->with('user:id,name,email')
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage ?? config('libertas.admin_list_per_page'))
            ->appends($filters);
    }

    public function adminOverview(array $filters): array
    {
        $counts = $this->adminQuery(Arr::only($filters, ['search', 'channel']))
            ->selectRaw('statut_envoi, COUNT(*) as total')
            ->groupBy('statut_envoi')
            ->pluck('total', 'statut_envoi');

        return [
            'failed' => (int) $counts->get('failed', 0),
            'skipped' => (int) $counts->get('skipped', 0),
            'sent' => (int) $counts->only(NotificationLog::SENT_STATUSES)->sum(),
            'total' => (int) $counts->sum(),
        ];
    }

    private function adminQuery(array $filters): Builder
    {
        $query = NotificationLog::query();

        if (filled($filters['channel'] ?? null)) {
            $query->where('canal', $filters['channel']);
        }
        if (filled($filters['status'] ?? null)) {
            $query->deliveryStatusIs($filters['status']);
        }
        if (filled($filters['search'] ?? null)) {
            $pattern = '%'.$filters['search'].'%';
            $query->where(function (Builder $query) use ($pattern): void {
                $query->where('recipient_email', 'like', $pattern)
                    ->orWhere('subject', 'like', $pattern)
                    ->orWhere('data->subject', 'like', $pattern)
                    ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', $pattern)
                        ->orWhere('email', 'like', $pattern));
            });
        }

        return $query;
    }
}
