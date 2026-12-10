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

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', '/auth/google/callback'),
    ],

    'nikniq' => [
        'client_id' => env('NIKNIQ_CLIENT_ID'),
        'client_secret' => env('NIKNIQ_CLIENT_SECRET'),
        'redirect' => env('NIKNIQ_REDIRECT_URI', '/auth/nikniq/callback'),
        // Set the issuer to discover the endpoints below, or set them directly.
        'issuer' => env('NIKNIQ_ISSUER'),
        'authorization_url' => env('NIKNIQ_AUTHORIZATION_URL'),
        'token_url' => env('NIKNIQ_TOKEN_URL'),
        'user_url' => env('NIKNIQ_USER_URL'),
        'scopes' => array_filter(explode(' ', env('NIKNIQ_SCOPES', 'openid profile email'))),
        'user_id_path' => env('NIKNIQ_USER_ID_PATH', 'sub'),
        'email_path' => env('NIKNIQ_EMAIL_PATH', 'email'),
        'name_path' => env('NIKNIQ_NAME_PATH', 'name'),
        'email_verified_path' => env('NIKNIQ_EMAIL_VERIFIED_PATH', 'email_verified'),
    ],

];
