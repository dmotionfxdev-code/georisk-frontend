<?php

namespace App\Enums;

/** Copied verbatim from georisk-platform's notification.value_objects.AlertSeverity. */
enum AlertSeverity: string
{
    case Low = 'LOW';
    case Medium = 'MEDIUM';
    case High = 'HIGH';
    case Critical = 'CRITICAL';

    public function label(): string
    {
        return ucfirst(strtolower($this->value));
    }

    public function tone(): string
    {
        return match ($this) {
            self::Low => 'neutral',
            self::Medium => 'amber',
            self::High => 'amber',
            self::Critical => 'red',
        };
    }
}
