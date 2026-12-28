<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Mode de déploiement
    |--------------------------------------------------------------------------
    | "standard" = hébergement classique avec document root sur public/
    | "plesk_httpdocs" = archive extraite directement dans httpdocs avec
    | réécriture Apache racine vers le dossier public/.
    */
    'deployment_mode' => env('LIBERTAS_DEPLOYMENT_MODE', 'standard'),
    'admin_list_per_page' => 8,

    'starter_included_vehicles' => 2,
    'pro_included_vehicles' => 10,

    /*
    |--------------------------------------------------------------------------
    | Seuil d'alerte d'expiration (jours)
    |--------------------------------------------------------------------------
    | Nombre de jours avant expiration à partir duquel un document est considéré
    | comme "bientôt expiré" (expiring_soon).
    | Configurable via LIBERTAS_EXPIRY_WARNING_DAYS dans le .env
    */
    'expiry_warning_days' => (int) env('LIBERTAS_EXPIRY_WARNING_DAYS', 30),

    /*
    |--------------------------------------------------------------------------
    | Types de documents autorisés
    |--------------------------------------------------------------------------
    */
    'document_types' => [
        'assurance'        => 'Assurance',
        'visite_technique' => 'Visite Technique',
        'vignette'         => 'Vignette',
        'carte_grise'      => 'Carte Grise',
        'permis'           => 'Permis de Conduire',
        'autre'            => 'Autre',
    ],

    /*
    |--------------------------------------------------------------------------
    | Calendrier principal de rappel (persisté dans Echeance)
    |--------------------------------------------------------------------------
    | Valeurs positives = avant expiration (J-N)
    | Valeur 0 = jour d'échéance
    */
    'reminder_offsets' => [30, 7, 1, 0],

    /*
    |--------------------------------------------------------------------------
    | Relances optionnelles post-échéance (Reminder uniquement)
    |--------------------------------------------------------------------------
    | Echeance reste la source métier centrale.
    | Les relances après échéance sont pilotées côté Reminder.
    */
    'reminder_follow_up_offsets' => [-3],

    /*
    |--------------------------------------------------------------------------
    | Canaux de notification disponibles
    |--------------------------------------------------------------------------
    */
    'notification_channels' => ['email', 'sms', 'whatsapp'],

    /*
    |--------------------------------------------------------------------------
    | Disque prive pour les documents et pieces jointes protegees
    |--------------------------------------------------------------------------
    */
    'protected_files_disk' => env('LIBERTAS_PROTECTED_FILES_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Taille maximale des fichiers uploadés (en Ko)
    |--------------------------------------------------------------------------
    */
    'max_upload_size_kb' => (int) env('LIBERTAS_MAX_UPLOAD_KB', 5120),

    /*
    |--------------------------------------------------------------------------
    | Durée de validité des URLs signées S3 (minutes)
    |--------------------------------------------------------------------------
    */
    'signed_url_ttl_minutes' => (int) env('LIBERTAS_SIGNED_URL_TTL', 15),

    /*
    |--------------------------------------------------------------------------
    | Durée de vie des liens publics invités (jours)
    |--------------------------------------------------------------------------
    */
    'public_portal_token_ttl_days' => (int) env('LIBERTAS_PUBLIC_PORTAL_TOKEN_TTL_DAYS', 30),

    /*
    |--------------------------------------------------------------------------
    | Timezone d'affichage (Bénin = Africa/Porto-Novo, UTC+1)
    | Stockage toujours en UTC, affichage en GMT+1
    |--------------------------------------------------------------------------
    */
    'timezone_display' => 'Africa/Porto-Novo',

];
