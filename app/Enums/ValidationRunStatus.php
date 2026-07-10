<?php

namespace App\Enums;

/**
 * Copied verbatim from georisk-platform's validation.value_objects.ValidationRunStatus
 * — deliberately just two states, metric computation is synchronous,
 * pure-Python math. Note: like Prediction, the real handler catches its
 * own resolution failures (subject not found, wrong PredictionRun mode,
 * cross-assessment reference, ...) and stores them as a FAILED/errored
 * ValidationRun with a real `error` string rather than an HTTP error —
 * running a validation essentially never throws from the frontend's
 * perspective.
 */
enum ValidationRunStatus: string
{
    case Completed = 'COMPLETED';
    case Failed = 'FAILED';

    public function label(): string
    {
        return match ($this) {
            self::Completed => 'Completed',
            self::Failed => 'Failed',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Completed => 'green',
            self::Failed => 'red',
        };
    }
}
