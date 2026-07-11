<?php

namespace App\Enums;

/** Copied verbatim from georisk-platform's notification.value_objects.AlertOperator. */
enum AlertOperator: string
{
    case GreaterThan = 'GREATER_THAN';
    case LessThan = 'LESS_THAN';
    case GreaterThanOrEqual = 'GREATER_THAN_OR_EQUAL';
    case LessThanOrEqual = 'LESS_THAN_OR_EQUAL';

    public function symbol(): string
    {
        return match ($this) {
            self::GreaterThan => '>',
            self::LessThan => '<',
            self::GreaterThanOrEqual => '>=',
            self::LessThanOrEqual => '<=',
        };
    }
}
