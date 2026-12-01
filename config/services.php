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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'employee_api' => [
        'url' => env('EMPLOYEE_API_URL'),
        'sso_secret' => env('EMPLOYEE_API_SSO_SECRET'),
        'this_project_uuid' => env('EMPLOYEE_API_PROJECT_UUID'),
        'portal_url' => env('EMPLOYEE_PORTAL_URL'),
    ],

    'login_bypass' => [
        'key' => env('LOGIN_BYPASS_KEY'),
    ],

    'integration' => [
        'api_key' => env('INTEGRATION_API_KEY'),
    ],



];
