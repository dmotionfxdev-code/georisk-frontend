<?php

namespace App\DTOs;

use App\Enums\AssessmentStatus;
use App\Enums\HazardType;
use Carbon\CarbonImmutable;
use Livewire\Wireable;

/**
 * Mirrors georisk-platform's AssessmentResponse field-for-field
 * (contexts/assessment/interface/schemas.py). The typed boundary between
 * "whatever JSON the API sent" and what a Livewire component's public
 * property is allowed to hold.
 *
 * Implements Livewire's Wireable so this can be a public property on a
 * Page/Feature component directly (Livewire has to serialize every
 * public property between requests, and has no built-in synthesizer for
 * an arbitrary readonly class) — toLivewire()/fromLivewire() just reuse
 * the same wire format fromArray() already understands.
 */
final readonly class AssessmentDto implements Wireable
{
    public function __construct(
        public string $id,
        public string $tenantId,
        public string $name,
        public HazardType $hazardType,
        public AssessmentStatus $status,
        public string $createdBy,
        public CarbonImmutable $createdAt,
        public CarbonImmutable $updatedAt,
        public string $cancellationReason,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            name: $data['name'],
            hazardType: HazardType::from($data['hazard_type']),
            status: AssessmentStatus::from($data['status']),
            createdBy: $data['created_by'],
            createdAt: CarbonImmutable::parse($data['created_at']),
            updatedAt: CarbonImmutable::parse($data['updated_at']),
            cancellationReason: $data['cancellation_reason'] ?? '',
        );
    }

    public function toLivewire(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenantId,
            'name' => $this->name,
            'hazard_type' => $this->hazardType->value,
            'status' => $this->status->value,
            'created_by' => $this->createdBy,
            'created_at' => $this->createdAt->toISOString(),
            'updated_at' => $this->updatedAt->toISOString(),
            'cancellation_reason' => $this->cancellationReason,
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
