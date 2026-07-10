<?php

use App\Auth\TokenStore;
use App\Enums\RoleName;
use App\Services\GeoRisk\AuthApi;
use Illuminate\Support\Facades\Http;

it('logs out by calling the backend and clearing the local session regardless', function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view']);

    Http::fake(['*/auth/logout' => Http::response(null, 204)]);

    app(AuthApi::class)->logout();

    Http::assertSent(fn ($request) => str_contains($request->url(), '/auth/logout'));
    expect(app(TokenStore::class)->user())->toBeNull();
});

it('still clears the local session even if the backend is unreachable', function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view']);

    Http::fake(['*/auth/logout' => fn () => throw new \Illuminate\Http\Client\ConnectionException('refused')]);

    app(AuthApi::class)->logout();

    expect(app(TokenStore::class)->user())->toBeNull();
});

it('performs exactly one silent refresh and updates the stored token pair', function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view']);

    $newAccessToken = georiskJwt('t', 'u', RoleName::Analyst, ['assessment:view']);

    Http::fake([
        '*/auth/token/refresh' => Http::response([
            'access_token' => $newAccessToken,
            'refresh_token' => 'brand-new-refresh-token',
            'token_type' => 'bearer',
            'expires_in' => 28800,
        ], 200),
    ]);

    $ok = app(AuthApi::class)->refresh();

    expect($ok)->toBeTrue();
    expect(app(TokenStore::class)->accessToken())->toBe($newAccessToken);
    expect(app(TokenStore::class)->refreshToken())->toBe('brand-new-refresh-token');
});

it('reports refresh failure honestly rather than throwing', function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view']);

    Http::fake(['*/auth/token/refresh' => Http::response(['detail' => 'invalid refresh token'], 401)]);

    expect(app(AuthApi::class)->refresh())->toBeFalse();
});
