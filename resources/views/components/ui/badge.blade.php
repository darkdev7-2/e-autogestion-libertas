@props(['status' => 'default', 'label' => null])

@php
    $normalized = \Illuminate\Support\Str::of((string) $status)
        ->lower()
        ->ascii()
        ->replace(['-', ' '], '_')
        ->toString();

    $type = match ($normalized) {
        'ok', 'valid', 'active', 'actif', 'success', 'succes', 'sent', 'envoye', 'approved', 'paid', 'paye' => 'success',
        'expiring_soon', 'soon_expired', 'expiring', 'bientot', 'warning', 'pending', 'medium', 'remboursable', 'refunded' => 'warning',
        'expired', 'expire', 'error', 'danger', 'echec', 'failed', 'rejected', 'rejete', 'very_late', 'critical', 'critique', 'high' => 'danger',
        'draft', 'brouillon', 'processing', 'en_cours', 'info', 'queued', 'open', 'low' => 'info',
        'archive', 'archived', 'closed', 'cancelled', 'annule', 'secondary' => 'secondary',
        'primary' => 'primary',
        default => 'secondary',
    };

    $defaultLabels = [
        'ok' => __('OK'),
        'valid' => __('En règle'),
        'active' => __('Actif'),
        'actif' => __('Actif'),
        'success' => __('Succès'),
        'succes' => __('Succès'),
        'sent' => __('Envoyé'),
        'envoye' => __('Envoyé'),
        'approved' => __('Approuvé'),
        'paid' => __('Payé'),
        'paye' => __('Payé'),
        'expiring_soon' => __('Bientôt expiré'),
        'soon_expired' => __('Bientôt expiré'),
        'expiring' => __('Bientôt expiré'),
        'bientot' => __('Bientôt'),
        'warning' => __('Attention'),
        'pending' => __('En attente'),
        'medium' => __('Moyenne'),
        'refunded' => __('Remboursé'),
        'expired' => __('Expiré'),
        'expire' => __('Expiré'),
        'error' => __('Erreur'),
        'danger' => __('Critique'),
        'echec' => __('Échoué'),
        'failed' => __('Échoué'),
        'rejected' => __('Rejeté'),
        'rejete' => __('Rejeté'),
        'very_late' => __('Très en retard'),
        'critical' => __('Critique'),
        'critique' => __('Critique'),
        'high' => __('Haute'),
        'draft' => __('Brouillon'),
        'brouillon' => __('Brouillon'),
        'processing' => __('En cours'),
        'en_cours' => __('En cours'),
        'info' => __('Info'),
        'queued' => __('En file'),
        'open' => __('Ouvert'),
        'low' => __('Basse'),
        'archive' => __('Archivé'),
        'archived' => __('Archivé'),
        'closed' => __('Fermé'),
        'cancelled' => __('Annulé'),
        'annule' => __('Annulé'),
        'secondary' => __('Neutre'),
        'primary' => __('Important'),
    ];

    $text = $label ?? ($defaultLabels[$normalized] ?? \Illuminate\Support\Str::of((string) $status)->replace('_', ' ')->title()->toString());
@endphp

<span {{ $attributes->merge(['class' => "badge rounded-pill autosur-status-badge autosur-status-badge--{$type}"]) }}>{{ $text }}</span>
