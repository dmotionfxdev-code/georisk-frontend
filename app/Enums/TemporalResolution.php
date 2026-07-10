<?php

namespace App\Enums;

/** Copied verbatim from georisk-platform's data_acquisition.value_objects.TemporalResolution. */
enum TemporalResolution: string
{
    case SubDaily = 'SUB_DAILY';
    case Daily = 'DAILY';
    case Weekly = 'WEEKLY';
    case Dekadal = 'DEKADAL';
    case Monthly = 'MONTHLY';
    case Seasonal = 'SEASONAL';
    case Annual = 'ANNUAL';
    case Static = 'STATIC';

    public function label(): string
    {
        return match ($this) {
            self::SubDaily => 'Sub-daily',
            self::Daily => 'Daily',
            self::Weekly => 'Weekly',
            self::Dekadal => 'Dekadal',
            self::Monthly => 'Monthly',
            self::Seasonal => 'Seasonal',
            self::Annual => 'Annual',
            self::Static => 'Static',
        };
    }
}
