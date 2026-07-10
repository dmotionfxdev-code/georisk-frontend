<?php

namespace App\Enums;

/** Copied verbatim from georisk-platform's geospatial.value_objects.SamplingCampaignStatus. */
enum SamplingCampaignStatus: string
{
    case Draft = 'DRAFT';
    case Generated = 'GENERATED';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Generated => 'Generated',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Generated => 'green',
        };
    }
}
