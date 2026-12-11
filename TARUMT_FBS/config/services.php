<?php

/** Author: TAR UMT FBS team (M1-M4) */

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

    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
    ],

    'module_api' => [
        'key' => env('MODULE_API_KEY'),
    ],

    'facility_service' => [
        'url' => env('FACILITY_SERVICE_URL'),
    ],

    'payment_service' => [
        'url' => env('PAYMENT_SERVICE_URL'),
    ],

    'refund_service' => [
        'url' => env('REFUND_SERVICE_URL'),
    ],

    'booking_service' => [
        'url' => env('BOOKING_SERVICE_URL'),
    ],

    'member_service' => [
        'url' => env('MEMBER_SERVICE_URL'),
    ],

    'booking_noshow' => [
        'url' => env('BOOKING_NOSHOW_URL'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
