<section class="admin-card px-3" aria-label="{{ __('commercial.attributions') }}">
    <details class="py-3" @if ($errors->hasAny(['client_email', 'commercial_id', 'reason'])) open @endif>
        <summary class="fw-semibold">{{ __('commercial.correction') }}</summary>
        <form class="row g-3 pt-3" method="POST" action="{{ route('admin.commercials.attributions.update') }}">
            @csrf
            <div class="col-md-6">
                <label for="client_email" class="form-label">{{ __('commercial.client_email') }}</label>
                <input id="client_email" name="client_email" type="text" class="form-control" value="{{ old('client_email') }}" maxlength="255" required>
                <x-input-error :messages="$errors->get('client_email')" />
            </div>
            <div class="col-md-6">
                <label for="commercial_id" class="form-label">{{ __('commercial.role') }}</label>
                <select id="commercial_id" name="commercial_id" class="form-select" required>
                    <option value="">{{ __('commercial.select_commercial') }}</option>
                    <option value="0" @selected((string) old('commercial_id') === '0')>{{ __('commercial.remove_attribution') }}</option>
                    @foreach ($activeCommercials as $activeCommercial)
                        <option value="{{ $activeCommercial->id }}" @selected(old('commercial_id') == $activeCommercial->id)>
                            {{ $activeCommercial->name }} ({{ $activeCommercial->commercial_code }})
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('commercial_id')" />
            </div>
            <div class="col-12">
                <label for="reason" class="form-label">{{ __('commercial.reason') }}</label>
                <textarea id="reason" name="reason" class="form-control" rows="2" maxlength="500" required>{{ old('reason') }}</textarea>
                <x-input-error :messages="$errors->get('reason')" />
            </div>
            <div class="col-12"><button type="submit" class="btn btn-primary">{{ __('commercial.save') }}</button></div>
        </form>
    </details>

    <details class="border-top py-3" @if (request()->has('historique')) open @endif>
        <summary class="fw-semibold">{{ __('commercial.history') }}</summary>
        <ul class="list-group list-group-flush mt-2">
            @forelse ($corrections as $correction)
                <li class="list-group-item px-0 text-break">
                    <div>{{ $correction->description }}</div>
                    <small class="text-body-secondary">
                        {{ $correction->created_at->tz(config('libertas.timezone_display'))->format('d/m/Y H:i') }} · {{ $correction->user?->name ?? '—' }} · {{ __('commercial.client_number', ['id' => $correction->subject_id]) }}
                    </small>
                </li>
            @empty
                <li class="list-group-item px-0 text-body-secondary">{{ __('commercial.empty_history') }}</li>
            @endforelse
        </ul>
        @if ($corrections->hasPages())
            <div class="admin-table-pagination px-0 mt-2">{{ $corrections->links('pagination::bootstrap-5') }}</div>
        @endif
    </details>
</section>
