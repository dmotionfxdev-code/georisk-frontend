<?php

namespace App\Enums;

/**
 * Copied verbatim from georisk-platform's notification.value_objects.AlertSubjectType
 * — the three real, evaluable metric domains the Early Warning Engine
 * supports. Notably absent: REPORT and ASSESSMENT — the real backend has
 * no alert-rule hook for "a report was generated" or "an assessment
 * failed" (confirmed by reading AlertMetricReader's port contract and
 * every handler that calls it — evaluate-alert-rules only ever reads
 * STAGE_RESULT/PREDICTION/VALIDATION metrics).
 */
enum AlertSubjectType: string
{
    case StageResult = 'STAGE_RESULT';
    case Prediction = 'PREDICTION';
    case Validation = 'VALIDATION';

    public function label(): string
    {
        return match ($this) {
            self::StageResult => 'Hazard Analysis Stage',
            self::Prediction => 'Prediction',
            self::Validation => 'Validation',
        };
    }
}
