<details id="conversion" @if ($errors->hasAny(['client_id', 'vehicle_id'])) open @endif class="public-request-conversion">
    <summary class="btn btn-primary">
        {{ __('Convertir en prestation') }}
        <i class="bi bi-chevron-down" aria-hidden="true"></i>
    </summary>

    <form method="POST" action="{{ route('admin.public-service-requests.convert', $entry) }}" class="request-record-form">
        @csrf

        <div>
            <label for="client_id" class="form-label">{{ __('Client à rattacher') }}</label>
            <select id="client_id" name="client_id" class="form-select @error('client_id') is-invalid @enderror">
                <option value="">{{ __('Laisser en dossier invité') }}</option>
                @foreach ($clients as $client)
                    <option value="{{ $client->id }}" @selected((int) old('client_id') === $client->id)>
                        {{ $client->name }}{{ $client->phone ? ' · '.$client->phone : '' }}{{ $client->email ? ' · '.$client->email : '' }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('client_id')" />
        </div>

        <div>
            <label for="vehicle_id" class="form-label">{{ __('Véhicule existant à rattacher') }}</label>
            <select id="vehicle_id" name="vehicle_id" class="form-select @error('vehicle_id') is-invalid @enderror">
                <option value="">{{ __('Sélectionner un véhicule (facultatif)') }}</option>
                @foreach ($vehicles as $vehicle)
                    <option value="{{ $vehicle->id }}" @selected((int) old('vehicle_id') === $vehicle->id)>
                        {{ implode(' · ', array_filter([
                            \App\Models\Vehicle::typeLabel($vehicle->type_vehicule),
                            $vehicle->immatriculation,
                            trim($vehicle->make.' '.$vehicle->model),
                            $vehicle->user?->name ?? __('Client inconnu'),
                        ])) }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('vehicle_id')" />
        </div>

        <div class="request-record-buttons">
            <button type="submit" class="btn btn-primary">{{ __('Confirmer la conversion') }}</button>
            @can('createClient', \App\Models\User::class)
                <a href="{{ route('admin.clients.create') }}" class="btn btn-outline-secondary">{{ __('Créer un client') }}</a>
            @endcan
        </div>
    </form>
</details>
