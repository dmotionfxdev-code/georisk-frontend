<?php

namespace App\Enums;

/**
 * Copied verbatim from georisk-platform's data_acquisition.value_objects.DatasetStatus
 * — same immutable, write-once-per-version pattern as AOI/StageResult: a
 * revision creates a new CATALOGUED row and flips the previous version to
 * SUPERSEDED, never mutates in place.
 */
enum DatasetStatus: string
{
    case Catalogued = 'CATALOGUED';
    case Superseded = 'SUPERSEDED';
    case Archived = 'ARCHIVED';

    public function label(): string
    {
        return match ($this) {
            self::Catalogued => 'Catalogued',
            self::Superseded => 'Superseded',
            self::Archived => 'Archived',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Catalogued => 'green',
            self::Superseded => 'dim',
            self::Archived => 'neutral',
        };
    }
}
