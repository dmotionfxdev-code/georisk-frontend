<?php

namespace App\Enums;

/** Copied verbatim from georisk-platform's data_acquisition.value_objects.ProcessingMethod. */
enum ProcessingMethod: string
{
    case Raw = 'RAW';
    case CloudMasked = 'CLOUD_MASKED';
    case Composited = 'COMPOSITED';
    case DerivedIndex = 'DERIVED_INDEX';
    case Aggregated = 'AGGREGATED';
    case Other = 'OTHER';

    public function label(): string
    {
        return match ($this) {
            self::Raw => 'Raw',
            self::CloudMasked => 'Cloud masked',
            self::Composited => 'Composited',
            self::DerivedIndex => 'Derived index',
            self::Aggregated => 'Aggregated',
            self::Other => 'Other',
        };
    }
}
