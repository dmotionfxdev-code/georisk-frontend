<?php

namespace App\Enums;

/** Copied verbatim from georisk-platform's geospatial.value_objects.SamplingMethod. */
enum SamplingMethod: string
{
    case StratifiedRandom = 'STRATIFIED_RANDOM';
    case SimpleRandom = 'SIMPLE_RANDOM';

    public function label(): string
    {
        return match ($this) {
            self::StratifiedRandom => 'Stratified random',
            self::SimpleRandom => 'Simple random',
        };
    }

    /** The backend rejects STRATIFIED_RANDOM with zero strata — mirrors that guard client-side, doesn't replace it. */
    public function requiresStrata(): bool
    {
        return $this === self::StratifiedRandom;
    }
}
