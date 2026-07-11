<?php

namespace App\DTOs;

use Livewire\Wireable;

/** Mirrors georisk-platform's ValidationSummaryResponse (reporting/interface/schemas.py). */
final readonly class ReportValidationSummaryDto implements Wireable
{
    public function __construct(
        public string $validationRunId,
        public string $subjectType,
        public ?string $verdict,
        public int $sampleSize,
        public string $mode,
        public ?float $overallAccuracy,
        public ?float $precision,
        public ?float $recall,
        public ?float $f1Score,
        public ?float $kappa,
        public ?float $auc,
        public ?float $rmse,
        public ?float $mae,
        public ?float $mse,
        public ?float $rSquared,
        public ?float $adjustedRSquared,
        public \Carbon\CarbonImmutable $computedAt,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            validationRunId: $data['validation_run_id'],
            subjectType: $data['subject_type'],
            verdict: $data['verdict'],
            sampleSize: $data['sample_size'],
            mode: $data['mode'],
            overallAccuracy: $data['overall_accuracy'] !== null ? (float) $data['overall_accuracy'] : null,
            precision: $data['precision'] !== null ? (float) $data['precision'] : null,
            recall: $data['recall'] !== null ? (float) $data['recall'] : null,
            f1Score: $data['f1_score'] !== null ? (float) $data['f1_score'] : null,
            kappa: $data['kappa'] !== null ? (float) $data['kappa'] : null,
            auc: $data['auc'] !== null ? (float) $data['auc'] : null,
            rmse: $data['rmse'] !== null ? (float) $data['rmse'] : null,
            mae: $data['mae'] !== null ? (float) $data['mae'] : null,
            mse: $data['mse'] !== null ? (float) $data['mse'] : null,
            rSquared: $data['r_squared'] !== null ? (float) $data['r_squared'] : null,
            adjustedRSquared: $data['adjusted_r_squared'] !== null ? (float) $data['adjusted_r_squared'] : null,
            computedAt: \Carbon\CarbonImmutable::parse($data['computed_at']),
        );
    }

    public function toLivewire(): array
    {
        return [
            'validation_run_id' => $this->validationRunId,
            'subject_type' => $this->subjectType,
            'verdict' => $this->verdict,
            'sample_size' => $this->sampleSize,
            'mode' => $this->mode,
            'overall_accuracy' => $this->overallAccuracy,
            'precision' => $this->precision,
            'recall' => $this->recall,
            'f1_score' => $this->f1Score,
            'kappa' => $this->kappa,
            'auc' => $this->auc,
            'rmse' => $this->rmse,
            'mae' => $this->mae,
            'mse' => $this->mse,
            'r_squared' => $this->rSquared,
            'adjusted_r_squared' => $this->adjustedRSquared,
            'computed_at' => $this->computedAt->toISOString(),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
