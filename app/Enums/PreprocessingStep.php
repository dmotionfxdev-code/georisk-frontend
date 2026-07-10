<?php

namespace App\Enums;

/** Copied verbatim from georisk-platform's data_acquisition.value_objects.PreprocessingStep. */
enum PreprocessingStep: string
{
    case CloudMasking = 'CLOUD_MASKING';
    case AtmosphericCorrection = 'ATMOSPHERIC_CORRECTION';
    case RadiometricCorrection = 'RADIOMETRIC_CORRECTION';
    case Reprojection = 'REPROJECTION';
    case AoiClipping = 'AOI_CLIPPING';

    public function label(): string
    {
        return match ($this) {
            self::CloudMasking => 'Cloud masking',
            self::AtmosphericCorrection => 'Atmospheric correction',
            self::RadiometricCorrection => 'Radiometric correction',
            self::Reprojection => 'Reprojection',
            self::AoiClipping => 'AOI clipping',
        };
    }
}
