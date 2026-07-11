<?php

use App\Livewire\Auth\LoginPage;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

it('logs in and redirects to the dashboard on a real-shaped success response', function () {
    Http::fake([
        '*/auth/token' => Http::response([
            'access_token' => georiskJwt('tenant-1', 'user-1', \App\Enums\RoleName::Owner, ['assessment:view']),
            'refresh_token' => 'a-refresh-token',
            'token_type' => 'bearer',
            'expires_in' => 28800,
        ], 200),
        '*/users/me' => Http::response([
            'id' => 'user-1',
            'tenant_id' => 'tenant-1',
            'email' => 'owner@novarex.test',
            'role_name' => 'OWNER',
            'status' => 'ACTIVE',
            'created_at' => now()->toISOString(),
            'updated_at' => now()->toISOString(),
            'last_login_at' => null,
        ], 200),
    ]);

    Livewire::test(LoginPage::class)
        ->set('form.email', 'owner@novarex.test')
        ->set('form.password', 'DevPassword123!')
        ->call('submit')
        ->assertRedirect(route('dashboard'));
});

it('shows the backend\'s own message on a 401 and does not redirect', function () {
    Http::fake([
        '*/auth/token' => Http::response(['detail' => 'Incorrect email or password'], 401),
    ]);

    Livewire::test(LoginPage::class)
        ->set('form.email', 'owner@novarex.test')
        ->set('form.password', 'wrong-password')
        ->call('submit')
        ->assertNoRedirect()
        ->assertSet('bannerError', "That email or password isn't right.");
});

it('validates required fields before ever calling the API', function () {
    Http::fake();

    Livewire::test(LoginPage::class)
        ->set('form.email', '')
        ->set('form.password', '')
        ->call('submit')
        ->assertHasErrors(['form.email', 'form.password']);

    Http::assertNothingSent();
});

it('shows an honest unavailable message when the backend cannot be reached', function () {
    Http::fake([
        '*/auth/token' => fn () => throw new \Illuminate\Http\Client\ConnectionException('Connection refused'),
    ]);

    Livewire::test(LoginPage::class)
        ->set('form.email', 'owner@novarex.test')
        ->set('form.password', 'DevPassword123!')
        ->call('submit')
        ->assertNoRedirect()
        ->assertSet('bannerError', 'GeoRisk is unavailable right now — try again in a moment.');
});

it('shows an honest, actionable message instead of crashing when GEORISK_JWT_SECRET does not match the real backend (RC2 live-verification finding)', function () {
    // Reproduces exactly what was found live against the real Render
    // backend: real credentials, a real 200 + a real access token issued
    // by the backend — but this app's own configured GEORISK_JWT_SECRET
    // doesn't match the secret that token was actually signed with.
    // Before this fix, Firebase\JWT\SignatureInvalidException propagated
    // uncaught (a raw Livewire 500); confirmed via storage/logs/laravel.log
    // during that live run before this test/fix were written.
    $tokenSignedWithAWrongSecret = \Firebase\JWT\JWT::encode([
        'sub' => 'user-1', 'tenant_id' => 'tenant-1', 'role' => 'OWNER',
        'permissions' => [], 'type' => 'access',
        'iat' => now()->timestamp, 'exp' => now()->addHours(8)->timestamp,
        'jti' => (string) \Illuminate\Support\Str::uuid(),
    ], 'a-completely-different-secret-than-this-apps-own-config', config('georisk.jwt_algo'));

    Http::fake([
        '*/auth/token' => Http::response([
            'access_token' => $tokenSignedWithAWrongSecret,
            'refresh_token' => 'a-refresh-token',
            'token_type' => 'bearer',
            'expires_in' => 28800,
        ], 200),
        '*/users/me' => Http::response([
            'id' => 'user-1', 'tenant_id' => 'tenant-1', 'email' => 'owner@novarex.test',
            'role_name' => 'OWNER', 'status' => 'ACTIVE', 'created_at' => now()->toISOString(),
            'updated_at' => now()->toISOString(), 'last_login_at' => null,
        ], 200),
    ]);

    Livewire::test(LoginPage::class)
        ->set('form.email', 'owner@novarex.test')
        ->set('form.password', 'DevPassword123!')
        ->call('submit')
        ->assertNoRedirect()
        ->assertSet('bannerError', fn ($message) => str_contains($message, 'GEORISK_JWT_SECRET'));
});
