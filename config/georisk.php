<?php

return [

    /*
    |--------------------------------------------------------------------------
    | GeoRisk API connection
    |--------------------------------------------------------------------------
    |
    | This app never talks to a database directly — every read and write
    | goes through the georisk-platform FastAPI backend over HTTP. Nothing
    | in the codebase should hardcode this URL; it always comes from here.
    |
    | RC2 default is the real production backend deployed on Render
    | (https://georisk-api-e6h7.onrender.com) — .env always wins if it sets
    | GEORISK_API_BASE_URL, this is only the fallback if it somehow doesn't.
    */

    'base_url' => env('GEORISK_API_BASE_URL', 'https://georisk-api-e6h7.onrender.com/api/v1'),

    // RC2: Render's free tier spins a dormant service back up on the next
    // request, observed taking 40+ seconds cold (confirmed directly against
    // this exact deployment — a fresh GET /health/live took 42s, the next
    // one 0.6s). The old 10s/3s dev-local defaults would abandon every
    // request that happens to hit a cold instance. If this backend is on a
    // paid, always-on Render plan instead, these can safely be lowered back
    // down — see docs/CPANEL_DEPLOYMENT_GUIDE.md's troubleshooting section.
    'timeout' => (float) env('GEORISK_API_TIMEOUT', 60),
    'connect_timeout' => (float) env('GEORISK_API_CONNECT_TIMEOUT', 10),

    // GET requests may retry once on timeout — reads are safe to repeat.
    // POST .../actions/{verb} requests are never auto-retried (Wave 0 spec
    // §5): the backend's command handlers aren't guaranteed idempotent.
    'retry_times' => (int) env('GEORISK_API_RETRY_TIMES', 1),
    'retry_sleep_ms' => (int) env('GEORISK_API_RETRY_SLEEP_MS', 200),

    /*
    |--------------------------------------------------------------------------
    | JWT verification
    |--------------------------------------------------------------------------
    |
    | The access token is issued by the FastAPI backend at login and never
    | re-issued here. Laravel decodes + verifies it locally (same shared
    | secret as the backend's own jwt_secret_key) purely to read the role/
    | permissions/tenant claims for its own UI gating — the FastAPI backend
    | is still the one enforcing every real permission check on every
    | actual API call, regardless of what this decode produces.
    */

    'jwt_secret' => env('GEORISK_JWT_SECRET', 'dev-only-insecure-secret-change-me'),
    'jwt_algo' => env('GEORISK_JWT_ALGO', 'HS256'),

];
