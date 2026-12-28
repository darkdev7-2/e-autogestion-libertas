<section class="admin-card settings-panel" aria-labelledby="settings-common-title">
    <div class="settings-panel-heading">
        <h2 id="settings-common-title">{{ __('admin_settings.common') }}</h2>
    </div>
    <div class="settings-row">
        <span class="admin-record-icon"><i class="bi bi-credit-card" aria-hidden="true"></i></span>
        <div class="settings-row-content">
            <h3>FedaPay</h3>
            <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                <span class="admin-record-meta">{{ $paymentEnvironment }}</span>
                <x-ui.badge :status="$paymentBadge[0]" :label="$paymentBadge[1]" />
            </div>
        </div>
        @can('manageIntegrations', \App\Models\User::class)
            <a class="btn btn-outline-primary settings-row-action" href="{{ route('admin.integrations.index', ['section' => 'payments']) }}">
                {{ __('admin_settings.fedapay') }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </a>
        @endcan
    </div>
    <div class="settings-row">
        <span class="admin-record-icon"><i class="bi bi-bell" aria-hidden="true"></i></span>
        <div class="settings-row-content">
            <h3>{{ __('admin_settings.sections.notifications') }}</h3>
            <p>{{ __('admin_settings.notification_help') }}</p>
        </div>
        @can('manageIntegrations', \App\Models\User::class)
            <a class="btn btn-outline-primary settings-row-action" href="{{ route('admin.integrations.index', ['section' => 'notifications']) }}">
                {{ __('admin_settings.notification_integrations') }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </a>
        @endcan
    </div>
    <div class="settings-row">
        <span class="admin-record-icon"><i class="bi bi-layers" aria-hidden="true"></i></span>
        <div class="settings-row-content">
            <h3>{{ __('admin_settings.plans') }}</h3>
            <p>{{ __('admin_settings.plans_help') }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-primary settings-row-action" href="{{ route('admin.settings.index', ['section' => 'subscriptions']) }}">
                {{ __('subscription_sales.manage') }}
            </a>
            <a class="btn btn-outline-secondary settings-row-action" href="{{ route('admin.subscriptions.index') }}">
                {{ __('admin_settings.edit_plans') }}
            </a>
        </div>
    </div>
</section>

<section class="admin-card settings-panel" aria-labelledby="settings-status-title">
    <div class="settings-panel-heading">
        <h2 id="settings-status-title">{{ __('admin_settings.system') }}</h2>
    </div>
    <div class="settings-row">
        <span class="admin-record-icon"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i></span>
        <div class="settings-row-content">
            <h3>{{ __('admin_settings.sections.warnings') }}</h3>
            <p>{{ trans_choice('admin_settings.warnings_count', $warningCount) }}</p>
        </div>
        <a class="btn btn-outline-secondary settings-row-action" href="{{ route('admin.settings.index', ['section' => 'warnings']) }}">
            {{ __('admin_settings.open_warnings') }}
        </a>
    </div>
    <div class="settings-row">
        <span class="admin-record-icon"><i class="bi bi-tools" aria-hidden="true"></i></span>
        <div class="settings-row-content">
            <h3>{{ __('admin_settings.sections.maintenance') }}</h3>
            <p>{{ __('admin_settings.maintenance_help') }}</p>
        </div>
        <a class="btn btn-outline-secondary settings-row-action" href="{{ route('admin.settings.index', ['section' => 'maintenance']) }}">
            {{ __('admin_settings.open_maintenance') }}
        </a>
    </div>
</section>
