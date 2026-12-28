<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminReminderIndexRequest;
use App\Models\Reminder;
use App\Services\ReminderService;
use Illuminate\View\View;

class ReminderController extends Controller
{
    public function __construct(private readonly ReminderService $reminderService) {}

    public function index(AdminReminderIndexRequest $request): View
    {
        $this->authorize('viewAny', Reminder::class);

        $filters = $request->validated();

        return view('admin.reminders.index', [
            'reminders' => $this->reminderService->paginateForAdmin($filters),
            'overview' => $this->reminderService->adminOverview($filters),
            'filters' => $filters,
            'statusOptions' => AdminReminderIndexRequest::STATUS_OPTIONS,
            'typeOptions' => AdminReminderIndexRequest::TYPE_OPTIONS,
            'windowOptions' => AdminReminderIndexRequest::WINDOW_OPTIONS,
        ]);
    }
}
