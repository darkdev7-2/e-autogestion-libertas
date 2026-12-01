<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminRunMaintenanceActionRequest;
use App\Http\Requests\AdminSettingsIndexRequest;
use App\Models\User;
use App\Services\AdminMaintenanceService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(
        private readonly SettingsService $settingsService,
        private readonly AdminMaintenanceService $adminMaintenanceService,
    ) {}

    public function index(AdminSettingsIndexRequest $request): View
    {
        $this->authorize('viewSettings', User::class);

        $focusSection = $request->validated('section');

        return view('admin.settings.index', [
            'settings' => $this->settingsService->overview(),
            'maintenanceActions' => $this->adminMaintenanceService->actionCards(),
            'focusSection' => $focusSection,
            'sectionOptions' => AdminSettingsIndexRequest::SECTION_OPTIONS,
        ]);
    }

    public function runMaintenance(AdminRunMaintenanceActionRequest $request): RedirectResponse
    {
        $this->authorize('viewSettings', User::class);

        $action = (string) $request->validated('action');
        $result = $this->adminMaintenanceService->run($action, $request->user());

        return redirect()
            ->to(route('admin.settings.index', ['section' => 'maintenance']).'#maintenance')
            ->with('maintenance_result', $result);
    }
}
