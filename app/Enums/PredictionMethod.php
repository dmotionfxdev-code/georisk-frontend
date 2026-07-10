<?php

namespace App\Enums;

/** Copied verbatim from georisk-platform's prediction.value_objects.PredictionMethod. */
enum PredictionMethod: string
{
    case PearsonCorrelation = 'PEARSON_CORRELATION';
    case SpearmanCorrelation = 'SPEARMAN_CORRELATION';
    case KendallCorrelation = 'KENDALL_CORRELATION';
    case MultipleLinearRegression = 'MULTIPLE_LINEAR_REGRESSION';

    public function label(): string
    {
        return match ($this) {
            self::PearsonCorrelation => 'Pearson correlation',
            self::SpearmanCorrelation => 'Spearman correlation',
            self::KendallCorrelation => 'Kendall correlation',
            self::MultipleLinearRegression => 'Multiple linear regression',
        };
    }

    /** Mirrors the real backend's CORRELATION_METHODS frozenset — the other member is MLR. */
    public function isCorrelation(): bool
    {
        return $this !== self::MultipleLinearRegression;
    }

    /** @return list<self> */
    public static function correlationMethods(): array
    {
        return [self::PearsonCorrelation, self::SpearmanCorrelation, self::KendallCorrelation];
    }
}
