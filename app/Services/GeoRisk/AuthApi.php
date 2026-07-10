<?php

namespace App\Services\GeoRisk;

use App\Auth\TokenStore;
use App\DTOs\AuthenticatedUserDto;
use App\Services\GeoRisk\Exceptions\ApiAuthenticationException;
use App\Services\GeoRisk\Exceptions\ApiUnavailableException;
use App\Services\GeoRisk\Exceptions\ApiValidationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * The one part of the SDK that talks to FastAPI without a bearer token —
 * login is, by definition, the request that doesn't have one yet. Kept
 * deliberately separate from ApiClient (which every other Repository
 * uses) so ApiClient can depend on AuthApi for its one-shot silent
 * refresh-on-401 without a circular dependency the other way.
 */
class AuthApi
{
    public function __construct(private readonly TokenStore $tokens)
    {
    }

    /**
     * @throws ApiValidationException
     * @throws ApiAuthenticationException
     * @throws ApiUnavailableException
     */
    public function login(string $email, string $password): AuthenticatedUserDto
    {
        try {
            $response = $this->pending()->post('/auth/token', [
                'email' => $email,
                'password' => $password,
            ]);
        } catch (ConnectionException) {
            throw new ApiUnavailableException('GeoRisk is unavailable right now — try again in a moment.');
        }

        if ($response->status() === 401 || $response->status() === 422) {
            throw new ApiAuthenticationException('That email or password isn\'t right.');
        }

        if ($response->failed()) {
            throw new ApiUnavailableException('GeoRisk is unavailable right now — try again in a moment.');
        }

        $tokens = $response->json();

        // The token itself carries no email claim — one extra call to the
        // real "current user" endpoint gets the profile the token can't.
        $email = $this->fetchEmail($tokens['access_token']);

        return $this->tokens->put($tokens['access_token'], $tokens['refresh_token'], $email);
    }

    public function logout(): void
    {
        $refreshToken = $this->tokens->refreshToken();

        if ($refreshToken !== null) {
            try {
                $this->pending()->post('/auth/logout', ['refresh_token' => $refreshToken]);
            } catch (ConnectionException) {
                // Best-effort — the session is cleared locally regardless,
                // so the user is logged out of this app either way.
            }
        }

        $this->tokens->clear();
    }

    /** One silent refresh attempt. Returns false if the refresh token itself is no longer valid. */
    public function refresh(): bool
    {
        $refreshToken = $this->tokens->refreshToken();

        if ($refreshToken === null) {
            return false;
        }

        try {
            $response = $this->pending()->post('/auth/token/refresh', ['refresh_token' => $refreshToken]);
        } catch (ConnectionException) {
            return false;
        }

        if ($response->failed()) {
            return false;
        }

        $tokens = $response->json();
        $this->tokens->updateTokens($tokens['access_token'], $tokens['refresh_token']);

        return true;
    }

    /** Live re-fetch of GET /users/me — distinct from the cheap decoded-JWT user() used for gating. */
    public function me(): array
    {
        $accessToken = $this->tokens->accessToken();

        if ($accessToken === null) {
            throw new ApiAuthenticationException('Not logged in.');
        }

        return $this->fetchProfile($accessToken);
    }

    private function fetchEmail(string $accessToken): string
    {
        return $this->fetchProfile($accessToken)['email'] ?? '';
    }

    private function fetchProfile(string $accessToken): array
    {
        try {
            $response = $this->pending()
                ->withToken($accessToken)
                ->get('/users/me');
        } catch (ConnectionException) {
            throw new ApiUnavailableException('GeoRisk is unavailable right now — try again in a moment.');
        }

        if ($response->failed()) {
            throw new ApiAuthenticationException('Session is no longer valid.');
        }

        return $response->json();
    }

    private function pending(): \Illuminate\Http\Client\PendingRequest
    {
        return Http::baseUrl(config('georisk.base_url'))
            ->timeout((float) config('georisk.timeout'))
            ->connectTimeout((float) config('georisk.connect_timeout'))
            ->acceptJson();
    }
}
