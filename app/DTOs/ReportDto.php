<?php

namespace App\DTOs;

use App\Enums\ReportStatus;
use Carbon\CarbonImmutable;
use Livewire\Wireable;

/**
 * Wave 9 — mirrors georisk-platform's ReportResponse (reporting/interface/
 * schemas.py) field-for-field. This is the ENTIRE real data source for the
 * professional report document: every section below is either present
 * (real, backend-computed) or null/empty (honestly absent — Reporting's
 * own GenerateReportHandler treats every section but assessment_summary
 * as best-effort, never fabricating a placeholder for a missing one).
 *
 * Notably absent from this shape, confirmed by reading the real backend
 * schema: any "recommendations" or "key findings" field. The backend has
 * no recommendation engine — the report document states this honestly
 * (spec §6) rather than inventing one.
 */
final readonly class ReportDto implements Wireable
{
    /**
     * @param  list<ReportFormulaVersionDto>  $formulaVersions
     * @param  list<ReportPredictionSummaryDto>  $predictorSummary
     * @param  list<ReportDatasetProvenanceEntryDto>  $datasetProvenance
     */
    public function __construct(
        public string $id,
        public string $tenantId,
        public string $assessmentId,
        public int $version,
        public ReportStatus $status,
        public CarbonImmutable $generatedAt,
        public string $issuedBy,
        public ?string $error,
        public ?string $finalizedBy,
        public ?CarbonImmutable $finalizedAt,
        public ?string $strategyVersion,
        public array $formulaVersions,
        public ?ReportAssessmentSummaryDto $assessmentSummary,
        public ?ReportRiskSummaryDto $riskSummary,
        public array $predictorSummary,
        public array $datasetProvenance,
        public ?ReportValidationSummaryDto $validationSummary,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            assessmentId: $data['assessment_id'],
            version: $data['version'],
            status: ReportStatus::from($data['status']),
            generatedAt: CarbonImmutable::parse($data['generated_at']),
            issuedBy: $data['issued_by'],
            error: $data['error'],
            finalizedBy: $data['finalized_by'],
            finalizedAt: $data['finalized_at'] !== null ? CarbonImmutable::parse($data['finalized_at']) : null,
            strategyVersion: $data['strategy_version'],
            formulaVersions: array_map(ReportFormulaVersionDto::fromArray(...), $data['formula_versions']),
            assessmentSummary: $data['assessment_summary'] !== null ? ReportAssessmentSummaryDto::fromArray($data['assessment_summary']) : null,
            riskSummary: $data['risk_summary'] !== null ? ReportRiskSummaryDto::fromArray($data['risk_summary']) : null,
            predictorSummary: array_map(ReportPredictionSummaryDto::fromArray(...), $data['predictor_summary']),
            datasetProvenance: array_map(ReportDatasetProvenanceEntryDto::fromArray(...), $data['dataset_provenance']),
            validationSummary: $data['validation_summary'] !== null ? ReportValidationSummaryDto::fromArray($data['validation_summary']) : null,
        );
    }

    public function toLivewire(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenantId,
            'assessment_id' => $this->assessmentId,
            'version' => $this->version,
            'status' => $this->status->value,
            'generated_at' => $this->generatedAt->toISOString(),
            'issued_by' => $this->issuedBy,
            'error' => $this->error,
            'finalized_by' => $this->finalizedBy,
            'finalized_at' => $this->finalizedAt?->toISOString(),
            'strategy_version' => $this->strategyVersion,
            'formula_versions' => array_map(fn (ReportFormulaVersionDto $f) => $f->toLivewire(), $this->formulaVersions),
            'assessment_summary' => $this->assessmentSummary?->toLivewire(),
            'risk_summary' => $this->riskSummary?->toLivewire(),
            'predictor_summary' => array_map(fn (ReportPredictionSummaryDto $p) => $p->toLivewire(), $this->predictorSummary),
            'dataset_provenance' => array_map(fn (ReportDatasetProvenanceEntryDto $d) => $d->toLivewire(), $this->datasetProvenance),
            'validation_summary' => $this->validationSummary?->toLivewire(),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
