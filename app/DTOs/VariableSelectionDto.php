<?php

namespace App\DTOs;

use App\Enums\HazardType;
use App\Enums\VariableSelectionStatus;
use Carbon\CarbonImmutable;
use Livewire\Wireable;

/** Mirrors georisk-platform's VariableSelectionResponse (data_acquisition/interface/schemas.py). */
final readonly class VariableSelectionDto implements Wireable
{
    /** @param  list<string>  $selectedVariableIds */
    public function __construct(
        public string $id,
        public string $tenantId,
        public string $name,
        public ?HazardType $hazardType,
        public array $selectedVariableIds,
        public VariableSelectionStatus $status,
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
            hazardType: $data['hazard_type'] !== null ? HazardType::from($data['hazard_type']) : null,
            selectedVariableIds: $data['selected_variable_ids'],
            status: VariableSelectionStatus::from($data['status']),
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
            'hazard_type' => $this->hazardType?->value,
            'selected_variable_ids' => $this->selectedVariableIds,
            'status' => $this->status->value,
            'created_by' => $this->createdBy,
            'created_at' => $this->createdAt->toISOString(),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
