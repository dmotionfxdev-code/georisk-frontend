<?php

namespace App\DTOs;

use App\Enums\RoleName;
use App\Enums\UserStatus;
use Carbon\CarbonImmutable;
use Livewire\Wireable;

/** Mirrors georisk-platform's UserResponse field-for-field (identity/interface/schemas.py). */
final readonly class UserDto implements Wireable
{
    public function __construct(
        public string $id,
        public string $tenantId,
        public string $email,
        public RoleName $roleName,
        public UserStatus $status,
        public CarbonImmutable $createdAt,
        public CarbonImmutable $updatedAt,
        public ?CarbonImmutable $lastLoginAt,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            email: $data['email'],
            roleName: RoleName::from($data['role_name']),
            status: UserStatus::from($data['status']),
            createdAt: CarbonImmutable::parse($data['created_at']),
            updatedAt: CarbonImmutable::parse($data['updated_at']),
            lastLoginAt: $data['last_login_at'] ? CarbonImmutable::parse($data['last_login_at']) : null,
        );
    }

    public function toLivewire(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenantId,
            'email' => $this->email,
            'role_name' => $this->roleName->value,
            'status' => $this->status->value,
            'created_at' => $this->createdAt->toISOString(),
            'updated_at' => $this->updatedAt->toISOString(),
            'last_login_at' => $this->lastLoginAt?->toISOString(),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
