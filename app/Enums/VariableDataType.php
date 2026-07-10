<?php

namespace App\Enums;

/** Copied verbatim from georisk-platform's data_acquisition.value_objects.VariableDataType. */
enum VariableDataType: string
{
    case Continuous = 'CONTINUOUS';
    case Categorical = 'CATEGORICAL';
    case Binary = 'BINARY';
    case Ordinal = 'ORDINAL';

    public function label(): string
    {
        return match ($this) {
            self::Continuous => 'Continuous',
            self::Categorical => 'Categorical',
            self::Binary => 'Binary',
            self::Ordinal => 'Ordinal',
        };
    }
}
