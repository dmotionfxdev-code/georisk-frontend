<?php

namespace App\Enums;

/**
 * Copied verbatim from georisk-platform's analysis.value_objects.StageResultStatus
 * — deliberately just two states (every calculator in the Analysis Engine
 * is a synchronous, pure-Python function). NOT the same vocabulary as
 * StageExecutionStatus (Workflow Engine's own NOT_STARTED/RUNNING/COMPLETE/
 * FAILED for a *stage's execution*) — this is the *StageResult row's own*
 * status, one hazard-strategy computation's outcome.
 */
enum StageResultStatus: string
{
    case Complete = 'COMPLETE';
    case Failed = 'FAILED';

    public function label(): string
    {
        return match ($this) {
            self::Complete => 'Complete',
            self::Failed => 'Failed',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Complete => 'green',
            self::Failed => 'red',
        };
    }
}
