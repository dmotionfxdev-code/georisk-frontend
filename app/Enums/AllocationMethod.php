<?php

namespace App\Enums;

/** Copied verbatim from georisk-platform's geospatial.value_objects.AllocationMethod. */
enum AllocationMethod: string
{
    case Proportional = 'PROPORTIONAL';
    case Equal = 'EQUAL';

    public function label(): string
    {
        return match ($this) {
            self::Proportional => 'Proportional to stratum size',
            self::Equal => 'Equal per stratum',
        };
    }
}
