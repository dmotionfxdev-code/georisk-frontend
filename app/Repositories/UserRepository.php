<?php

namespace App\Repositories;

use App\DTOs\CursorPageDto;
use App\DTOs\UserDto;
use App\Enums\RoleName;
use App\Services\GeoRisk\ApiClientContract;

/** One method per API-contract row — mirrors AssessmentRepository's shape (Wave 0 spec §5). */
class UserRepository
{
    public function __construct(private readonly ApiClientContract $client)
    {
    }

    /** GET /users — user:view, cursor-paginated. */
    public function list(?string $cursor = null, int $limit = 25): CursorPageDto
    {
        $response = $this->client->get('/users', array_filter([
            'cursor' => $cursor,
            'limit' => $limit,
        ]));

        return CursorPageDto::fromArray($response, UserDto::fromArray(...));
    }

    /** GET /users/{id} — user:view. */
    public function find(string $id): UserDto
    {
        return UserDto::fromArray($this->client->get("/users/{$id}"));
    }

    /** GET /users/me — no special permission; any authenticated user reads their own profile. */
    public function me(): UserDto
    {
        return UserDto::fromArray($this->client->get('/users/me'));
    }

    /** POST /users/me/password — no special permission; any authenticated user changes their own password. */
    public function changeOwnPassword(string $currentPassword, string $newPassword): void
    {
        $this->client->post('/users/me/password', [
            'current_password' => $currentPassword,
            'new_password' => $newPassword,
        ]);
    }

    /** POST /users — user:invite. */
    public function invite(string $email, RoleName $role): UserDto
    {
        $response = $this->client->post('/users', [
            'email' => $email,
            'role_name' => $role->value,
        ]);

        return UserDto::fromArray($response['user']);
    }

    /** POST /users/{id}/actions/change-role — user:manage_role. */
    public function changeRole(string $id, RoleName $role): UserDto
    {
        return UserDto::fromArray($this->client->post("/users/{$id}/actions/change-role", [
            'role_name' => $role->value,
        ]));
    }

    /** POST /users/{id}/actions/suspend — user:manage_status. */
    public function suspend(string $id): UserDto
    {
        return UserDto::fromArray($this->client->post("/users/{$id}/actions/suspend"));
    }

    /** POST /users/{id}/actions/reactivate — user:manage_status. */
    public function reactivate(string $id): UserDto
    {
        return UserDto::fromArray($this->client->post("/users/{$id}/actions/reactivate"));
    }

    /** POST /users/{id}/actions/deactivate — user:manage_status. */
    public function deactivate(string $id): UserDto
    {
        return UserDto::fromArray($this->client->post("/users/{$id}/actions/deactivate"));
    }
}
