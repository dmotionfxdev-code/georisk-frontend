<?php

namespace App\Auth;

use App\DTOs\AuthenticatedUserDto;
use App\Enums\RoleName;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Session;

/**
 * Where the FastAPI-issued token pair actually lives: Laravel's own
 * server-side session store (SESSION_DRIVER=file, SESSION_ENCRYPT=true) —
 * never localStorage, so a stolen-XSS payload can't lift a usable token
 * (Wave 0 spec §5). Decoding here is for reading claims (role, tenant,
 * permissions) for UI gating; the FastAPI backend is still the one
 * enforcing every real permission check on every actual API call.
 */
class TokenStore
{
    private const SESSION_KEY = 'georisk.tokens';

    public function put(string $accessToken, string $refreshToken, string $email): AuthenticatedUserDto
    {
        $user = $this->decode($accessToken, $refreshToken, $email);

        Session::put(self::SESSION_KEY, [
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'email' => $email,
        ]);

        return $user;
    }

    public function accessToken(): ?string
    {
        return Session::get(self::SESSION_KEY.'.access_token');
    }

    public function refreshToken(): ?string
    {
        return Session::get(self::SESSION_KEY.'.refresh_token');
    }

    /** Called after a silent refresh swaps in a new token pair — email carries over unchanged. */
    public function updateTokens(string $accessToken, string $refreshToken): void
    {
        Session::put(self::SESSION_KEY.'.access_token', $accessToken);
        Session::put(self::SESSION_KEY.'.refresh_token', $refreshToken);
    }

    public function user(): ?AuthenticatedUserDto
    {
        $accessToken = $this->accessToken();
        $refreshToken = $this->refreshToken();
        $email = Session::get(self::SESSION_KEY.'.email');

        if ($accessToken === null || $refreshToken === null) {
            return null;
        }

        try {
            return $this->decode($accessToken, $refreshToken, $email ?? '');
        } catch (\Throwable) {
            // Expired/invalid signature — treat as logged out rather than
            // crashing the request; the caller (guard) forces re-login.
            return null;
        }
    }

    public function clear(): void
    {
        Session::forget(self::SESSION_KEY);
    }

    private function decode(string $accessToken, string $refreshToken, string $email): AuthenticatedUserDto
    {
        $claims = (array) JWT::decode(
            $accessToken,
            new Key(config('georisk.jwt_secret'), config('georisk.jwt_algo')),
        );

        return new AuthenticatedUserDto(
            id: $claims['sub'],
            tenantId: $claims['tenant_id'],
            email: $email,
            role: RoleName::from($claims['role']),
            rawPermissions: $claims['permissions'],
            accessToken: $accessToken,
            refreshToken: $refreshToken,
        );
    }
}
