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

    'whatsapp' => [
        'store_number' => env('WHATSAPP_STORE_NUMBER', '6281374740686'),
        'api_url' => env('WHATSAPP_API_URL', 'https://api.whatsapp.com/send'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', '/auth/google/callback'),
    ],

    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
    ],

    'payment_accounts' => [
        'qris_nmid' => env('STORE_QRIS_NMID', 'ID1020260918442'),
        'qris_merchant' => env('STORE_QRIS_MERCHANT', 'REVPICTURES MEDAN'),
        'bca' => [
            'bank' => 'BCA',
            'account_number' => env('STORE_BANK_BCA_NO', '0228-1940-88'),
            'account_name' => env('STORE_BANK_BCA_NAME', 'REVPICTURES MEDAN'),
        ],
        'mandiri' => [
            'bank' => 'Mandiri',
            'account_number' => env('STORE_BANK_MANDIRI_NO', '106-00-1940882-1'),
            'account_name' => env('STORE_BANK_MANDIRI_NAME', 'REVPICTURES MEDAN'),
        ],
        'bni' => [
            'bank' => 'BNI',
            'account_number' => env('STORE_BANK_BNI_NO', '0884-1940-22'),
            'account_name' => env('STORE_BANK_BNI_NAME', 'REVPICTURES MEDAN'),
        ],
        'bri' => [
            'bank' => 'BRI',
            'account_number' => env('STORE_BANK_BRI_NO', '0053-01-001940-56-8'),
            'account_name' => env('STORE_BANK_BRI_NAME', 'REVPICTURES MEDAN'),
        ],
    ],

];
