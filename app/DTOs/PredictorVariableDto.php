<?php

namespace App\DTOs;

use App\Enums\VariableCategory;
use App\Enums\VariableDataType;
use App\Enums\VariableRole;
use Carbon\CarbonImmutable;
use Livewire\Wireable;

/** Mirrors georisk-platform's PredictorVariableResponse (data_acquisition/interface/schemas.py). */
final readonly class PredictorVariableDto implements Wireable
{
    public function __construct(
        public string $id,
        public ?string $tenantId,
        public string $name,
        public string $code,
        public VariableCategory $category,
        public VariableRole $variableRole,
        public VariableDataType $dataType,
        public string $unit,
        public ?float $valueMin,
        public ?float $valueMax,
        public bool $isRequiredForMlr,
        public ?string $linkedDatasetId,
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
            code: $data['code'],
            category: VariableCategory::from($data['category']),
            variableRole: VariableRole::from($data['variable_role']),
            dataType: VariableDataType::from($data['data_type']),
            unit: $data['unit'],
            valueMin: $data['value_min'] !== null ? (float) $data['value_min'] : null,
            valueMax: $data['value_max'] !== null ? (float) $data['value_max'] : null,
            isRequiredForMlr: $data['is_required_for_mlr'],
            linkedDatasetId: $data['linked_dataset_id'],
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
            'code' => $this->code,
            'category' => $this->category->value,
            'variable_role' => $this->variableRole->value,
            'data_type' => $this->dataType->value,
            'unit' => $this->unit,
            'value_min' => $this->valueMin,
            'value_max' => $this->valueMax,
            'is_required_for_mlr' => $this->isRequiredForMlr,
            'linked_dataset_id' => $this->linkedDatasetId,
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
