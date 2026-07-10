<?php

namespace App\Enums;

/** Copied verbatim from georisk-platform's data_acquisition.value_objects.VariableCategory. */
enum VariableCategory: string
{
    case VegetationAndFuel = 'VEGETATION_AND_FUEL';
    case SurfaceEnergy = 'SURFACE_ENERGY';
    case Meteorological = 'METEOROLOGICAL';
    case Terrain = 'TERRAIN';
    case SoilMoisture = 'SOIL_MOISTURE';
    case HumanInfluence = 'HUMAN_INFLUENCE';
    case Drought = 'DROUGHT';
    case Other = 'OTHER';

    public function label(): string
    {
        return match ($this) {
            self::VegetationAndFuel => 'Vegetation & fuel',
            self::SurfaceEnergy => 'Surface energy',
            self::Meteorological => 'Meteorological',
            self::Terrain => 'Terrain',
            self::SoilMoisture => 'Soil moisture',
            self::HumanInfluence => 'Human influence',
            self::Drought => 'Drought',
            self::Other => 'Other',
        };
    }
}
