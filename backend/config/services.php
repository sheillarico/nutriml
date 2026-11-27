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

    'predictor' => [
        'url' => env('PREDICTOR_URL', 'http://127.0.0.1:8001'),
        'key' => env('PREDICTOR_API_KEY', ''),
        'timeout' => (int) env('PREDICTOR_TIMEOUT', 120),
        'batch_size' => (int) env('PREDICTOR_BATCH_SIZE', 200),
        'risk_high' => (float) env('RISK_HIGH', 0.50),
        'risk_medium' => (float) env('RISK_MEDIUM', 0.25),
    ],

];
