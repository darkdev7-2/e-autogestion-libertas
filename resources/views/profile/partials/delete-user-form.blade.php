<div class="mb-4">
    <p class="text-muted small">
        {{ __('Une fois votre compte supprimé, toutes ses données seront définitivement effacées. Téléchargez vos documents avant de procéder.') }}
    </p>

    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#confirmUserDeletionModal">
        {{ __('Supprimer mon compte') }}
    </button>
</div>

<!-- Modal Bootstrap 5 -->
<div class="modal fade" id="confirmUserDeletionModal" tabindex="-1" aria-labelledby="confirmUserDeletionModalLabel" aria-hidden="true" {{ $errors->userDeletion->isNotEmpty() ? 'data-bs-show="true"' : '' }}>
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" action="{{ route('profile.destroy') }}">
          @csrf
          @method('delete')
          
          <div class="modal-header border-bottom-0 pb-0">
            <h5 class="modal-title text-danger fw-bold" id="confirmUserDeletionModalLabel">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ __('Supprimer définitivement le compte ?') }}
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          
          <div class="modal-body">
            <p class="text-muted small mb-4">
                {{ __('Cette action est irréversible. Entrez votre mot de passe pour confirmer.') }}
            </p>
            
            <div class="mb-3">
                <label for="password" class="form-label fw-bold">{{ __('Mot de passe') }}</label>
                <input id="password" type="password" name="password" placeholder="{{ __('Votre mot de passe') }}" class="form-control {{ $errors->userDeletion->has('password') ? 'is-invalid' : '' }}">
                @error('password', 'userDeletion')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
          </div>
          
          <div class="modal-footer bg-light border-top-0">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Annuler') }}</button>
            <button type="submit" class="btn btn-danger">{{ __('Supprimer définitivement') }}</button>
          </div>
      </form>
    </div>
  </div>
</div>

@if($errors->userDeletion->isNotEmpty())
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var myModal = new bootstrap.Modal(document.getElementById('confirmUserDeletionModal'));
            myModal.show();
        });
    </script>
@endif
