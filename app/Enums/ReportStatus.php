<?php

namespace App\Enums;

use App\Contracts\HasStatusTone;

/** Copied verbatim from georisk-platform's reporting.value_objects.ReportStatus. */
enum ReportStatus: string implements HasStatusTone
{
    case Draft = 'DRAFT';
    case Finalized = 'FINALIZED';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Finalized => 'Finalized',
        };
    }

    /** Drives <x-status-chip>'s color mapping — Finalized is a real terminal state (immutable once reached), Draft is still editable/re-generatable. */
    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'amber',
            self::Finalized => 'green',
        };
    }
}
