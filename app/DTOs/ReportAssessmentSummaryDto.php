<?php

namespace App\DTOs;

use Livewire\Wireable;

/** Mirrors georisk-platform's AssessmentSummaryResponse (reporting/interface/schemas.py). */
final readonly class ReportAssessmentSummaryDto implements Wireable
{
    public function __construct(
        public string $assessmentId,
        public string $name,
        public string $hazardType,
        public string $status,
        public \Carbon\CarbonImmutable $createdAt,
        public ?string $aoiName,
        public ?int $aoiVersion,
        public ?float $aoiAreaM2,
        public ?string $samplingCampaignName,
        public ?int $sampleCount,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            assessmentId: $data['assessment_id'],
            name: $data['name'],
            hazardType: $data['hazard_type'],
            status: $data['status'],
            createdAt: \Carbon\CarbonImmutable::parse($data['created_at']),
            aoiName: $data['aoi_name'],
            aoiVersion: $data['aoi_version'],
            aoiAreaM2: $data['aoi_area_m2'] !== null ? (float) $data['aoi_area_m2'] : null,
            samplingCampaignName: $data['sampling_campaign_name'],
            sampleCount: $data['sample_count'],
        );
    }

    public function toLivewire(): array
    {
        return [
            'assessment_id' => $this->assessmentId,
            'name' => $this->name,
            'hazard_type' => $this->hazardType,
            'status' => $this->status,
            'created_at' => $this->createdAt->toISOString(),
            'aoi_name' => $this->aoiName,
            'aoi_version' => $this->aoiVersion,
            'aoi_area_m2' => $this->aoiAreaM2,
            'sampling_campaign_name' => $this->samplingCampaignName,
            'sample_count' => $this->sampleCount,
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
