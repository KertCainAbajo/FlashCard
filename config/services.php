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

    // AI flashcard generator (App\Services\Ai\GeminiCardGenerator).
    // Model codes: https://ai.google.dev/gemini-api/docs/models
    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL') ?: 'gemini-3.8-flash',
        // Used when the main model stays overloaded (HTTP 503). Set to the same value as model to disable.
        'fallback_model' => env('GEMINI_FALLBACK_MODEL') ?: 'gemini-3.6-flash',
        'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        'timeout' => (int) (env('GEMINI_TIMEOUT') ?: 120),
        'daily_limit' => (int) (env('AI_GENERATIONS_PER_DAY') ?: 10),
    ],

];
