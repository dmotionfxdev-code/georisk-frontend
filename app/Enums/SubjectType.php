<?php

namespace App\Enums;

/**
 * Copied verbatim from georisk-platform's validation.value_objects.SubjectType.
 * Only relevant to Classification validation (`/actions/run`) — Regression
 * validation (`/actions/run-regression`) always fixes subject_type to
 * PREDICTION internally, never accepting it as a request parameter.
 */
enum SubjectType: string
{
    case StageResult = 'STAGE_RESULT';
    case Prediction = 'PREDICTION';

    public function label(): string
    {
        return match ($this) {
            self::StageResult => 'Stage result',
            self::Prediction => 'Prediction',
        };
    }
}
