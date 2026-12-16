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

];
