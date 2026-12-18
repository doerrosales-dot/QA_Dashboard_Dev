<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Suite execution mode
    |--------------------------------------------------------------------------
    |
    | When true, runner tiles and scheduled jobs execute the in-app simulation
    | catalog (QaDeployCheckPlan) instead of spawning real pnpm/Playwright
    | processes. Keep this true until a worker host with the PSLite frontend
    | checkout is wired. The UI always labels simulation mode clearly.
    |
    */

    'simulation_mode' => filter_var(env('QA_SIMULATION_MODE', true), FILTER_VALIDATE_BOOL),

    /*
    |--------------------------------------------------------------------------
    | Demo seed on boot
    |--------------------------------------------------------------------------
    |
    | When true, docker-entrypoint / deploy hooks may run QaPilotSeeder once
    | for empty databases. Request handlers never seed automatically.
    |
    */

    'seed_demo_on_boot' => filter_var(env('SEED_DEMO_DATA', false), FILTER_VALIDATE_BOOL),

    /*
    |--------------------------------------------------------------------------
    | Pass-rate alert threshold
    |--------------------------------------------------------------------------
    */

    'pass_rate_alert_threshold' => (float) env('QA_PASS_RATE_ALERT_THRESHOLD', 99.0),

    /*
    |--------------------------------------------------------------------------
    | Target environments (live worker HTTP probes)
    |--------------------------------------------------------------------------
    |
    | `live` is the primary live target (often an internal IP on lab units).
    | `live_www` is the public production hostname for side-by-side comparison.
    |
    */

    'environments' => [
        'local' => env('QA_ENV_LOCAL_URL', 'http://localhost:3000'),
        'dev' => env('QA_ENV_DEV_URL', 'http://dev.lite.plumbersstock.com'),
        'live' => env('QA_ENV_LIVE_URL', 'https://www.plumbersstock.com'),
        'live_www' => env('QA_ENV_LIVE_WWW_URL', 'https://www.plumbersstock.com'),
    ],

    'environment_labels' => [
        'local' => 'Local',
        'dev' => 'Dev / Staging',
        'live' => 'Live (internal)',
        'live_www' => 'Live (www)',
    ],

    /*
    |--------------------------------------------------------------------------
    | Live suite worker
    |--------------------------------------------------------------------------
    |
    | When live mode is active and QA_WORKER_CWD points at a PSLite checkout,
    | runners execute the real pnpm suites (test:deploy, Playwright, SEO, PDF).
    | If cwd is missing, the desk falls back to HTTP probes.
    |
    */

    'worker' => [
        'cwd' => env('QA_WORKER_CWD'),
        'connect_timeout' => (float) env('QA_WORKER_CONNECT_TIMEOUT', 3),
        'timeout' => (float) env('QA_WORKER_TIMEOUT', 12),
        'process_timeout' => (int) env('QA_WORKER_PROCESS_TIMEOUT', 1800),
        // When true (or when the target host is a raw IP), HTTP probes and pnpm
        // children skip TLS certificate name checks. Needed for internal live
        // hosts like https://192.168.x.x that serve a www.* certificate.
        'insecure_ssl' => filter_var(env('QA_WORKER_INSECURE_SSL', false), FILTER_VALIDATE_BOOL),
        // Absolute path to node.exe (or its directory). Apache/PHP often lacks the
        // interactive-shell PATH that includes Node — without this, pnpm fails with
        // "'node' is not recognized" and the desk may reuse a stale deploy-check report.
        'node_bin' => env('QA_WORKER_NODE_BIN'),
        // Extra PATH directories (Windows: semicolon-separated) prepended for pnpm children.
        'path_prepend' => env('QA_WORKER_PATH_PREPEND'),
    ],

];
