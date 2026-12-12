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

    'bibliotheque' => ['ips' => env('LIBRARY_IPS'), 'url' => env('LIBRARY_URL')],
    'whatsapp' => ['url' => env('WHATSAPP_URL'), 'token' => env('WHATSAPP_TOKEN')],
    'sso' => ['client_id' => env('SSO_CLIENT_ID'), 'secret' => env('SSO_SECRET'), 'authorize' => env('SSO_AUTHORIZE_URL'), 'token' => env('SSO_TOKEN_URL'), 'userinfo' => env('SSO_USERINFO_URL')],
];
