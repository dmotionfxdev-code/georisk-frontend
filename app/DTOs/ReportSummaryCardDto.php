<?php

namespace App\DTOs;

use Carbon\CarbonImmutable;
use Livewire\Wireable;

/** Mirrors georisk-platform's ReportSummaryCardResponse (dashboard/interface/schemas.py). */
final readonly class ReportSummaryCardDto implements Wireable
{
    public function __construct(
        public string $assessmentId,
        public string $assessmentName,
        public int $reportVersion,
        public string $status,
        public CarbonImmutable $generatedAt,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            assessmentId: $data['assessment_id'],
            assessmentName: $data['assessment_name'],
            reportVersion: $data['report_version'],
            status: $data['status'],
            generatedAt: CarbonImmutable::parse($data['generated_at']),
        );
    }

    public function toLivewire(): array
    {
        return [
            'assessment_id' => $this->assessmentId,
            'assessment_name' => $this->assessmentName,
            'report_version' => $this->reportVersion,
            'status' => $this->status,
            'generated_at' => $this->generatedAt->toISOString(),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
