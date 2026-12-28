@php
    $assignablePartners = $availablePartners->whereNotIn('id', $vehicle->partners->modelKeys());
@endphp

<div class="vehicle-record-partners">
    @if ($vehicle->partners->isEmpty())
        <x-ui.empty-state class="admin-record-empty" :title="__('Aucun partenaire assigné.')" icon="bi-people" />
    @else
        <ul class="list-unstyled mb-0">
            @foreach ($vehicle->partners as $partner)
                <li class="vehicle-record-partner">
                    <div class="vehicle-partner-name">
                        <span class="admin-record-icon" aria-hidden="true">{{ mb_strtoupper(mb_substr($partner->name, 0, 2)) }}</span>
                        <span class="fw-semibold">{{ $partner->name }}</span>
                    </div>
                    @can('managePartners', $vehicle)
                        <x-admin.list-action :action="route('admin.vehicles.partners.destroy', [$vehicle, $partner])"
                            :label="__('Révoquer')" :confirmation="__('Révoquer l’accès de ce partenaire ?')" />
                    @endcan
                </li>
            @endforeach
        </ul>
    @endif

    @can('managePartners', $vehicle)
        @if ($assignablePartners->isNotEmpty())
            <form method="POST" action="{{ route('admin.vehicles.partners.store', $vehicle) }}" class="vehicle-partner-form">
                @csrf
                <div>
                    <label for="vehicle-partner" class="form-label">{{ __('Assigner un partenaire…') }}</label>
                    <select name="partner_id" id="vehicle-partner" class="form-select @error('partner_id') is-invalid @enderror"
                            required @error('partner_id') aria-invalid="true" aria-describedby="vehicle-partner-error" @enderror>
                        <option value="">{{ __('Sélectionner un partenaire') }}</option>
                        @foreach ($assignablePartners as $partner)
                            <option value="{{ $partner->id }}" @selected((string) old('partner_id') === (string) $partner->id)>{{ $partner->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">{{ __('Assigner') }}</button>
                <x-input-error id="vehicle-partner-error" :messages="$errors->get('partner_id')" />
            </form>
        @endif
    @endcan
</div>
