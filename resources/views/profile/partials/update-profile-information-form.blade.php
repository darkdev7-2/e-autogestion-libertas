<form method="post" action="{{ route('profile.update') }}">
    @csrf
    @method('patch')

    <div class="row g-3 mb-4">
        {{-- Nom --}}
        <div class="col-12">
            <label for="name" class="form-label fw-bold">{{ __('Nom complet') }} <span class="text-danger">*</span></label>
            <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required autofocus autocomplete="name" class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}">
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        {{-- Email --}}
        <div class="col-12">
            <label for="email" class="form-label fw-bold">{{ $user->usesPhoneAccess() ? __('client_phone.optional_email') : __('Email') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" @required(! $user->usesPhoneAccess()) autocomplete="username" class="form-control {{ $errors->has('email') ? 'is-invalid' : '' }}">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror

        </div>

        {{-- Téléphone --}}
        <div class="col-md-6">
            <label for="phone" class="form-label fw-bold">{{ __('Téléphone') }} <span class="text-danger">*</span></label>
            <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" required @readonly($user->usesPhoneAccess()) autocomplete="tel" class="form-control {{ $errors->has('phone') ? 'is-invalid' : '' }}" placeholder="+229 01 97 00 00 00">
            @if ($user->usesPhoneAccess())
                <div class="form-text">{{ __('client_phone.change_phone') }}</div>
            @endif
            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        @unless ($user->isCommercialUser())
            <div class="col-md-6">
                <label for="city" class="form-label fw-bold">{{ __('Ville') }}</label>
                <input id="city" type="text" name="city" value="{{ old('city', $user->client->ville ?? '') }}" class="form-control {{ $errors->has('city') ? 'is-invalid' : '' }}" placeholder="Cotonou, Porto-Novo…">
                @error('city')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-12">
                <label for="address" class="form-label fw-bold">{{ __('Adresse complète') }}</label>
                <input id="address" type="text" name="address" value="{{ old('address', $user->client->adresse ?? '') }}" class="form-control {{ $errors->has('address') ? 'is-invalid' : '' }}" placeholder="Quartier, rue…">
                @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        @endunless
    </div>

    <div class="d-flex align-items-center gap-3">
        <button type="submit" class="btn btn-primary">{{ __('Enregistrer les modifications') }}</button>
        @if(session('status') === 'profile-updated')
            <span class="text-success small fw-bold" x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 2500)"><i class="bi bi-check-circle me-1"></i> {{ __('Profil mis à jour.') }}</span>
        @endif
    </div>
</form>
