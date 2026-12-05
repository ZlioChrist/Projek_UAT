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

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', env('APP_URL').'/auth/google/callback'),
    ],

    'cloudflare' => [
        'account_id' => env('CLOUDFLARE_ACCOUNT_ID'),
        'api_token' => env('CLOUDFLARE_API_TOKEN'),
        'chat_model' => env('CLOUDFLARE_AI_CHAT_MODEL', '@cf/qwen/qwen3.8-27b'),
        'image_model' => env('CLOUDFLARE_AI_IMAGE_MODEL', '@cf/black-forest-labs/flux-1-schnell'),
        'image_edit_model' => env('CLOUDFLARE_AI_IMAGE_EDIT_MODEL', '@cf/black-forest-labs/flux-2-klein-4b'),
    ],

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'search_model' => env('GEMINI_CAFE_SEARCH_MODEL', 'gemini-3.5-flash-lite'),
    ],

    'osrm' => [
        'url' => env('OSRM_ROUTING_URL', 'https://router.project-osrm.org'),
    ],

    'meta_whatsapp' => [
        'access_token' => env('META_WHATSAPP_ACCESS_TOKEN'),
        'phone_number_id' => env('META_WHATSAPP_PHONE_NUMBER_ID'),
        'otp_template' => env('META_WHATSAPP_OTP_TEMPLATE'),
        'graph_version' => env('META_WHATSAPP_GRAPH_VERSION', 'v23.0'),
    ],

    'wadahngopi' => [
        'ca_bundle' => env('WADAHNGOPI_CA_BUNDLE'),
    ],

];
