<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeleteProfileRequest;
use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;
use App\Services\ProfileService;

class ProfileController extends Controller
{
    public function __construct(private readonly ProfileService $profileService) {}

    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $this->authorize('updateProfile', $request->user());

        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $this->authorize('updateProfile', $request->user());

        $user = $this->profileService->update($request->user(), $request->validated());
        if ($user->wasChanged('email') && $user->hasAppRole('client')) {
            return redirect()->route('verification.notice');
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(DeleteProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $this->authorize('deleteProfile', $user);

        Auth::logout();

        $this->profileService->delete($user);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    /**
     * Download all user data (Section 16.12).
     */
    public function downloadData(Request $request)
    {
        $user = $request->user()->load(['client', 'vehicles.documents', 'payments']);

        $data = [
            'user' => $user->toArray(),
            'generated_at' => now()->toDateTimeString(),
            'disclaimer' => __('Données personnelles exportées conformément à la politique de confidentialité.'),
        ];

        $filename = 'personal_data_' . $user->id . '_' . now()->format('Ymd_His') . '.json';

        return response()->streamDownload(function () use ($data) {
            echo json_encode($data, JSON_PRETTY_PRINT);
        }, $filename);
    }
}
