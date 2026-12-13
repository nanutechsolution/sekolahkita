<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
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

    // Sandbox payment gateway fallback secret (per-school secret stored
    // encrypted in schools.gateway_config takes precedence in production).
    'sekolahkita_gateway' => [
        'secret' => env('SEKOLAHKITA_GATEWAY_SECRET', 'sandbox-rahasia-lokal'),
        'provider' => env('SEKOLAHKITA_GATEWAY_PROVIDER', 'sandbox'),
    ],

    // WhatsApp notification driver: "log" (default, no credentials) records
    // messages to notification_logs; a real provider plugs in behind the
    // WhatsappNotifier contract point in App\Services\Notifications.
    'whatsapp' => [
        'driver' => env('WHATSAPP_DRIVER', 'log'),
    ],

];
