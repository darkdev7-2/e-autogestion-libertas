<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminNotificationLogIndexRequest;
use App\Models\NotificationLog;
use App\Services\NotificationLogService;
use Illuminate\View\View;

class NotificationLogController extends Controller
{
    public function __construct(private readonly NotificationLogService $notificationLogService) {}

    public function index(AdminNotificationLogIndexRequest $request): View
    {
        $this->authorize('viewAny', NotificationLog::class);

        $filters = $request->validated();

        return view('admin.notifications.index', [
            'logs' => $this->notificationLogService->paginateForAdmin(filters: $filters),
            'overview' => $this->notificationLogService->adminOverview($filters),
            'filters' => $filters,
            'channels' => AdminNotificationLogIndexRequest::CHANNELS,
            'statuses' => AdminNotificationLogIndexRequest::STATUSES,
        ]);
    }
}
