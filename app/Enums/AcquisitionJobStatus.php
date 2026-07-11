<?php

namespace App\Enums;

use App\Contracts\HasStatusTone;

/**
 * Copied verbatim from georisk-platform's data_acquisition.value_objects.AcquisitionJobStatus.
 * SCHEDULED (persisted, not yet executed) -> RUNNING (persisted before the
 * fetch/validate/catalog pipeline begins) -> exactly one of COMPLETED/FAILED.
 * Real backend note: execution is synchronous within one HTTP request, so
 * RUNNING is rarely observable via a separate GET — it's real evidence in
 * a job's provenance timeline even when the job's current status has
 * already moved past it by the time anyone re-fetches.
 *
 * Wave 11: implements the shared HasStatusTone contract (Wave 9) so
 * <x-status-chip> can render an AcquisitionJobStatus directly — this
 * enum already had matching label()/tone() methods since Wave 5, it just
 * never formally declared the interface until a second consumer (Remote
 * Sensing's own History/Dashboard tabs) needed it.
 */
enum AcquisitionJobStatus: string implements HasStatusTone
{
    case Scheduled = 'SCHEDULED';
    case Running = 'RUNNING';
    case Completed = 'COMPLETED';
    case Failed = 'FAILED';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Scheduled',
            self::Running => 'Running',
            self::Completed => 'Completed',
            self::Failed => 'Failed',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Scheduled => 'neutral',
            self::Running => 'amber',
            self::Completed => 'green',
            self::Failed => 'red',
        };
    }
}
