<?php

namespace App\DTOs;

use Livewire\Wireable;

/** Mirrors georisk-platform's StageSummaryResponse (reporting/interface/schemas.py). */
final readonly class ReportStageSummaryDto implements Wireable
{
    /** @param  array<string, float>  $indicators */
    public function __construct(
        public string $stageType,
        public string $status,
        public ?string $confidenceTier,
        public array $indicators,
        public \Carbon\CarbonImmutable $computedAt,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            stageType: $data['stage_type'],
            status: $data['status'],
            confidenceTier: $data['confidence_tier'],
            indicators: $data['indicators'],
            computedAt: \Carbon\CarbonImmutable::parse($data['computed_at']),
        );
    }

    public function toLivewire(): array
    {
        return [
            'stage_type' => $this->stageType,
            'status' => $this->status,
            'confidence_tier' => $this->confidenceTier,
            'indicators' => $this->indicators,
            'computed_at' => $this->computedAt->toISOString(),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
