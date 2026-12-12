<?php
// Copy to config.php (gitignored) and edit. On production put config.php in the app root
// (e.g. /home/<cpuser>/ycab/config.php) — it is never overwritten by deploys.
// Defaults below match the local Docker setup in docker-compose.yml.
return [
    'app_env'   => 'local',                 // 'local' or 'production'
    'base_url'  => 'http://localhost:8090', // prod: https://inspect.thefinalleap.top

    'db' => [
        'host' => 'db',          // Docker service name; prod usually 'localhost'
        'port' => 3306,
        'name' => 'ycab',        // prod: <cpuser>_ycab
        'user' => 'ycab',        // prod: <cpuser>_ycab
        'pass' => 'ycab',        // prod: strong password from cPanel » MySQL Databases
    ],

    // Absolute path, OUTSIDE the web root on production (e.g. /home/<cpuser>/ycab/storage)
    'storage_path' => __DIR__ . '/storage',

    // Secret for /health.php?key=... — use a long random string in production
    'health_key' => 'local-health-key',

    'max_upload_mb'   => 8,   // per photo, before server re-encode
    'max_photos_per_category' => 15,
    'share_link_days' => 14,  // signed report links expire after this

    // F08 public pre-check
    'precheck_notify_email' => '',  // who is emailed about a new pre-check (empty = no email)
    'company_whatsapp'      => '',  // digits with country code, e.g. 919800000000 (empty = button hidden)
    'privacy_url'           => '',  // privacy notice linked from the consent box

    // F18 AI photo check. Worker cron: */3 * * * * php <app>/scripts/ai_worker.php
    'ai' => [
        'provider'       => 'fake',   // 'fake' (no network), 'off', or a real adapter (none yet, ADR-0007)
        'api_key'        => '',
        'model'          => '',
        'daily_cap'      => 300,      // provider calls per day
        'per_minute'     => 15,
        'inline_timeout' => 8,        // seconds the customer's page waits
        'fake_scenario'  => 'all_ok', // all_ok | insufficient | contradiction | error
    ],

    // F02 geocoding (verify provider usage policy before go-live)
    'geocoder' => [
        'provider'   => 'nominatim',             // 'nominatim' or 'google'
        'google_key' => '',
        'user_agent' => 'YCAB-Inspection/1.0 (info@yogacleanair.com)',
    ],
];
