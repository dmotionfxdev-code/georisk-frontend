<?php

namespace App\Enums;

/**
 * Copied verbatim from georisk-platform's assessment.workflow_value_objects.StageType.
 * FIRE_REGIME/BURN_OCCURRENCE_PROBABILITY/BURN_SEVERITY are WRRAS's three
 * optional, non-gating stages — never a required_predecessor of anything.
 */
enum StageType: string
{
    case Hazard = 'HAZARD';
    case Exposure = 'EXPOSURE';
    case Vulnerability = 'VULNERABILITY';
    case Risk = 'RISK';
    case Resilience = 'RESILIENCE';
    case Validation = 'VALIDATION';
    case FireRegime = 'FIRE_REGIME';
    case BurnOccurrenceProbability = 'BURN_OCCURRENCE_PROBABILITY';
    case BurnSeverity = 'BURN_SEVERITY';

    public function label(): string
    {
        return match ($this) {
            self::FireRegime => 'Fire Regime',
            self::BurnOccurrenceProbability => 'Burn Occurrence Probability',
            self::BurnSeverity => 'Burn Severity',
            default => ucfirst(strtolower($this->value)),
        };
    }

    public function isOptionalNonGating(): bool
    {
        return in_array($this, [self::FireRegime, self::BurnOccurrenceProbability, self::BurnSeverity], true);
    }
}
