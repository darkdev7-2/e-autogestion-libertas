<x-auth.admin-shell :title="__('admin_auth.forgot')" :intro="__('admin_auth.recovery_intro')"
                   :back-href="route('admin.login')" :back-label="__('admin_auth.back_to_login')">
    <form method="POST" action="{{ route('admin.password.email') }}" class="admin-login-form">
        @csrf

        <div>
            <label for="email">{{ __('admin_auth.recovery_email') }}<span aria-hidden="true">*</span></label>
            <input id="email" name="email" type="email" value="{{ old('email') }}"
                   autocomplete="email" autocapitalize="none" spellcheck="false" required
                   placeholder="{{ __('admin_auth.identifier_placeholder') }}"
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')
                <p id="email-error" class="admin-login-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <button class="admin-login-submit" type="submit">{{ __('admin_auth.recovery_submit') }}</button>
    </form>
</x-auth.admin-shell>
