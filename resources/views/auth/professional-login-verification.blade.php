<x-auth.admin-shell :title="__('client_login_code.title')" :intro="__('client_login_code.intro', ['email' => $email])"
                   :back-href="route($loginRoute)" :back-label="__('client_login_code.back')">
    <form class="admin-login-form" method="POST" action="{{ route('admin.mfa.verify') }}">
        @csrf
        <div>
            <label for="login-code">{{ __('client_login_code.label') }}</label>
            <input id="login-code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                   pattern="[0-9]{6}" maxlength="6" required
                   @error('code') aria-invalid="true" aria-describedby="login-code-error" @enderror>
            @error('code') <p id="login-code-error" class="admin-login-error" role="alert">{{ $message }}</p> @enderror
        </div>
        <button class="admin-login-submit" type="submit">{{ __('client_login_code.submit') }}</button>
    </form>
    <form class="admin-login-resend" method="POST" action="{{ route('admin.mfa.resend') }}">
        @csrf
        <button type="submit">{{ __('client_login_code.resend') }}</button>
    </form>
</x-auth.admin-shell>
