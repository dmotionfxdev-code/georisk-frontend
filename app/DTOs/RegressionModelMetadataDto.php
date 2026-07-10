<?php

namespace App\DTOs;

use Carbon\CarbonImmutable;
use Livewire\Wireable;

/**
 * Mirrors georisk-platform's RegressionModelMetadataResponse (validation/interface/schemas.py)
 * — the real Prediction Context integration (Wave 7 spec §7): `predictionRunId`
 * is a genuine Wave 6 PredictionRun id, and every other field is that
 * run's own already-computed model metadata, adopted verbatim rather than
 * recomputed.
 */
final readonly class RegressionModelMetadataDto implements Wireable
{
    /** @param  list<string>  $predictorVariableCodes */
    public function __construct(
        public string $predictionRunId,
        public string $method,
        public string $formulaVersion,
        public array $predictorVariableCodes,
        public ?string $dependentVariableCode,
        public int $sampleSize,
        public CarbonImmutable $computedAt,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            predictionRunId: $data['prediction_run_id'],
            method: $data['method'],
            formulaVersion: $data['formula_version'],
            predictorVariableCodes: $data['predictor_variable_codes'],
            dependentVariableCode: $data['dependent_variable_code'],
            sampleSize: $data['sample_size'],
            computedAt: CarbonImmutable::parse($data['computed_at']),
        );
    }

    public function toLivewire(): array
    {
        return [
            'prediction_run_id' => $this->predictionRunId,
            'method' => $this->method,
            'formula_version' => $this->formulaVersion,
            'predictor_variable_codes' => $this->predictorVariableCodes,
            'dependent_variable_code' => $this->dependentVariableCode,
            'sample_size' => $this->sampleSize,
            'computed_at' => $this->computedAt->toISOString(),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
