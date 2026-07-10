<?php

namespace App\Enums;

/** Copied verbatim from georisk-platform's validation.value_objects.Verdict. */
enum Verdict: string
{
    case Pass = 'PASS';
    case Fail = 'FAIL';

    public function label(): string
    {
        return match ($this) {
            self::Pass => 'PASS',
            self::Fail => 'FAIL',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Pass => 'green',
            self::Fail => 'red',
        };
    }
}
