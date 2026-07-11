<?php

namespace App\Support;

use App\Enums\RemoteSensingSource;
use App\Enums\SpectralIndex;

/**
 * Wave 11 §1 — the "Satellite Catalog." This is a deliberately STATIC
 * reference catalog of the six real Earth Engine collections Sprint 14's
 * `GoogleEarthEngineProvider` supports, not a live per-scene browser: the
 * real backend has no endpoint to search/list individual scenes (no
 * "acquisition date"/"cloud cover %" field is ever returned for a single
 * image — GEE jobs here always read an AOI-mean composite via
 * `reduceRegion`, never per-scene metadata; confirmed by reading
 * `georisk-platform`'s `data_acquisition/interface/schemas.py` and
 * `infrastructure/gee_connector.py` directly). Every fact below is copied
 * verbatim from those two real backend source files (collection asset
 * ID, native ground-sample-distance, cloud-maskable/atmospherically-
 * corrected booleans) or is well-documented public information about the
 * named collection (mission/processing-level/coverage prose) — never a
 * fabricated per-request measurement. Per-tenant "real usage" facts
 * (last acquired, cloud-masking applied count) are computed separately,
 * from real `AcquisitionJobDto` history, by the caller.
 */
final class SatelliteCatalog
{
    /**
     * @return array{
     *     source: RemoteSensingSource,
     *     mission: string,
     *     collectionAssetId: string,
     *     resolutionMetres: int,
     *     processingLevel: string,
     *     coverage: string,
     *     cloudMaskable: bool,
     *     atmosphericallyCorrected: bool,
     *     computableIndices: list<SpectralIndex>,
     * }[]
     */
    public static function rows(): array
    {
        return array_map(
            fn (RemoteSensingSource $source) => self::row($source),
            RemoteSensingSource::cases(),
        );
    }

    /** @return array{source: RemoteSensingSource, mission: string, collectionAssetId: string, resolutionMetres: int, processingLevel: string, coverage: string, cloudMaskable: bool, atmosphericallyCorrected: bool, computableIndices: list<SpectralIndex>} */
    public static function row(RemoteSensingSource $source): array
    {
        return [
            'source' => $source,
            'mission' => self::mission($source),
            'collectionAssetId' => self::collectionAssetId($source),
            'resolutionMetres' => self::resolutionMetres($source),
            'processingLevel' => self::processingLevel($source),
            'coverage' => self::coverage($source),
            'cloudMaskable' => self::isCloudMaskable($source),
            'atmosphericallyCorrected' => self::isAtmosphericallyCorrected($source),
            'computableIndices' => self::computableIndices($source),
        ];
    }

    public static function mission(RemoteSensingSource $source): string
    {
        return match ($source) {
            RemoteSensingSource::Sentinel1 => 'Sentinel-1 (ESA Copernicus) — C-band SAR',
            RemoteSensingSource::Sentinel2 => 'Sentinel-2 (ESA Copernicus) — multispectral optical',
            RemoteSensingSource::Landsat => 'Landsat 8 (USGS/NASA) — multispectral + thermal',
            RemoteSensingSource::Modis => 'MODIS (NASA Terra) — multispectral optical',
            RemoteSensingSource::Chirps => 'CHIRPS (UCSB Climate Hazards Center) — gridded precipitation',
            RemoteSensingSource::Era5 => 'ERA5 (ECMWF) — atmospheric reanalysis',
        };
    }

    /** Real Earth Engine asset ID — copied verbatim from gee_connector.py's `_COLLECTION_BY_SOURCE`. */
    public static function collectionAssetId(RemoteSensingSource $source): string
    {
        return match ($source) {
            RemoteSensingSource::Sentinel1 => 'COPERNICUS/S1_GRD',
            RemoteSensingSource::Sentinel2 => 'COPERNICUS/S2_SR_HARMONIZED',
            RemoteSensingSource::Landsat => 'LANDSAT/LC08/C02/T1_L2',
            RemoteSensingSource::Modis => 'MODIS/061/MOD09GA',
            RemoteSensingSource::Chirps => 'UCSB-CHG/CHIRPS/DAILY',
            RemoteSensingSource::Era5 => 'ECMWF/ERA5/DAILY',
        };
    }

    /** Native ground-sample-distance in metres — copied verbatim from gee_connector.py's `_NATIVE_SCALE_METRES_BY_SOURCE`. Not user-configurable: every GEE job in this platform reads at this fixed, native scale. */
    public static function resolutionMetres(RemoteSensingSource $source): int
    {
        return match ($source) {
            RemoteSensingSource::Sentinel1 => 10,
            RemoteSensingSource::Sentinel2 => 10,
            RemoteSensingSource::Landsat => 30,
            RemoteSensingSource::Modis => 500,
            RemoteSensingSource::Chirps => 5566,
            RemoteSensingSource::Era5 => 27830,
        };
    }

    public static function processingLevel(RemoteSensingSource $source): string
    {
        return match ($source) {
            RemoteSensingSource::Sentinel1 => 'GRD (Ground Range Detected) — SAR backscatter, no atmospheric-correction concept',
            RemoteSensingSource::Sentinel2 => 'Level-2A Surface Reflectance (atmospherically corrected upstream by ESA)',
            RemoteSensingSource::Landsat => 'Collection 2 Level-2 Surface Reflectance/Surface Temperature (atmospherically corrected upstream by USGS)',
            RemoteSensingSource::Modis => 'Surface Reflectance (MOD09GA, atmospherically corrected upstream by NASA)',
            RemoteSensingSource::Chirps => 'Gridded daily precipitation estimate (gauge-satellite blend, no atmospheric-correction concept)',
            RemoteSensingSource::Era5 => 'Gridded daily reanalysis (model output, no atmospheric-correction concept)',
        };
    }

    public static function coverage(RemoteSensingSource $source): string
    {
        return match ($source) {
            RemoteSensingSource::Sentinel1 => 'Global, ~6-12 day revisit, since 2014',
            RemoteSensingSource::Sentinel2 => 'Global, ~5 day revisit, since 2015',
            RemoteSensingSource::Landsat => 'Global, 16 day revisit, since 2013',
            RemoteSensingSource::Modis => 'Global, daily, since 2000',
            RemoteSensingSource::Chirps => '50°S-50°N, daily, since 1981',
            RemoteSensingSource::Era5 => 'Global, daily, since 1979',
        };
    }

    /** Copied from gee_connector.py's `_CLOUD_MASKABLE_SOURCES`. */
    public static function isCloudMaskable(RemoteSensingSource $source): bool
    {
        return in_array($source, [RemoteSensingSource::Sentinel2, RemoteSensingSource::Landsat], true);
    }

    /** Copied from gee_connector.py's `_ALREADY_ATMOSPHERICALLY_CORRECTED_SOURCES`. */
    public static function isAtmosphericallyCorrected(RemoteSensingSource $source): bool
    {
        return in_array($source, [RemoteSensingSource::Sentinel2, RemoteSensingSource::Landsat, RemoteSensingSource::Modis], true);
    }

    /**
     * Which spectral indices this source can actually produce a real
     * value for — copied from the domain rule in
     * `data_acquisition/domain/feature_extraction.py`'s
     * `BAND_NAMES_BY_SOURCE`/`_REQUIRED_BANDS_BY_INDEX` (which logical
     * bands each source exposes vs. which bands each index needs).
     * Sentinel-1 is SAR-only and maps to no logical optical/thermal band,
     * so none of these indices apply to it at all.
     *
     * @return list<SpectralIndex>
     */
    public static function computableIndices(RemoteSensingSource $source): array
    {
        return match ($source) {
            RemoteSensingSource::Sentinel1 => [],
            RemoteSensingSource::Sentinel2 => [SpectralIndex::Ndvi, SpectralIndex::Evi, SpectralIndex::Savi, SpectralIndex::Ndwi, SpectralIndex::Nbr, SpectralIndex::Dnbr],
            RemoteSensingSource::Landsat => [SpectralIndex::Ndvi, SpectralIndex::Evi, SpectralIndex::Savi, SpectralIndex::Ndwi, SpectralIndex::Nbr, SpectralIndex::Dnbr, SpectralIndex::Lst],
            RemoteSensingSource::Modis => [SpectralIndex::Ndvi, SpectralIndex::Evi, SpectralIndex::Savi, SpectralIndex::Ndwi, SpectralIndex::Nbr, SpectralIndex::Dnbr],
            RemoteSensingSource::Chirps => [],
            RemoteSensingSource::Era5 => [SpectralIndex::Spei],
        };
    }
}
