<?php

namespace App\Enums;

/** Copied verbatim from georisk-platform's geospatial.value_objects.OutputFormat. */
enum OutputFormat: string
{
    case GeoJson = 'GEOJSON';
    case Csv = 'CSV';
    case Shapefile = 'SHAPEFILE';

    public function label(): string
    {
        return match ($this) {
            self::GeoJson => 'GeoJSON',
            self::Csv => 'CSV',
            self::Shapefile => 'Shapefile',
        };
    }
}
