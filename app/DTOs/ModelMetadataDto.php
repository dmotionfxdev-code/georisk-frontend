<?php

namespace App\DTOs;

use App\Enums\PredictionMethod;
use Carbon\CarbonImmutable;
use Livewire\Wireable;

/** Mirrors georisk-platform's ModelMetadataResponse (prediction/interface/schemas.py). */
final readonly class ModelMetadataDto implements Wireable
{
    /** @param  list<string>  $predictorVariableCodes */
    public function __construct(
        public PredictionMethod $modelType,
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
            modelType: PredictionMethod::from($data['model_type']),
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
            'model_type' => $this->modelType->value,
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
