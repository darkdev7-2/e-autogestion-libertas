<form method="post" action="{{ route('password.update') }}">
    @csrf
    @method('put')

    <div class="mb-3">
        <label for="update_password_current_password" class="form-label fw-bold">{{ __('Mot de passe actuel') }}</label>
        <input id="update_password_current_password" type="password" name="current_password" autocomplete="current-password" class="form-control {{ $errors->updatePassword->has('current_password') ? 'is-invalid' : '' }}">
        @error('current_password', 'updatePassword')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <label for="update_password_password" class="form-label fw-bold">{{ __('Nouveau mot de passe') }}</label>
            <input id="update_password_password" type="password" name="password" autocomplete="new-password" class="form-control {{ $errors->updatePassword->has('password') ? 'is-invalid' : '' }}">
            @error('password', 'updatePassword')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label for="update_password_password_confirmation" class="form-label fw-bold">{{ __('Confirmer le mot de passe') }}</label>
            <input id="update_password_password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" class="form-control {{ $errors->updatePassword->has('password_confirmation') ? 'is-invalid' : '' }}">
            @error('password_confirmation', 'updatePassword')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="d-flex align-items-center gap-3">
        <button type="submit" class="btn btn-warning text-white">{{ __('Modifier le mot de passe') }}</button>
        @if(session('status') === 'password-updated')
            <span class="text-success small fw-bold" x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 2500)"><i class="bi bi-check-circle me-1"></i> {{ __('Mot de passe mis à jour.') }}</span>
        @endif
    </div>
</form>
