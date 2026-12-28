<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    */

    // -------------------------------------------------------------------------
    // Email — SendGrid
    // -------------------------------------------------------------------------
    'sendgrid' => [
        'api_key' => env('SENDGRID_API_KEY'),
        'from_address' => env('MAIL_FROM_ADDRESS', 'no-reply@myautosur.bj'),
        'from_name' => env('MAIL_FROM_NAME', 'Autosûr'),
        'base_url' => env('SENDGRID_BASE_URL', 'https://api.sendgrid.com'),
    ],

    // -------------------------------------------------------------------------
    // SMS / WhatsApp — Twilio
    // -------------------------------------------------------------------------
    'twilio' => [
        'sid' => env('TWILIO_SID'),
        'token' => env('TWILIO_TOKEN'),
        'from' => env('TWILIO_FROM'),
        'whatsapp_from' => env('TWILIO_WHATSAPP_FROM'), // ex: whatsapp:+14155238886
    ],

    // -------------------------------------------------------------------------
    // WhatsApp Business — Meta Cloud API
    // -------------------------------------------------------------------------
    'meta_whatsapp' => [
        'token' => env('META_WHATSAPP_TOKEN'),
        'phone_id' => env('META_WHATSAPP_PHONE_ID'),
        'api_version' => env('META_WHATSAPP_API_VERSION', 'v23.0'),
        'verify_token' => env('META_WHATSAPP_VERIFY_TOKEN'),
    ],

    // -------------------------------------------------------------------------
    // Paiements — FedaPay
    // -------------------------------------------------------------------------
    'fedapay' => [
        'secret_key' => env('FEDAPAY_SECRET_KEY'),
        'public_key' => env('FEDAPAY_PUBLIC_KEY'),
        'environment' => env('FEDAPAY_ENV', 'sandbox'), // sandbox | live
        'webhook_secret' => env('FEDAPAY_WEBHOOK_SECRET'),
    ],

    // -------------------------------------------------------------------------
    // Stockage — AWS S3
    // -------------------------------------------------------------------------
    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'eu-west-3'),
    ],

];
