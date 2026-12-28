<div class="modal fade admin-workspace admin-edit-dialog" id="admin-edit-dialog" tabindex="-1"
     aria-labelledby="admin-edit-title" aria-hidden="true"
     data-validation-message="{{ __('Vérifiez les champs signalés.') }}"
     data-load-error="{{ __('Le formulaire n’a pas pu être chargé.') }}"
     data-save-error="{{ __('Impossible d’enregistrer les modifications. Réessayez.') }}">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="admin-edit-title" class="modal-title h5">{{ __('Modifier') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Fermer') }}"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted mb-0" role="status" data-edit-loading>{{ __('Chargement du formulaire…') }}</p>
                <div class="alert alert-danger" tabindex="-1" role="alert" data-edit-error hidden></div>
                <div data-edit-content></div>
                <a class="btn btn-outline-secondary" data-edit-fallback hidden>{{ __('Ouvrir la page de modification') }}</a>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Annuler') }}</button>
                <button type="submit" class="btn btn-primary" form="admin-edit-form" data-edit-save disabled>
                    {{ __('Enregistrer les modifications') }}
                </button>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('assets/js/admin-edit.js') }}?v={{ filemtime(public_path('assets/js/admin-edit.js')) }}" defer></script>
