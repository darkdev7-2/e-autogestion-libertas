<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NotificationLog;
use App\Services\NotificationLogService;
use Illuminate\View\View;

class NotificationLogController extends Controller
{
    public function __construct(private readonly NotificationLogService $notificationLogService) {}

    public function index(): View
    {
        $this->authorize('viewAny', NotificationLog::class);

        $logs = $this->notificationLogService->paginateForAdmin();

        return view('admin.notifications.index', compact('logs'));
    }
}
