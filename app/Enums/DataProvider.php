<?php

namespace App\Enums;

/**
 * Copied verbatim from georisk-platform's data_acquisition.value_objects.DataProvider.
 * Two overlapping purposes in one enum (matches the real API exactly):
 * the broader "what a catalogued Dataset came from" vocabulary (CHIRPS,
 * MODIS, ...) plus the five members an AcquisitionJob may actually be
 * scheduled against — see `ACQUISITION_CAPABLE`.
 */
enum DataProvider: string
{
    case Chirps = 'CHIRPS';
    case Era5 = 'ERA5';
    case Modis = 'MODIS';
    case Sentinel = 'SENTINEL';
    case Landsat = 'LANDSAT';
    case Smap = 'SMAP';
    case Viirs = 'VIIRS';
    case Grace = 'GRACE';
    case Gpm = 'GPM';
    case Era5Land = 'ERA5_LAND';
    case Merra2 = 'MERRA2';
    case Ncep = 'NCEP';
    case Cru = 'CRU';
    case Worldclim = 'WORLDCLIM';
    case UserUpload = 'USER_UPLOAD';
    case Sensor = 'SENSOR';
    case Manual = 'MANUAL';
    case Other = 'OTHER';
    case GoogleEarthEngine = 'GOOGLE_EARTH_ENGINE';
    case Usgs = 'USGS';
    case Nasa = 'NASA';
    case Copernicus = 'COPERNICUS';
    case LocalUpload = 'LOCAL_UPLOAD';

    public function label(): string
    {
        return match ($this) {
            self::Era5, self::Era5Land => str_replace('_', '-', $this->value),
            self::GoogleEarthEngine => 'Google Earth Engine',
            self::UserUpload => 'User upload',
            self::LocalUpload => 'Local upload',
            default => ucfirst(strtolower($this->value)),
        };
    }

    /**
     * The five `DataProvider` members an AcquisitionJob may actually be
     * scheduled against (`ACQUISITION_CAPABLE_PROVIDERS` on the real
     * backend) — the Schedule Acquisition Wizard's Provider step offers
     * only these, never the broader catalog-only vocabulary above.
     *
     * @return list<self>
     */
    public static function acquisitionCapable(): array
    {
        return [self::GoogleEarthEngine, self::Usgs, self::Nasa, self::Copernicus, self::LocalUpload];
    }
}
