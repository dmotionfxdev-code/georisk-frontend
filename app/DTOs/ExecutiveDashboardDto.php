<?php

namespace App\DTOs;

use Carbon\CarbonImmutable;
use Livewire\Wireable;

/** Mirrors georisk-platform's ExecutiveDashboardResponse (dashboard/interface/schemas.py). */
final readonly class ExecutiveDashboardDto implements Wireable
{
    /**
     * @param  array<string, int>  $assessmentsByStatus
     * @param  array<string, int>  $assessmentsByHazardType
     * @param  list<KpiWidgetDto>  $kpis
     * @param  list<SummaryCardDto>  $summaryCards
     * @param  list<ReportSummaryCardDto>  $recentReports
     */
    public function __construct(
        public string $tenantId,
        public int $totalAssessments,
        public array $assessmentsByStatus,
        public array $assessmentsByHazardType,
        public array $kpis,
        public array $summaryCards,
        public array $recentReports,
        public CarbonImmutable $generatedAt,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            tenantId: $data['tenant_id'],
            totalAssessments: $data['total_assessments'],
            assessmentsByStatus: $data['assessments_by_status'],
            assessmentsByHazardType: $data['assessments_by_hazard_type'],
            kpis: array_map(KpiWidgetDto::fromArray(...), $data['kpis']),
            summaryCards: array_map(SummaryCardDto::fromArray(...), $data['summary_cards']),
            recentReports: array_map(ReportSummaryCardDto::fromArray(...), $data['recent_reports']),
            generatedAt: CarbonImmutable::parse($data['generated_at']),
        );
    }

    public function toLivewire(): array
    {
        return [
            'tenant_id' => $this->tenantId,
            'total_assessments' => $this->totalAssessments,
            'assessments_by_status' => $this->assessmentsByStatus,
            'assessments_by_hazard_type' => $this->assessmentsByHazardType,
            'kpis' => array_map(fn (KpiWidgetDto $k) => $k->toLivewire(), $this->kpis),
            'summary_cards' => array_map(fn (SummaryCardDto $s) => $s->toLivewire(), $this->summaryCards),
            'recent_reports' => array_map(fn (ReportSummaryCardDto $r) => $r->toLivewire(), $this->recentReports),
            'generated_at' => $this->generatedAt->toISOString(),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }

    /** Assessment status is a plain string key here ('RUNNING'), not the AssessmentStatus enum — the backend returns a free dict, not enum-keyed. */
    public function countByStatus(string $status): int
    {
        return $this->assessmentsByStatus[$status] ?? 0;
    }
}
