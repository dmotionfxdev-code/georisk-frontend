<?php

namespace App\Enums;

/**
 * Copied verbatim from georisk-platform's assessment.workflow_value_objects
 * .StageExecutionStatus — the per-stage mini state machine backing
 * StageProgressEntry.status. NOT_STARTED -> RUNNING -> {COMPLETE|FAILED};
 * FAILED -> RUNNING is the retry transition.
 */
enum StageExecutionStatus: string
{
    case NotStarted = 'NOT_STARTED';
    case Running = 'RUNNING';
    case Complete = 'COMPLETE';
    case Failed = 'FAILED';

    public function label(): string
    {
        return match ($this) {
            self::NotStarted => 'Not started',
            self::Running => 'Running',
            self::Complete => 'Complete',
            self::Failed => 'Failed',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::NotStarted => 'neutral',
            self::Running => 'amber',
            self::Complete => 'green',
            self::Failed => 'red',
        };
    }
}
