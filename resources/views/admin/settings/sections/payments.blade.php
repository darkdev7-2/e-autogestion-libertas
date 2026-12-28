<div class="settings-row">
    <div class="settings-row-content">
        <h3>FedaPay</h3>
        <p>{{ $paymentEnvironment }}</p>
    </div>
    @can('manageIntegrations', \App\Models\User::class)
        <a class="btn btn-primary settings-row-action" href="{{ route('admin.integrations.index', ['section' => 'payments']) }}">
            {{ __('admin_settings.fedapay') }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </a>
    @endcan
</div>
<dl class="settings-values">
    <div>
        <dt>{{ __('Configuration FedaPay') }}</dt>
        <dd>
            <x-ui.badge :status="$payment['fedapay_ready'] ? 'active' : 'warning'"
                :label="__($payment['fedapay_ready'] ? 'admin_settings.ready' : 'admin_settings.not_ready')" />
        </dd>
    </div>
    <div>
        <dt>{{ __('Paiements sur le site') }}</dt>
        <dd>{{ __($payment['fedapay_enabled'] ? 'admin_settings.payment_on' : 'admin_settings.payment_off') }}</dd>
    </div>
    <div>
        <dt>{{ __('Moyens de paiement') }}</dt>
        <dd>{{ __('Selon les moyens activés dans le compte marchand FedaPay.') }}</dd>
    </div>
</dl>
