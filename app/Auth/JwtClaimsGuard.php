<?php

namespace App\Auth;

use App\DTOs\AuthenticatedUserDto;
use Illuminate\Contracts\Auth\Guard;

/**
 * Backs Laravel's Auth facade with the FastAPI-issued JWT instead of an
 * Eloquent `users` table — there isn't one (Wave 0 spec §1: one source of
 * truth for identity, the georisk-platform backend). `Auth::user()` /
 * `auth()->check()` / `@auth`/`@can` all work exactly as normal; they're
 * just reading from `TokenStore`'s decoded claims instead of a database
 * row.
 */
class JwtClaimsGuard implements Guard
{
    private ?AuthenticatedUserDto $user = null;

    private bool $resolved = false;

    public function __construct(private readonly TokenStore $tokens)
    {
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function guest(): bool
    {
        return ! $this->check();
    }

    public function user(): ?AuthenticatedUserDto
    {
        if (! $this->resolved) {
            $this->user = $this->tokens->user();
            $this->resolved = true;
        }

        return $this->user;
    }

    public function id(): int|string|null
    {
        return $this->user()?->id;
    }

    public function validate(array $credentials = []): bool
    {
        // Credential validation happens against FastAPI's /auth/token,
        // never locally — see AuthApi::login(). This guard only ever
        // reads an already-issued token.
        return false;
    }

    public function hasUser(): bool
    {
        return $this->user() !== null;
    }

    public function setUser(\Illuminate\Contracts\Auth\Authenticatable $user): void
    {
        if ($user instanceof AuthenticatedUserDto) {
            $this->user = $user;
            $this->resolved = true;
        }
    }
}
