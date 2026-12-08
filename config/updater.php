<?php

return [
    /*
    |--------------------------------------------------------------------------
    | In-Panel System Updater
    |--------------------------------------------------------------------------
    | Controls ZIP package updates from the Admin Panel (/school/settings/updates).
    | Set UPDATER_SUPERADMIN_ONLY=true on multi-tenant deployments so only
    | platform owners can apply code packages.
    */
    'enabled' => env('UPDATER_ENABLED', true),
    'superadmin_only' => env('UPDATER_SUPERADMIN_ONLY', false),

    // Optional HMAC-SHA256 secret for verifying manifest.json signatures.
    'signing_secret' => env('UPDATER_SIGNING_SECRET'),

    'default_version' => env('APP_VERSION', '1.0.0'),

    // Maximum upload size in KB (default 50 MB).
    'max_zip_kb' => (int) env('UPDATER_MAX_ZIP_KB', 51200),

    // Relative paths inside the Laravel root allowed to be written by an update ZIP.
    'allowed_prefixes' => [
        'app/',
        'config/',
        'database/migrations/',
        'database/seeders/',
        'public/css/',
        'public/js/',
        'public/images/',
        'resources/views/',
        'resources/lang/',
        'routes/',
    ],

    // Public static prefixes that must NEVER accept executable PHP/server scripts.
    'static_only_prefixes' => [
        'public/css/',
        'public/js/',
        'public/images/',
    ],

    'allowed_static_extensions' => [
        'css', 'js', 'map', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg',
        'woff', 'woff2', 'ttf', 'eot', 'otf', 'ico', 'json', 'txt',
    ],

    // Exact relative files allowed outside directories above.
    'allowed_exact_files' => [
        'bootstrap/app.php',
    ],

    // Paths strictly forbidden regardless of prefix rules.
    'forbidden_patterns' => [
        '.env',
        '.git',
        '.htaccess',
        'storage/',
        'bootstrap/cache/',
        'vendor/',
        'node_modules/',
        'phpunit.xml',
    ],
];
