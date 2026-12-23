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
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],
    'openai' => [
        'key' => env('OPENAI_API_KEY'),
        'wod_model' => env('OPENAI_WOD_MODEL', 'gpt-4o-mini'),
    ],
    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'wod_model' => env('GEMINI_WOD_MODEL', 'gemini-3.1-flash-lite'),
    ],
    'wod_ai' => [
        'provider' => env('WOD_AI_PROVIDER', 'gemini'),
    ],
  'stripe' => [
        'secret' => env('STRIPE_SECRET'),
        'key' => env('STRIPE_KEY'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'connect_webhook_secret' => env('STRIPE_CONNECT_WEBHOOK_SECRET'),
        'connect_account_type' => env('STRIPE_CONNECT_ACCOUNT_TYPE', 'express'),
        'application_fee_percent' => env('STRIPE_APPLICATION_FEE_PERCENT'),
    ],



];
