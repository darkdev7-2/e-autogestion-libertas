<?php

return [
    'title' => 'Rapprochement des remboursements FedaPay',
    'help' => 'Reportez le total déjà remboursé et confirmé dans FedaPay pour cette transaction. La saisie met à jour le net enregistré dans AutoSûr.',
    'provider_partial' => 'FedaPay signale un remboursement partiel. Vérifiez que le cumul enregistré correspond aux remboursements confirmés.',
    'recorded' => 'Cumul rapproché',
    'net' => 'Montant net enregistré',
    'net_preview' => 'Montant net après cette saisie',
    'amount' => 'Total remboursé confirmé (FCFA)',
    'evidence' => 'Référence FedaPay et motif de la saisie',
    'save' => 'Enregistrer le cumul remboursé',
    'saved' => 'Cumul des remboursements enregistré.',
    'check' => 'Vérifier le statut FedaPay',
    'checked' => 'Statut de la transaction vérifié auprès de FedaPay.',
    'check_failed' => 'Impossible de vérifier le statut. Consultez cette transaction dans le tableau de bord FedaPay.',
    'history' => 'Historique des saisies',
    'unknown_recorder' => 'Compte supprimé',
    'ineligible' => 'Ce paiement ne peut plus faire l’objet d’un rapprochement partiel.',
    'stale' => 'Une autre saisie a été enregistrée. Vérifiez le dernier cumul avant de réessayer.',
    'invalid_amount' => 'Le cumul remboursé doit être compris entre zéro et le montant payé.',
];
