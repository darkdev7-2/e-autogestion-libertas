<?php

return [
    'tvm' => [
        'label' => 'Formalités liées à la TVM',
        'fee' => 1000,
        'additionalCost' => null,
    ],
    'insurance_renewal' => [
        'label' => 'Renouvellement de l’assurance',
        'fee' => 1000,
        'additionalCost' => 'Montant de la prime',
    ],
    'inspection_appointment' => [
        'label' => 'Prise de rendez-vous pour la visite technique',
        'fee' => 1000,
        'additionalCost' => null,
    ],
    'inspection_transport' => [
        'label' => 'Déplacement du véhicule pour la visite technique',
        'fee' => 5000,
        'additionalCost' => null,
    ],
];
