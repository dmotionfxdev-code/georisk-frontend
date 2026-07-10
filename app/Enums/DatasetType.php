<?php

namespace App\Enums;

/** Copied verbatim from georisk-platform's data_acquisition.value_objects.DatasetType. */
enum DatasetType: string
{
    case Raster = 'RASTER';
    case Vector = 'VECTOR';
    case Tabular = 'TABULAR';
    case TimeSeries = 'TIME_SERIES';
    case PointObservations = 'POINT_OBSERVATIONS';

    public function label(): string
    {
        return match ($this) {
            self::Raster => 'Raster',
            self::Vector => 'Vector',
            self::Tabular => 'Tabular',
            self::TimeSeries => 'Time series',
            self::PointObservations => 'Point observations',
        };
    }
}
