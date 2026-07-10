<?php

namespace App\Enums;

/**
 * Copied verbatim from georisk-platform's prediction.value_objects.PredictionRunStatus
 * — deliberately just two states, correlation/MLR are synchronous pure-Python
 * math. Note: the real backend catches its own domain guard failures
 * (unconfirmed VariableSelection, no generated sample points, missing
 * DEPENDENT variable for MLR, ...) and stores them as a FAILED PredictionRun
 * with a real `error` string rather than an HTTP error — running a
 * prediction essentially never throws from the frontend's perspective,
 * it just sometimes completes with status FAILED.
 */
enum PredictionRunStatus: string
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
