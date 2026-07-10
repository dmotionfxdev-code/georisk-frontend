<?php

namespace App\DTOs;

use App\Enums\DataProvider;
use Carbon\CarbonImmutable;
use Livewire\Wireable;

/** Mirrors georisk-platform's DatasetSourceResponse (data_acquisition/interface/schemas.py). */
final readonly class DatasetSourceDto implements Wireable
{
    public function __construct(
        public string $id,
        public ?string $tenantId,
        public string $name,
        public DataProvider $provider,
        public string $description,
        public bool $isActive,
        public string $createdBy,
        public CarbonImmutable $createdAt,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            name: $data['name'],
            provider: DataProvider::from($data['provider']),
            description: $data['description'],
            isActive: $data['is_active'],
            createdBy: $data['created_by'],
            createdAt: CarbonImmutable::parse($data['created_at']),
        );
    }

    public function toLivewire(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenantId,
            'name' => $this->name,
            'provider' => $this->provider->value,
            'description' => $this->description,
            'is_active' => $this->isActive,
            'created_by' => $this->createdBy,
            'created_at' => $this->createdAt->toISOString(),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
