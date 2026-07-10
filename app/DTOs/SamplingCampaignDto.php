<?php

namespace App\DTOs;

use App\Enums\SamplingCampaignStatus;
use Carbon\CarbonImmutable;
use Livewire\Wireable;

/** Mirrors georisk-platform's SamplingCampaignResponse (geospatial/interface/schemas.py). */
final readonly class SamplingCampaignDto implements Wireable
{
    /** @param  list<StratumDto>  $strata */
    public function __construct(
        public string $id,
        public string $tenantId,
        public string $assessmentId,
        public string $aoiId,
        public string $name,
        public SamplingCampaignStatus $status,
        public SamplingStrategyDto $strategy,
        public array $strata,
        public int $sampleCount,
        public string $createdBy,
        public CarbonImmutable $createdAt,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            assessmentId: $data['assessment_id'],
            aoiId: $data['aoi_id'],
            name: $data['name'],
            status: SamplingCampaignStatus::from($data['status']),
            strategy: SamplingStrategyDto::fromArray($data['strategy']),
            strata: array_map(StratumDto::fromArray(...), $data['strata']),
            sampleCount: $data['sample_count'],
            createdBy: $data['created_by'],
            createdAt: CarbonImmutable::parse($data['created_at']),
        );
    }

    public function toLivewire(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenantId,
            'assessment_id' => $this->assessmentId,
            'aoi_id' => $this->aoiId,
            'name' => $this->name,
            'status' => $this->status->value,
            'strategy' => $this->strategy->toLivewire(),
            'strata' => array_map(fn (StratumDto $s) => $s->toLivewire(), $this->strata),
            'sample_count' => $this->sampleCount,
            'created_by' => $this->createdBy,
            'created_at' => $this->createdAt->toISOString(),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
