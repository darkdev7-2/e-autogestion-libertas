<x-auth.admin-shell :title="__('admin_auth.title')" :intro="__('admin_auth.intro')"
                   :back-href="url('/')" :back-label="__('admin_auth.home')">
    <form method="POST" action="{{ route('admin.login.store') }}" class="admin-login-form">
        @csrf

        <div>
            <label for="email">{{ __('admin_auth.identifier') }}<span aria-hidden="true">*</span></label>
            <input id="email" name="email" type="text" value="{{ old('email') }}"
                   autocomplete="username" autocapitalize="none" spellcheck="false" required
                   placeholder="{{ __('admin_auth.identifier_placeholder') }}"
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')
                <p id="email-error" class="admin-login-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password">{{ __('admin_auth.password') }}<span aria-hidden="true">*</span></label>
            <div class="admin-login-password">
                <input id="password" name="password" type="password" autocomplete="current-password"
                       required placeholder="{{ __('admin_auth.password_placeholder') }}"
                       @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                <button type="button" id="admin-password-toggle" aria-controls="password" aria-pressed="false"
                        aria-label="{{ __('admin_auth.show_password') }}" hidden>
                    <i class="bi bi-eye" aria-hidden="true"></i>
                    <i class="bi bi-eye-slash" aria-hidden="true"></i>
                </button>
            </div>
            @error('password')
                <p id="password-error" class="admin-login-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="admin-login-options">
            <a href="{{ route('admin.password.request') }}">{{ __('admin_auth.forgot') }}</a>
        </div>

        <button class="admin-login-submit" type="submit">{{ __('admin_auth.submit') }}</button>
    </form>
</x-auth.admin-shell>
