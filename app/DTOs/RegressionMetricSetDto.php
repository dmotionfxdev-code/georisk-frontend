<?php

namespace App\DTOs;

use Livewire\Wireable;

/** Mirrors georisk-platform's RegressionMetricSetResponse (validation/interface/schemas.py) — Regression mode's metrics. */
final readonly class RegressionMetricSetDto implements Wireable
{
    public function __construct(
        public int $sampleSize,
        public float $rmse,
        public float $mae,
        public float $mse,
        public float $rSquared,
        public float $adjustedRSquared,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            sampleSize: $data['sample_size'],
            rmse: (float) $data['rmse'],
            mae: (float) $data['mae'],
            mse: (float) $data['mse'],
            rSquared: (float) $data['r_squared'],
            adjustedRSquared: (float) $data['adjusted_r_squared'],
        );
    }

    public function toLivewire(): array
    {
        return [
            'sample_size' => $this->sampleSize,
            'rmse' => $this->rmse,
            'mae' => $this->mae,
            'mse' => $this->mse,
            'r_squared' => $this->rSquared,
            'adjusted_r_squared' => $this->adjustedRSquared,
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
