<?php

use App\Enums\RemoteSensingSource;
use App\Enums\SpectralIndex;
use App\Support\SatelliteCatalog;

it('lists all six real supported Earth Engine collections', function () {
    expect(SatelliteCatalog::rows())->toHaveCount(6);
});

it('mirrors the real backend gee_connector.py native resolution constants', function () {
    expect(SatelliteCatalog::resolutionMetres(RemoteSensingSource::Sentinel1))->toBe(10)
        ->and(SatelliteCatalog::resolutionMetres(RemoteSensingSource::Sentinel2))->toBe(10)
        ->and(SatelliteCatalog::resolutionMetres(RemoteSensingSource::Landsat))->toBe(30)
        ->and(SatelliteCatalog::resolutionMetres(RemoteSensingSource::Modis))->toBe(500)
        ->and(SatelliteCatalog::resolutionMetres(RemoteSensingSource::Chirps))->toBe(5566)
        ->and(SatelliteCatalog::resolutionMetres(RemoteSensingSource::Era5))->toBe(27830);
});

it('never claims Sentinel-1 (SAR-only) can compute any optical/thermal spectral index', function () {
    expect(SatelliteCatalog::computableIndices(RemoteSensingSource::Sentinel1))->toBe([]);
});

it('only offers LST for Landsat — the only source with a real thermal band in this pipeline', function () {
    foreach (RemoteSensingSource::cases() as $source) {
        $indices = SatelliteCatalog::computableIndices($source);
        if ($source === RemoteSensingSource::Landsat) {
            expect($indices)->toContain(SpectralIndex::Lst);
        } else {
            expect($indices)->not->toContain(SpectralIndex::Lst);
        }
    }
});

it('only offers SPEI for ERA5 — the only source with both precipitation and temperature bands', function () {
    foreach (RemoteSensingSource::cases() as $source) {
        $indices = SatelliteCatalog::computableIndices($source);
        if ($source === RemoteSensingSource::Era5) {
            expect($indices)->toBe([SpectralIndex::Spei]);
        } else {
            expect($indices)->not->toContain(SpectralIndex::Spei);
        }
    }
});

it('marks only Sentinel-2 and Landsat as cloud-maskable, mirroring the real backend', function () {
    foreach (RemoteSensingSource::cases() as $source) {
        $expected = in_array($source, [RemoteSensingSource::Sentinel2, RemoteSensingSource::Landsat], true);
        expect(SatelliteCatalog::isCloudMaskable($source))->toBe($expected);
    }
});
