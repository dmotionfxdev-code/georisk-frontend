<?php

namespace App\Enums;

/**
 * Copied verbatim from georisk-platform's data_acquisition.value_objects.RemoteSensingSource
 * — which Earth Engine collection a GOOGLE_EARTH_ENGINE AcquisitionJob
 * pulls from. Only meaningful when `provider === DataProvider::GoogleEarthEngine`.
 */
enum RemoteSensingSource: string
{
    case Sentinel1 = 'SENTINEL_1';
    case Sentinel2 = 'SENTINEL_2';
    case Landsat = 'LANDSAT';
    case Modis = 'MODIS';
    case Chirps = 'CHIRPS';
    case Era5 = 'ERA5';

    public function label(): string
    {
        return match ($this) {
            self::Sentinel1 => 'Sentinel-1',
            self::Sentinel2 => 'Sentinel-2',
            self::Landsat => 'Landsat',
            self::Modis => 'MODIS',
            self::Chirps => 'CHIRPS',
            self::Era5 => 'ERA5',
        };
    }
}
