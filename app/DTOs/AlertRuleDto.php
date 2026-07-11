<?php

namespace App\DTOs;

use App\Enums\AlertOperator;
use App\Enums\AlertSeverity;
use App\Enums\AlertSubjectType;
use Carbon\CarbonImmutable;
use Livewire\Wireable;

/** Mirrors georisk-platform's AlertRuleResponse (notification/interface/schemas.py). */
final readonly class AlertRuleDto implements Wireable
{
    public function __construct(
        public string $id,
        public string $tenantId,
        public string $name,
        public AlertSubjectType $subjectType,
        public ?string $hazardType,
        public ?string $stageType,
        public string $metricCode,
        public AlertOperator $operator,
        public float $threshold,
        public AlertSeverity $severity,
        public bool $isActive,
        public string $createdBy,
        public CarbonImmutable $createdAt,
        public CarbonImmutable $updatedAt,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            name: $data['name'],
            subjectType: AlertSubjectType::from($data['subject_type']),
            hazardType: $data['hazard_type'],
            stageType: $data['stage_type'],
            metricCode: $data['metric_code'],
            operator: AlertOperator::from($data['operator']),
            threshold: (float) $data['threshold'],
            severity: AlertSeverity::from($data['severity']),
            isActive: $data['is_active'],
            createdBy: $data['created_by'],
            createdAt: CarbonImmutable::parse($data['created_at']),
            updatedAt: CarbonImmutable::parse($data['updated_at']),
        );
    }

    public function toLivewire(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenantId,
            'name' => $this->name,
            'subject_type' => $this->subjectType->value,
            'hazard_type' => $this->hazardType,
            'stage_type' => $this->stageType,
            'metric_code' => $this->metricCode,
            'operator' => $this->operator->value,
            'threshold' => $this->threshold,
            'severity' => $this->severity->value,
            'is_active' => $this->isActive,
            'created_by' => $this->createdBy,
            'created_at' => $this->createdAt->toISOString(),
            'updated_at' => $this->updatedAt->toISOString(),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
