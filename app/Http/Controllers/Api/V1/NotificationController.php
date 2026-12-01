<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseController;
use App\Http\Requests\Api\V1\SendManualEmailRequest;
use App\Http\Requests\Api\V1\SendManualSmsRequest;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;

class NotificationController extends BaseController
{
    public function sendSms(SendManualSmsRequest $request, NotificationService $notificationService): JsonResponse
    {
        $log = $notificationService->queueManualSms(
            $request->validated('phone'),
            $request->validated('message'),
            $request->user()
        );

        return $this->sendResponse([
            'notification_log_id' => $log->id,
        ], 'SMS queued successfully.');
    }

    public function sendEmail(SendManualEmailRequest $request, NotificationService $notificationService): JsonResponse
    {
        $log = $notificationService->queueManualEmail(
            $request->validated('email'),
            $request->validated('subject'),
            $request->validated('content'),
            $request->user()
        );

        return $this->sendResponse([
            'notification_log_id' => $log->id,
        ], 'Email queued successfully.');
    }
}
