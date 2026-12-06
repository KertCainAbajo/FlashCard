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
        // Tried when the models above have used up their free quota (HTTP 429): Google counts the
        // quota per model, and Flash-Lite allows many more requests per day. Comma-separated;
        // names Google does not offer are skipped. Exact names: AI Studio → Rate limits.
        'quota_fallback_models' => array_values(array_filter(array_map('trim', explode(',', (string) env('GEMINI_QUOTA_FALLBACK_MODELS', 'gemini-3.1-flash-lite'))))),
        // How long the model thinks before writing (minimal, low, medium, high). Low keeps long card
        // lists fast. Set GEMINI_THINKING_LEVEL to empty ("") for a model that rejects this setting.
        'thinking_level' => env('GEMINI_THINKING_LEVEL', 'low'),
        'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        // Seconds for one request. Students ask for 150+ cards, which the AI writes in one go
        // (one request = one unit of free quota, however many cards), so allow several minutes...
        'timeout' => (int) (env('GEMINI_TIMEOUT') ?: 480),
        // ...and for the whole generation, including retries and the fallback model.
        'total_timeout' => (int) (env('GEMINI_TOTAL_TIMEOUT') ?: 540),
        // Largest request body (MB) of files sent inline. Base64 makes files 4/3 bigger,
        // so 20 MB fits about 15 MB of files. Photos are shrunk first; PDFs are not.
        'max_request_mb' => (int) (env('GEMINI_MAX_REQUEST_MB') ?: 20),
        // Generations per user per 24 hours. 0 (the default) = unlimited.
        // On a public site, a cap (e.g. 20) stops one account from running up the API bill.
        'daily_limit' => (int) env('AI_GENERATIONS_PER_DAY', 0),
    ],

    // "Continue with Google", the only way to sign in (App\Http\Controllers\GoogleAuthController).
    // Create the client at https://console.cloud.google.com/apis/credentials (OAuth client ID, type Web application)
    // and add APP_URL/auth/google/callback as an authorized redirect URI.
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', '/auth/google/callback'),
    ],

];
