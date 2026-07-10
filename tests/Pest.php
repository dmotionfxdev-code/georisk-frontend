<?php

use App\Enums\RoleName;
use Firebase\JWT\JWT;
use Illuminate\Support\Str;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
*/

pest()->extend(TestCase::class)->in('Feature', 'Unit');

/*
|--------------------------------------------------------------------------
| GeoRisk auth test helper
|--------------------------------------------------------------------------
|
| There is no local `users` table to factory a test user from — identity
| lives entirely in the FastAPI backend (Wave 0 spec §1). Test auth
| instead by signing a real JWT with the same shared secret the app
| verifies against, and placing it directly in the session in the exact
| shape TokenStore itself writes — a full HTTP round trip to a live
| backend isn't needed just to prove a page renders correctly for a
| given role.
*/

function georiskJwt(string $tenantId, string $userId, RoleName $role, array $permissions): string
{
    return JWT::encode([
        'sub' => $userId,
        'tenant_id' => $tenantId,
        'role' => $role->value,
        'permissions' => $permissions,
        'type' => 'access',
        'iat' => now()->timestamp,
        'exp' => now()->addHours(8)->timestamp,
        'jti' => (string) Str::uuid(),
    ], config('georisk.jwt_secret'), config('georisk.jwt_algo'));
}

function actingAsGeoRisk(
    RoleName $role = RoleName::Owner,
    array $permissions = [],
    string $email = 'owner@novarex.test',
): void {
    $tenantId = (string) Str::uuid();
    $userId = (string) Str::uuid();

    $token = georiskJwt($tenantId, $userId, $role, $permissions);

    session([
        'georisk.tokens' => [
            'access_token' => $token,
            'refresh_token' => 'test-refresh-token',
            'email' => $email,
        ],
    ]);

}

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});
