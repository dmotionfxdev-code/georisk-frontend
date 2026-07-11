<?php

namespace App\DTOs;

use Livewire\Wireable;

/** Mirrors georisk-platform's RiskSummaryResponse (reporting/interface/schemas.py) — every stage's frozen indicator snapshot at report-generation time. */
final readonly class ReportRiskSummaryDto implements Wireable
{
    /** @param  list<ReportStageSummaryDto>  $stages */
    public function __construct(
        public string $hazardType,
        public array $stages,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            hazardType: $data['hazard_type'],
            stages: array_map(ReportStageSummaryDto::fromArray(...), $data['stages']),
        );
    }

    public function toLivewire(): array
    {
        return [
            'hazard_type' => $this->hazardType,
            'stages' => array_map(fn (ReportStageSummaryDto $s) => $s->toLivewire(), $this->stages),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }

    public function stage(string $stageType): ?ReportStageSummaryDto
    {
        foreach ($this->stages as $stage) {
            if ($stage->stageType === $stageType) {
                return $stage;
            }
        }

        return null;
    }
}
