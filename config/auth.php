<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Defaults
    |--------------------------------------------------------------------------
    |
    | This app has no local `users` table (Wave 0 spec §1) — identity is
    | owned entirely by the georisk-platform FastAPI backend. The default
    | guard is `georisk`, a custom guard (App\Auth\JwtClaimsGuard) that
    | reads the current user off the FastAPI-issued JWT stored in the
    | session, not an Eloquent model.
    |
    */

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'georisk'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Guards
    |--------------------------------------------------------------------------
    |
    | The `georisk` driver is registered in AppServiceProvider via
    | Auth::extend() — see App\Auth\JwtClaimsGuard. It needs no `provider`
    | entry: JwtClaimsGuard resolves the user directly from TokenStore,
    | never from a user-provider lookup.
    |
    */

    'guards' => [
        'georisk' => [
            'driver' => 'georisk',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Providers / Password Resets
    |--------------------------------------------------------------------------
    |
    | Deliberately absent. Credentials and password resets are entirely
    | FastAPI's concern (POST /auth/token, POST /auth/password-reset/*) —
    | Laravel never stores or validates a password locally.
    |
    */

    'providers' => [],

    'passwords' => [],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
