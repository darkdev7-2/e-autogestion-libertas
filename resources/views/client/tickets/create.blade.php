@extends('layouts.client')

@section('header', __('Nouvelle demande'))

@section('content')
    <div class="row justify-content-center">
        <div class="col-md-10 col-lg-8">
            <div class="card card-primary card-outline mb-4">
                <div class="card-header">
                    <h3 class="card-title fw-bold">
                        <i class="bi bi-chat-dots-fill me-2"></i> {{ __('Nouvelle demande de support') }}
                    </h3>
                </div>
                <form action="{{ route('tickets.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    
                    <div class="card-body">
                        <p class="small text-muted mb-4">{{ __('Notre équipe vous répondra dans les plus brefs délais.') }}</p>

                        <div class="mb-3">
                            <label for="subject" class="form-label fw-bold">{{ __('Sujet') }} <span class="text-danger">*</span></label>
                            <input type="text" id="subject" name="subject" value="{{ old('subject') }}" required autofocus
                                   class="form-control {{ $errors->has('subject') ? 'is-invalid' : '' }}"
                                   placeholder="{{ __('Décrivez brièvement votre problème') }}">
                            @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="priority" class="form-label fw-bold">{{ __('Priorité') }}</label>
                            <select id="priority" name="priority" class="form-select {{ $errors->has('priority') ? 'is-invalid' : '' }}">
                                <option value="low"    @selected(old('priority') === 'low')>{{ __('Basse') }}</option>
                                <option value="medium" @selected(old('priority', 'medium') === 'medium')>{{ __('Moyenne') }}</option>
                                <option value="high"   @selected(old('priority') === 'high')>{{ __('Haute') }}</option>
                            </select>
                            @error('priority')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="message" class="form-label fw-bold">{{ __('Message') }} <span class="text-danger">*</span></label>
                            <textarea id="message" name="message" rows="5" required
                                      class="form-control {{ $errors->has('message') ? 'is-invalid' : '' }}"
                                      placeholder="{{ __('Décrivez votre problème en détail…') }}">{{ old('message') }}</textarea>
                            @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">{{ __('Pièce jointe') }} <span class="text-muted fw-normal">({{ __('optionnel') }})</span></label>
                            <label for="attachment" class="d-flex align-items-center gap-3 border border-secondary border-dashed rounded p-3 bg-light" style="cursor:pointer; border-style:dashed!important;">
                                <i class="bi bi-paperclip fs-4 text-muted"></i>
                                <div>
                                    <p class="mb-0 small fw-bold text-primary">{{ __('Cliquez pour joindre un fichier') }}</p>
                                    <p class="mb-0 text-muted small">{{ __('PDF, JPG, PNG — max 5 Mo') }}</p>
                                </div>
                                <input id="attachment" type="file" name="attachment" class="d-none"
                                       accept=".pdf,.jpg,.jpeg,.png"
                                       onchange="document.getElementById('attachment-name').textContent = this.files[0]?.name ?? ''">
                            </label>
                            <p id="attachment-name" class="small text-primary fw-bold mt-1">&nbsp;</p>
                            @error('attachment')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="card-footer d-flex justify-content-end gap-2 bg-light">
                        <a href="{{ route('tickets.index') }}" class="btn btn-secondary">{{ __('Annuler') }}</a>
                        <button type="submit" class="btn btn-primary fw-bold">{{ __('Envoyer la demande') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
