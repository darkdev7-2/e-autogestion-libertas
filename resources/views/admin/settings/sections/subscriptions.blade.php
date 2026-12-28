<div class="settings-panel-body">
    <form method="POST" action="{{ route('admin.settings.subscriptions.update') }}" class="d-grid gap-3">
        @csrf
        @method('PATCH')

        <div>
            <label for="subscription-sales-enabled" class="form-label fw-semibold">
                {{ __('subscription_sales.state') }}
            </label>
            <select id="subscription-sales-enabled" name="enabled" class="form-select @error('enabled') is-invalid @enderror"
                    aria-describedby="subscription-sales-help @error('enabled') subscription-sales-error @enderror">
                <option value="1" @selected((string) old('enabled', (int) $subscriptionSalesEnabled) === '1')>
                    {{ __('subscription_sales.open') }}
                </option>
                <option value="0" @selected((string) old('enabled', (int) $subscriptionSalesEnabled) === '0')>
                    {{ __('subscription_sales.closed') }}
                </option>
            </select>
            @error('enabled')
                <p class="invalid-feedback" id="subscription-sales-error">{{ $message }}</p>
            @enderror
            <p class="form-text mb-0" id="subscription-sales-help">{{ __('subscription_sales.admin_help') }}</p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="submit" class="btn btn-primary">{{ __('Enregistrer') }}</button>
            <a class="btn btn-outline-secondary" href="{{ route('admin.subscriptions.index') }}">
                {{ __('admin_settings.edit_plans') }}
            </a>
        </div>
    </form>
</div>
