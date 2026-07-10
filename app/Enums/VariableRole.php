<?php

namespace App\Enums;

/**
 * Copied verbatim from georisk-platform's data_acquisition.value_objects.VariableRole.
 * Multiple Linear Regression requires exactly one DEPENDENT variable in a
 * VariableSelection (the real backend's own guard) — everything else
 * (INDEPENDENT/DERIVED/CONTROL) becomes a predictor.
 */
enum VariableRole: string
{
    case Dependent = 'DEPENDENT';
    case Independent = 'INDEPENDENT';
    case Derived = 'DERIVED';
    case Control = 'CONTROL';

    public function label(): string
    {
        return match ($this) {
            self::Dependent => 'Dependent',
            self::Independent => 'Independent',
            self::Derived => 'Derived',
            self::Control => 'Control',
        };
    }
}
