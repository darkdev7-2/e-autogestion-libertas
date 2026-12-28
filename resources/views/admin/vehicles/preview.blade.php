<aside class="col-lg-5 col-xl-4 d-none d-lg-block" aria-labelledby="vehicle-preview-title">
    <div class="card content-card admin-form-preview position-sticky">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h2 id="vehicle-preview-title" class="card-title">{{ __('Carte Véhicule') }}</h2>
            <span class="badge" :class="statut === 'actif' ? 'text-bg-success' : 'text-bg-secondary'"
                  x-text="statut === 'actif' ? @js(__('Actif')) : @js(__('Archivé'))"></span>
        </div>
        <div class="card-body">
            <div class="admin-vehicle-plate mb-3" x-text="immatriculation || 'AB-1234-BJ'"></div>
            <dl class="row g-3 mb-0">
                <div class="col-6">
                    <dt class="admin-record-meta">{{ __('Marque') }}</dt>
                    <dd class="fw-semibold mb-0" x-text="make || @js(__('Toyota'))"></dd>
                </div>
                <div class="col-6">
                    <dt class="admin-record-meta">{{ __('Modèle') }}</dt>
                    <dd class="fw-semibold mb-0" x-text="model || @js(__('Corolla'))"></dd>
                </div>
                <div class="col-6">
                    <dt class="admin-record-meta">{{ __('Année') }}</dt>
                    <dd class="fw-semibold mb-0" x-text="year || @js(date('Y'))"></dd>
                </div>
                <div class="col-6">
                    <dt class="admin-record-meta">{{ __('Type') }}</dt>
                    <dd class="fw-semibold text-uppercase mb-0" x-text="type_vehicule"></dd>
                </div>
            </dl>
        </div>
    </div>
</aside>
