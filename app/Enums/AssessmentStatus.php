<?php

namespace App\Enums;

use App\Contracts\HasStatusTone;

/**
 * Copied verbatim from georisk-platform's assessment.value_objects.AssessmentStatus
 * — the seven-state simplified lifecycle: DRAFT -> READY -> RUNNING ->
 * VALIDATED -> REPORTED -> ARCHIVED, with CANCELLED reachable from any
 * non-terminal state.
 */
enum AssessmentStatus: string implements HasStatusTone
{
    case Draft = 'DRAFT';
    case Ready = 'READY';
    case Running = 'RUNNING';
    case Validated = 'VALIDATED';
    case Reported = 'REPORTED';
    case Archived = 'ARCHIVED';
    case Cancelled = 'CANCELLED';

    public function label(): string
    {
        return ucfirst(strtolower($this->value));
    }

    /** Drives <x-status-chip>'s color mapping — status is its own axis, never reused for severity. */
    public function tone(): string
    {
        return match ($this) {
            self::Draft, self::Ready => 'neutral',
            self::Running => 'amber',
            self::Validated, self::Reported => 'green',
            self::Cancelled => 'red',
            self::Archived => 'dim',
        };
    }
}
