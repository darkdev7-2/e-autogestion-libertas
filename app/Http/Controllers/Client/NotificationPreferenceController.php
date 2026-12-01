<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateNotificationPreferenceRequest;
use App\Models\UserNotificationPreference;
use App\Services\NotificationPreferenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationPreferenceController extends Controller
{
    public function __construct(private readonly NotificationPreferenceService $notificationPreferenceService) {}

    public function edit(Request $request): View
    {
        $this->authorize('manage', UserNotificationPreference::class);

        $preferences = $this->notificationPreferenceService->getForUser($request->user());

        return view('client.preferences.edit', [
            'preferences' => $preferences,
            'channelAccess' => $this->notificationPreferenceService->channelAccessForUser($request->user()),
        ]);
    }

    public function update(UpdateNotificationPreferenceRequest $request): RedirectResponse
    {
        $this->authorize('manage', UserNotificationPreference::class);

        $this->notificationPreferenceService->updateForUser($request->user(), $request->validated());

        return redirect()
            ->route('notification-preferences.edit')
            ->with('success', __('Notification preferences updated successfully.'));
    }
}
