@props(['status', 'noCharge' => false])

@php
    $normalized = \Illuminate\Support\Str::of((string) $status)
        ->lower()
        ->ascii()
        ->replace(['-', ' '], '_')
        ->toString();

    $steps = [
        ['key' => 'pending', 'title' => __('Demande reçue'), 'body' => __('Votre besoin est bien enregistré et prêt à être chiffré.')],
        ['key' => 'quoted', 'title' => __('Devis transmis'), 'body' => $noCharge ? __('Le client peut confirmer la prestation incluse.') : __('Le montant est prêt, il ne reste plus qu’à confirmer le paiement.')],
        ['key' => 'in_progress', 'title' => __('Traitement lancé'), 'body' => $noCharge ? __('L’équipe peut exécuter la prestation après confirmation du client.') : __('Le règlement est confirmé, la prestation peut être exécutée.')],
        ['key' => 'completed', 'title' => __('Prestation clôturée'), 'body' => __('Le dossier est terminé et archivé dans le suivi.')],
    ];

    $rank = [
        'pending' => 1,
        'quoted' => 2,
        'in_progress' => 3,
        'completed' => 4,
        'cancelled' => 0,
    ];

    $currentRank = $rank[$normalized] ?? 0;
@endphp

<ol {{ $attributes->merge(['class' => 'autosur-request-progress']) }}>
    @foreach($steps as $index => $step)
        @php
            $stepRank = $index + 1;
            $stepState = $currentRank >= $stepRank ? 'done' : ($currentRank + 1 === $stepRank ? 'current' : 'upcoming');
        @endphp
        <li class="autosur-request-progress__item autosur-request-progress__item--{{ $stepState }}">
            <span class="autosur-request-progress__dot" aria-hidden="true"></span>
            <div>
                <strong class="d-block text-dark mb-1">{{ $step['title'] }}</strong>
                <span>{{ $step['body'] }}</span>
            </div>
        </li>
    @endforeach
</ol>
