<?php

namespace App\DTOs;

use Carbon\CarbonImmutable;
use Livewire\Wireable;

/** Mirrors georisk-platform's TenantResponse field-for-field (identity/interface/schemas.py). */
final readonly class TenantDto implements Wireable
{
    public function __construct(
        public string $id,
        public string $name,
        public string $slug,
        public string $email,
        public string $phone,
        public string $address,
        public string $logoUrl,
        public bool $isActive,
        public CarbonImmutable $createdAt,
        public CarbonImmutable $updatedAt,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            name: $data['name'],
            slug: $data['slug'],
            email: $data['email'],
            phone: $data['phone'],
            address: $data['address'],
            logoUrl: $data['logo_url'],
            isActive: $data['is_active'],
            createdAt: CarbonImmutable::parse($data['created_at']),
            updatedAt: CarbonImmutable::parse($data['updated_at']),
        );
    }

    public function toLivewire(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'logo_url' => $this->logoUrl,
            'is_active' => $this->isActive,
            'created_at' => $this->createdAt->toISOString(),
            'updated_at' => $this->updatedAt->toISOString(),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
