<?php

namespace App\DTOs;

use Livewire\Wireable;

/** Mirrors georisk-platform's RegressionSummaryResponse (reporting/interface/schemas.py). */
final readonly class ReportRegressionSummaryDto implements Wireable
{
    /** @param  array<string, float>  $coefficients */
    public function __construct(
        public float $intercept,
        public array $coefficients,
        public float $rSquared,
        public float $adjustedRSquared,
        public float $rmse,
        public float $mae,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            intercept: (float) $data['intercept'],
            coefficients: $data['coefficients'],
            rSquared: (float) $data['r_squared'],
            adjustedRSquared: (float) $data['adjusted_r_squared'],
            rmse: (float) $data['rmse'],
            mae: (float) $data['mae'],
        );
    }

    public function toLivewire(): array
    {
        return [
            'intercept' => $this->intercept,
            'coefficients' => $this->coefficients,
            'r_squared' => $this->rSquared,
            'adjusted_r_squared' => $this->adjustedRSquared,
            'rmse' => $this->rmse,
            'mae' => $this->mae,
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
