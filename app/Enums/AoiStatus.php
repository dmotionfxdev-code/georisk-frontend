<?php

namespace App\Enums;

/**
 * Copied verbatim from georisk-platform's geospatial.value_objects.AoiStatus.
 * AoiDto's own `status` field stays a plain string (Wave 0, unchanged) —
 * this enum exists for new Wave 3 code that wants to compare/label it
 * without hardcoding the two literal strings again.
 */
enum AoiStatus: string
{
    case Active = 'ACTIVE';
    case Superseded = 'SUPERSEDED';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Superseded => 'Superseded',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Active => 'green',
            self::Superseded => 'dim',
        };
    }
}
