<?php

namespace App\Services;

use App\Models\NotificationLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class NotificationLogService
{
    public function paginateForAdmin(int $perPage = 20): LengthAwarePaginator
    {
        return NotificationLog::query()
            ->with(['user', 'document:id,type'])
            ->latest()
            ->paginate($perPage);
    }
}
