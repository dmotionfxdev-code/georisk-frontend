<?php

namespace App\DTOs;

use App\Enums\PermissionCode;
use App\Enums\RoleName;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * The decoded claims of the FastAPI-issued access token — id, tenant,
 * role, and the role's full permission list, all read directly off the
 * token itself (Wave 0 spec §6: "the JWT already carries the effective
 * permission grant, no client-side ROLE_PERMISSIONS mirror needed").
 * This IS the "user" as far as Laravel's Auth facade is concerned —
 * there is no Eloquent model behind it.
 */
final readonly class AuthenticatedUserDto implements Authenticatable
{
    /**
     * @param  list<string>  $rawPermissions  the token's own permissions claim, verbatim
     */
    public function __construct(
        public string $id,
        public string $tenantId,
        public string $email,
        public RoleName $role,
        public array $rawPermissions,
        public string $accessToken,
        public string $refreshToken,
    ) {
    }

    public function hasPermission(PermissionCode $code): bool
    {
        return in_array($code->value, $this->rawPermissions, strict: true);
    }

    // --- Illuminate\Contracts\Auth\Authenticatable -------------------------

    public function getAuthIdentifierName(): string
    {
        return 'id';
    }

    public function getAuthIdentifier(): string
    {
        return $this->id;
    }

    public function getAuthPasswordName(): string
    {
        return 'password';
    }

    public function getAuthPassword(): string
    {
        return ''; // no local password — FastAPI owns credentials entirely
    }

    public function getRememberToken(): string
    {
        return '';
    }

    public function setRememberToken($value): void
    {
        // no-op — "remember me" is out of scope for Wave 0
    }

    public function getRememberTokenName(): string
    {
        return '';
    }
}
