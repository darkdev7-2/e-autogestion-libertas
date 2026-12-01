<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Reminder;
use App\Services\ReminderService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReminderController extends Controller
{
    public function __construct(private readonly ReminderService $reminderService) {}

    public function index(Request $request): View
    {
        $this->authorize('viewClientPortal', Reminder::class);

        return view('client.reminders.index', [
            'reminders' => $this->reminderService->paginateForUser($request->user()),
            'summary' => $this->reminderService->summaryForUser($request->user()),
        ]);
    }
}
