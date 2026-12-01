<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\NotificationLog;

class ReminderController extends BaseController
{
    /**
     * Display a listing of sent/planned reminders (Notification Logs).
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = NotificationLog::query();

        if ($user->role !== 'admin') {
            $query->where('user_id', $user->id);
        }

        $reminders = $query->latest()->paginate(20);

        return $this->sendResponse($reminders, 'Reminders history retrieved successfully.');
    }
}
