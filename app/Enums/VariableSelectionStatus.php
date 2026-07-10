<?php

namespace App\Enums;

/** Copied verbatim from georisk-platform's data_acquisition.value_objects.VariableSelectionStatus. */
enum VariableSelectionStatus: string
{
    case Draft = 'DRAFT';
    case Confirmed = 'CONFIRMED';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Confirmed => 'Confirmed',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Confirmed => 'green',
        };
    }
}
