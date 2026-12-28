<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminRunMaintenanceActionRequest;
use App\Http\Requests\AdminSettingsIndexRequest;
use App\Http\Requests\UpdateSeoSettingsRequest;
use App\Models\User;
use App\Services\AdminMaintenanceService;
use App\Services\PublicSeoSettings;
use App\Services\SettingsService;
use App\Services\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(
        private readonly SettingsService $settingsService,
        private readonly AdminMaintenanceService $adminMaintenanceService,
        private readonly PublicSeoSettings $seoSettings,
        private readonly SubscriptionService $subscriptions,
    ) {}

    public function index(AdminSettingsIndexRequest $request): View
    {
        $this->authorize('viewSettings', User::class);

        $focusSection = $request->validated('section') ?? 'overview';
        $seo = [];
        if ($focusSection === 'seo') {
            $page = $request->validated('seo_page') ?? 'home';
            $seo = [
                'seoPage' => $page,
                'seoPages' => PublicSeoSettings::PAGES,
                'seoOverrides' => $this->seoSettings->overrides($page),
                'seoDefaults' => collect(PublicSeoSettings::LOCALES)
                    ->mapWithKeys(fn (string $locale) => [$locale => $this->seoSettings->defaults($page, $locale)])
                    ->all(),
            ];
        }

        return view('admin.settings.index', [
            'settings' => $this->settingsService->overview(),
            'maintenanceActions' => $focusSection === 'maintenance' ? $this->adminMaintenanceService->actionCards() : [],
            'focusSection' => $focusSection,
            'sectionOptions' => AdminSettingsIndexRequest::SECTION_OPTIONS,
            'subscriptionSalesEnabled' => $focusSection === 'subscriptions' ? $this->subscriptions->salesEnabled() : null,
            ...$seo,
        ]);
    }

    public function updateSubscriptionSales(Request $request): RedirectResponse
    {
        $this->authorize('viewSettings', User::class);
        $request->validate(['enabled' => ['required', 'boolean']]);
        $this->subscriptions->setSalesEnabled($request->boolean('enabled'));

        return redirect()->route('admin.settings.index', ['section' => 'subscriptions'])
            ->with('success', __('subscription_sales.saved'));
    }

    public function updateSeo(UpdateSeoSettingsRequest $request, string $page): RedirectResponse
    {
        $this->seoSettings->save($page, $request->validated('metadata'));

        return redirect()->route('admin.settings.index', ['section' => 'seo', 'seo_page' => $page])
            ->with('success', __('admin_settings.seo.saved'));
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
