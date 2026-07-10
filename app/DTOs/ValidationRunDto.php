<?php

namespace App\DTOs;

use App\Enums\SubjectType;
use App\Enums\ValidationMode;
use App\Enums\ValidationRunStatus;
use App\Enums\Verdict;
use Carbon\CarbonImmutable;
use Livewire\Wireable;

/**
 * Mirrors georisk-platform's ValidationRunResponse (validation/interface/schemas.py).
 * Note: the real domain entity also carries `thresholds`/`version`
 * fields (ValidationRun.thresholds/.version) that this response never
 * exposes — Wave 7's Validation Summary honestly says so rather than
 * inventing a threshold value or a version number.
 */
final readonly class ValidationRunDto implements Wireable
{
    public function __construct(
        public string $id,
        public string $tenantId,
        public string $assessmentId,
        public string $subjectId,
        public SubjectType $subjectType,
        public ValidationMode $mode,
        public ValidationRunStatus $status,
        public ?Verdict $verdict,
        public ?string $error,
        public string $issuedBy,
        public CarbonImmutable $createdAt,
        public ?MetricSetDto $metrics,
        public ?RegressionMetricSetDto $regressionMetrics,
        public ?RegressionModelMetadataDto $modelMetadata,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            assessmentId: $data['assessment_id'],
            subjectId: $data['subject_id'],
            subjectType: SubjectType::from($data['subject_type']),
            mode: ValidationMode::from($data['mode']),
            status: ValidationRunStatus::from($data['status']),
            verdict: $data['verdict'] !== null ? Verdict::from($data['verdict']) : null,
            error: $data['error'],
            issuedBy: $data['issued_by'],
            createdAt: CarbonImmutable::parse($data['created_at']),
            metrics: $data['metrics'] !== null ? MetricSetDto::fromArray($data['metrics']) : null,
            regressionMetrics: $data['regression_metrics'] !== null ? RegressionMetricSetDto::fromArray($data['regression_metrics']) : null,
            modelMetadata: $data['model_metadata'] !== null ? RegressionModelMetadataDto::fromArray($data['model_metadata']) : null,
        );
    }

    public function toLivewire(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenantId,
            'assessment_id' => $this->assessmentId,
            'subject_id' => $this->subjectId,
            'subject_type' => $this->subjectType->value,
            'mode' => $this->mode->value,
            'status' => $this->status->value,
            'verdict' => $this->verdict?->value,
            'error' => $this->error,
            'issued_by' => $this->issuedBy,
            'created_at' => $this->createdAt->toISOString(),
            'metrics' => $this->metrics?->toLivewire(),
            'regression_metrics' => $this->regressionMetrics?->toLivewire(),
            'model_metadata' => $this->modelMetadata?->toLivewire(),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }

    public function isClassification(): bool
    {
        return $this->mode === ValidationMode::Classification;
    }
}
