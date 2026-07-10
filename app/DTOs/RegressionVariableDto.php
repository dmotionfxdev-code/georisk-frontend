<?php

namespace App\DTOs;

use Livewire\Wireable;

/** Mirrors georisk-platform's RegressionVariableResponse (prediction/interface/schemas.py). */
final readonly class RegressionVariableDto implements Wireable
{
    public function __construct(
        public string $code,
        public float $coefficient,
        public float $standardizedCoefficient,
        public float $standardError,
        public float $tStatistic,
        public float $pValue,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            code: $data['code'],
            coefficient: (float) $data['coefficient'],
            standardizedCoefficient: (float) $data['standardized_coefficient'],
            standardError: (float) $data['standard_error'],
            tStatistic: (float) $data['t_statistic'],
            pValue: (float) $data['p_value'],
        );
    }

    public function toLivewire(): array
    {
        return [
            'code' => $this->code,
            'coefficient' => $this->coefficient,
            'standardized_coefficient' => $this->standardizedCoefficient,
            'standard_error' => $this->standardError,
            't_statistic' => $this->tStatistic,
            'p_value' => $this->pValue,
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }

    /** A common p < 0.05 convention — presentational only, doesn't change what the API returned. */
    public function isSignificant(): bool
    {
        return $this->pValue < 0.05;
    }
}
