<?php

namespace App\Services\GeoRisk;

use App\Auth\TokenStore;
use App\DTOs\AuthenticatedUserDto;
use App\DTOs\TenantDto;
use App\DTOs\UserDto;
use App\Services\GeoRisk\Exceptions\ApiAuthenticationException;
use App\Services\GeoRisk\Exceptions\ApiUnavailableException;
use App\Services\GeoRisk\Exceptions\ApiValidationException;
use Firebase\JWT\BeforeValidException;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\SignatureInvalidException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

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

        try {
            return $this->tokens->put($tokens['access_token'], $tokens['refresh_token'], $email);
        } catch (SignatureInvalidException|ExpiredException|BeforeValidException|UnexpectedValueException $e) {
            // The backend authenticated the real credentials and issued a
            // real token — this app just can't verify its signature
            // locally, meaning GEORISK_JWT_SECRET/GEORISK_JWT_ALGO in this
            // app's own .env don't match the backend's real signing
            // secret/algorithm (a deployment misconfiguration, not a user
            // error). Previously this propagated as an uncaught exception
            // (a raw 500); now it's an honest, actionable message instead.
            throw new ApiAuthenticationException(
                'This app cannot verify the backend\'s session token — GEORISK_JWT_SECRET (or GEORISK_JWT_ALGO) in this deployment\'s configuration does not match the backend\'s own signing secret. Contact your administrator. ('.$e->getMessage().')',
            );
        }
    }

    /**
     * Production Readiness wave — POST /tenants, the one public,
     * unauthenticated write endpoint (real backend docstring: "the one
     * deliberate exception to every other mutation requiring auth").
     * Real fields only — the backend's `RegisterTenantRequest` has no
     * administrator-name/country/timezone/plan field at all (confirmed by
     * reading identity/interface/schemas.py directly), so none of those
     * are collected or sent; there is nothing real to persist them into.
     * Every tenant this creates is, by construction, on the platform's
     * only plan — there is no billing/plan concept anywhere in this
     * backend to have chosen a different one from.
     *
     * @return array{tenant: TenantDto, owner: UserDto}
     * @throws ApiValidationException
     * @throws ApiUnavailableException
     */
    public function register(
        string $tenantName,
        string $tenantEmail,
        string $tenantPhone,
        string $tenantAddress,
        string $ownerEmail,
        string $ownerPassword,
    ): array {
        try {
            $response = $this->pending()->post('/tenants', [
                'name' => $tenantName,
                'tenant_email' => $tenantEmail,
                'tenant_phone' => $tenantPhone,
                'tenant_address' => $tenantAddress,
                'owner_email' => $ownerEmail,
                'owner_password' => $ownerPassword,
            ]);
        } catch (ConnectionException) {
            throw new ApiUnavailableException('GeoRisk is unavailable right now — try again in a moment.');
        }

        if ($response->status() === 422 || $response->status() === 400) {
            throw $this->validationException($response);
        }

        if ($response->status() === 429) {
            throw new ApiUnavailableException('Too many registration attempts — try again in a few minutes.');
        }

        if ($response->failed()) {
            throw new ApiUnavailableException('GeoRisk is unavailable right now — try again in a moment.');
        }

        $body = $response->json();

        return [
            'tenant' => TenantDto::fromArray($body['tenant']),
            'owner' => UserDto::fromArray($body['owner']),
        ];
    }

    /**
     * POST /auth/password-reset/request — always a generic 202, whether or
     * not the email is registered (the real backend's own anti-enumeration
     * hardening; see handlers_auth.py). Never reveal which is which here either.
     */
    public function requestPasswordReset(string $email): void
    {
        try {
            $this->pending()->post('/auth/password-reset/request', ['email' => $email]);
        } catch (ConnectionException) {
            throw new ApiUnavailableException('GeoRisk is unavailable right now — try again in a moment.');
        }
    }

    /** POST /auth/password-reset/confirm — a real, single-use reset token + new password. */
    public function confirmPasswordReset(string $resetToken, string $newPassword): void
    {
        try {
            $response = $this->pending()->post('/auth/password-reset/confirm', [
                'reset_token' => $resetToken,
                'new_password' => $newPassword,
            ]);
        } catch (ConnectionException) {
            throw new ApiUnavailableException('GeoRisk is unavailable right now — try again in a moment.');
        }

        if ($response->status() === 422 || $response->status() === 400) {
            throw $this->validationException($response);
        }

        if ($response->failed()) {
            throw new ApiUnavailableException('GeoRisk is unavailable right now — try again in a moment.');
        }
    }

    /**
     * A 400/422 from this backend has two real shapes: FastAPI/Pydantic's
     * own request-schema validation (`detail` is a list of {loc, msg}
     * objects) or a domain-level guard rejection (`detail` is a plain
     * string — georisk-platform's own error_handling.py
     * `_problem_response`). Handling only the list shape would silently
     * discard the real, specific rejection message in the string case.
     */
    private function validationException(Response $response): ApiValidationException
    {
        $body = $response->json() ?? [];
        $detail = $body['detail'] ?? null;

        if (is_string($detail)) {
            return new ApiValidationException($detail, []);
        }

        $errors = [];
        foreach ($detail ?? [] as $item) {
            if (! is_array($item)) {
                continue;
            }
            $loc = $item['loc'] ?? ['field'];
            $errors[end($loc)][] = $item['msg'] ?? 'Invalid value.';
        }

        return new ApiValidationException('Validation failed.', $errors);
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
