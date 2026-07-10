<?php

namespace App\Enums;

/** Copied verbatim from georisk-platform's data_acquisition.value_objects.AcquisitionFormat. */
enum AcquisitionFormat: string
{
    case GeoJson = 'GEOJSON';
    case Csv = 'CSV';
    case GeoTiff = 'GEOTIFF';
    case Shapefile = 'SHAPEFILE';
    case Json = 'JSON';

    public function label(): string
    {
        return match ($this) {
            self::GeoJson => 'GeoJSON',
            self::Csv => 'CSV',
            self::GeoTiff => 'GeoTIFF',
            self::Shapefile => 'Shapefile',
            self::Json => 'JSON',
        };
    }
}
