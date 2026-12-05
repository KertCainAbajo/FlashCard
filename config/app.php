<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'ACADECARDS'),

    /*
    |--------------------------------------------------------------------------
    | Operator and contact details
    |--------------------------------------------------------------------------
    |
    | Shown on the Privacy Policy and Terms of Use pages. Set them in .env
    | before going live: who runs the site and where users can reach you
    | about their data (required by the Data Privacy Act of 2012).
    |
    */

    'operator' => env('APP_OPERATOR', 'The ACADECARDS team'),

    'contact_email' => env('APP_CONTACT_EMAIL'),

    'legal_updated' => env('APP_LEGAL_UPDATED', '2026-12-05'),

    // Storage caps per account (see App\Support\Quota). Items in the Trash count too.
    'limits' => [
        'reviewers' => (int) env('MAX_REVIEWERS_PER_USER', 300),
        'cards' => (int) env('MAX_CARDS_PER_USER', 20000),
    ],

    // Behind a hosting proxy or load balancer (e.g. Render: "*"), trust it so the app sees the
    // visitor's real IP address (for rate limits) and that the request was https.
    // Comma-separated IPs/ranges, or "*". Leave empty when visitors connect to PHP directly.
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    // Requests per minute to the whole site, per signed-in user or per guest IP address
    // (see AppServiceProvider). Livewire actions count as requests too.
    'rate_limits' => [
        'user' => (int) env('RATE_LIMIT_USER_PER_MINUTE', 300),
        'guest' => (int) env('RATE_LIMIT_GUEST_PER_MINUTE', 120),
    ],

    // php artisan db:seed puts the demo reviewers on this account. Set it to your Google email,
    // then "Continue with Google" opens the demo account.
    'demo_user_email' => env('DEMO_USER_EMAIL', 'demo@example.com'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The timezone
    | is set to "UTC" by default as it is suitable for most use cases.
    |
    */

    'timezone' => env('APP_TIMEZONE', 'Asia/Manila'), // students are in the Philippines: days, streaks and dates follow PH time

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', '')),
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache", "array"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
