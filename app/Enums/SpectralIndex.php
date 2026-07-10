<?php

namespace App\Enums;

/** Copied verbatim from georisk-platform's data_acquisition.value_objects.SpectralIndex. */
enum SpectralIndex: string
{
    case Ndvi = 'NDVI';
    case Evi = 'EVI';
    case Savi = 'SAVI';
    case Ndwi = 'NDWI';
    case Lst = 'LST';
    case Nbr = 'NBR';
    case Dnbr = 'DNBR';
    case Spei = 'SPEI';

    public function label(): string
    {
        return $this->value;
    }
}
