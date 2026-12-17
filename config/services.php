<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    // Consulta de DNI (RENIEC) y RUC (SUNAT) para autocompletar el cliente de una venta. El token
    // se crea en decolecta.com y va SOLO en el .env (nunca en la app ni en el repositorio). Sin
    // token, la consulta responde "no configurada" y el cliente se escribe a mano como siempre.
    'decolecta' => [
        'token' => env('DECOLECTA_TOKEN'),
        'url' => env('DECOLECTA_URL', 'https://api.decolecta.com/v1'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
