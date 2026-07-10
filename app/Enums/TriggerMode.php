<?php

namespace App\Enums;

/** Copied verbatim from georisk-platform's assessment.workflow_value_objects.TriggerMode. */
enum TriggerMode: string
{
    case Automatic = 'AUTOMATIC';
    case Manual = 'MANUAL';

    public function label(): string
    {
        return ucfirst(strtolower($this->value));
    }
}
