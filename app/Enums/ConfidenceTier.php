<?php

namespace App\Enums;

/**
 * Copied verbatim from georisk-platform's analysis.value_objects.ConfidenceTier
 * — a pure function of historical sample count (n=1 -> LOW, n=2-4 ->
 * MODERATE, n>=5 -> HIGH), used identically regardless of which hazard
 * strategy produced the StageResult.
 */
enum ConfidenceTier: string
{
    case Low = 'LOW';
    case Moderate = 'MODERATE';
    case High = 'HIGH';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Low',
            self::Moderate => 'Moderate',
            self::High => 'High',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Low => 'red',
            self::Moderate => 'amber',
            self::High => 'green',
        };
    }
}
