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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],
    'custom' => [
        'jwt' => env('JWT_SECRET'),
    ],
    'api_ticket_soft' => env('EXPORT_API_TICKET_SOFT'),
    'api_old_back' => env('EXPORT_API_OLD_BACK'),
    'app_url' => env('APP_URL'),
    'ticket_soft_url' => env('APP_TICKET_SOFT'),
    'telegram_token' => env('TELEGRAM'),
    'telephone_ip' => [
        "url" =>env('TELEPHONE_IP_URL'),
        "token" =>env('TELEPHONE_IP_TOKEN')
        ],
    't_bank' => [
        "key" =>env('TERMINAL_KEY'),
        "password" =>env('TERMINAL_PASSWORD'),
        "terminal_url" =>env('TERMINAL_URL')
        ],
    't_bank_pushkin' => [
        "key" => env('PUSHKIN_TERMINAL_KEY'),
        "password" => env('PUSHKIN_TERMINAL_PASSWORD'),
        "terminal_url" => env('PUSHKIN_TERMINAL_URL')
    ],
    'pro_culture' => [
        'url' => env('PRO_CULTURE_URL'),
        'token' => env('PRO_CULTURE_TOKEN'),
        'org_id' => env('PRO_CULTURE_ORG_ID'),
        'place_id' => env('PRO_CULTURE_PLACE_ID'),
        'site_url' => env('PRO_CULTURE_SITE_URL'),
    ],
    'vtb_registry' => [
        'url' => env('VTB_REGISTRY_URL'),
        'token' => env('VTB_REGISTRY_TOKEN'),
    ],
    'key_crypt' => env('KEY_CRYPT'),
    'url_qr' => env('URL_QR'),
    'url_generate_qr' => env('URL_GENERATE_QR'),
    'success_url' => env('SUCCESS_URL'),
    'notification_url' => env('NOTIFICATION_URL'),
    'dev_url' => env('DEV'),
    'public_pay_user_id' => env('PUBLIC_PAY_USER_ID'),
    'notification' =>  [
        "url" =>env('NOTIFICATION_SERVICE_URL'),
        "login" =>env('NOTIFICATION_SERVICE_LOGIN'),
        "password" =>env('NOTIFICATION_SERVICE_PASSWORD')
    ],
];
