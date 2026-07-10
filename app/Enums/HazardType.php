<?php

namespace App\Enums;

/** Copied verbatim from georisk-platform's assessment.value_objects.HazardType. */
enum HazardType: string
{
    case Flood = 'FLOOD';
    case Wildfire = 'WILDFIRE';
    case Drought = 'DROUGHT';
    case Landslide = 'LANDSLIDE';

    public function label(): string
    {
        return match ($this) {
            self::Flood => 'Flood (FIRAS)',
            self::Wildfire => 'Wildfire (WRRAS)',
            self::Drought => 'Drought (DIRAS)',
            self::Landslide => 'Landslide (LRAS)',
        };
    }

    /** Only Flood/Wildfire have a shipped hazard strategy as of v1.2. */
    public function isAvailable(): bool
    {
        return match ($this) {
            self::Flood, self::Wildfire => true,
            default => false,
        };
    }

    /**
     * Wave 4 addition — the Analysis Engine's hazard-strategy package name
     * for this hazard type (StageResult.strategy_version's prefix). Used
     * by the Hazard Analysis tab's single generic screen to label which
     * system produced the results being shown, without a second,
     * hazard-specific page ever existing.
     */
    public function analysisSystemLabel(): string
    {
        return match ($this) {
            self::Flood => 'FIRAS',
            self::Wildfire => 'WRRAS',
            self::Drought => 'DIRAS',
            self::Landslide => 'LRAS',
        };
    }
}
