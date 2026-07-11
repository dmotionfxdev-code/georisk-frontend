<?php

namespace App\DTOs;

use Livewire\Wireable;

/** Mirrors georisk-platform's PredictionSummaryResponse (reporting/interface/schemas.py). */
final readonly class ReportPredictionSummaryDto implements Wireable
{
    /**
     * @param  list<string>  $predictorVariableCodes
     * @param  list<CorrelationPairDto>  $correlationPairs
     */
    public function __construct(
        public string $predictionRunId,
        public string $method,
        public string $formulaVersion,
        public int $sampleSize,
        public array $predictorVariableCodes,
        public ?string $dependentVariableCode,
        public array $correlationPairs,
        public ?ReportRegressionSummaryDto $regression,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            predictionRunId: $data['prediction_run_id'],
            method: $data['method'],
            formulaVersion: $data['formula_version'],
            sampleSize: $data['sample_size'],
            predictorVariableCodes: $data['predictor_variable_codes'],
            dependentVariableCode: $data['dependent_variable_code'],
            correlationPairs: array_map(CorrelationPairDto::fromArray(...), $data['correlation_pairs']),
            regression: $data['regression'] !== null ? ReportRegressionSummaryDto::fromArray($data['regression']) : null,
        );
    }

    public function toLivewire(): array
    {
        return [
            'prediction_run_id' => $this->predictionRunId,
            'method' => $this->method,
            'formula_version' => $this->formulaVersion,
            'sample_size' => $this->sampleSize,
            'predictor_variable_codes' => $this->predictorVariableCodes,
            'dependent_variable_code' => $this->dependentVariableCode,
            'correlation_pairs' => array_map(fn (CorrelationPairDto $p) => $p->toLivewire(), $this->correlationPairs),
            'regression' => $this->regression?->toLivewire(),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
