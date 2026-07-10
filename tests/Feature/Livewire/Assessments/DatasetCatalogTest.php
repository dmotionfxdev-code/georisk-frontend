<?php

use App\Enums\RoleName;
use App\Livewire\Assessments\DatasetsTab;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakeDatasetResponse(array $overrides = []): array
{
    return array_merge([
        'id' => 'dataset-1',
        'tenant_id' => 'tenant-1',
        'dataset_source_id' => 'source-1',
        'version' => 1,
        'status' => 'CATALOGUED',
        'name' => 'chirps-rainfall-2026.tif',
        'dataset_type' => 'RASTER',
        'source' => 'AcquisitionJob job-1 via LOCAL_UPLOAD',
        'provider' => 'LOCAL_UPLOAD',
        'acquisition_date' => '2026-07-09',
        'spatial_resolution_m' => 250.0,
        'temporal_resolution' => 'DAILY',
        'crs' => 'EPSG:4326',
        'spatial_coverage' => 'Rufiji Basin',
        'temporal_coverage_start' => now()->toISOString(),
        'temporal_coverage_end' => now()->toISOString(),
        'processing_method' => 'RAW',
        'model_used' => null,
        'readiness' => [],
        'provenance' => [
            ['timestamp' => now()->toISOString(), 'actor' => 'user-1', 'action' => 'CATALOGUED', 'description' => "Initial cataloguing of 'chirps-rainfall-2026.tif'", 'source_reference' => null],
        ],
        'catalogued_by' => 'user-1',
        'created_at' => now()->toISOString(),
    ], $overrides);
}

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'assessment:manage', 'dataset:view', 'dataset:manage']);
});

function fakeEmptyDataAcquisitionEndpoints(): array
{
    return [
        '*/datasets*' => Http::response(['data' => []], 200),
        '*/acquisition-jobs' => Http::response(['data' => []], 200),
        '*/dataset-sources' => Http::response(['data' => []], 200),
    ];
}

it('shows a loading skeleton before wire:init fires', function () {
    Livewire::test(DatasetsTab::class, ['assessmentId' => 'assessment-1'])
        ->assertSet('loaded', false);
});

it('loads the real dataset catalog', function () {
    Http::fake(array_merge(fakeEmptyDataAcquisitionEndpoints(), [
        '*/datasets*' => Http::response(['data' => [fakeDatasetResponse()]], 200),
    ]));

    Livewire::test(DatasetsTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSee('chirps-rainfall-2026.tif')
        ->assertSee('Raster')
        ->assertSee('Local upload')
        ->assertSee('250.0 m')
        ->assertSee('EPSG:4326');
});

it('filters the dataset catalog client-side by search term — the real API has no free-text query param', function () {
    Http::fake(array_merge(fakeEmptyDataAcquisitionEndpoints(), [
        '*/datasets*' => Http::response(['data' => [
            fakeDatasetResponse(['id' => 'dataset-1', 'name' => 'chirps-rainfall-2026.tif']),
            fakeDatasetResponse(['id' => 'dataset-2', 'name' => 'sentinel-ndvi-2026.tif']),
        ]], 200),
    ]));

    // The Dataset Details Drawer pre-renders every loaded dataset (hidden
    // via x-show) so a previously-selected one stays viewable even while
    // filtered out of the visible table — so "not in the raw HTML" isn't
    // the right check here; assert against the filtering method itself,
    // the same thing the catalog table actually iterates.
    $component = Livewire::test(DatasetsTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->set('search', 'ndvi');

    $filteredNames = array_map(fn ($d) => $d->name, $component->instance()->filteredDatasets());
    expect($filteredNames)->toBe(['sentinel-ndvi-2026.tif']);
});

it('re-queries the real API when the dataset_type filter changes', function () {
    Http::fake(array_merge(fakeEmptyDataAcquisitionEndpoints(), [
        '*/datasets*' => Http::response(['data' => [fakeDatasetResponse()]], 200),
    ]));

    Livewire::test(DatasetsTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->set('datasetTypeFilter', 'VECTOR');

    Http::assertSent(fn ($request) => str_contains($request->url(), 'dataset_type=VECTOR'));
});

it('surfaces the real backend error message when loading fails', function () {
    Http::fake(['*/datasets*' => Http::response(['detail' => 'Something went wrong'], 500)]);

    Livewire::test(DatasetsTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSet('loadError', 'Something went wrong');
});

it('shows real Dataset Details in the drawer — metadata, provenance, version, acquisition date, provider, processing method', function () {
    Http::fake(array_merge(fakeEmptyDataAcquisitionEndpoints(), [
        '*/datasets*' => Http::response(['data' => [fakeDatasetResponse([
            'version' => 3,
            'acquisition_date' => '2026-06-01',
            'processing_method' => 'CLOUD_MASKED',
            'provenance' => [
                ['timestamp' => now()->toISOString(), 'actor' => 'user-1', 'action' => 'CATALOGUED', 'description' => 'Initial cataloguing', 'source_reference' => null],
                ['timestamp' => now()->toISOString(), 'actor' => 'user-1', 'action' => 'REVISED', 'description' => 'Revised metadata', 'source_reference' => 'dataset-0'],
            ],
        ])]], 200),
    ]));

    Livewire::test(DatasetsTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSee('v3')
        ->assertSee('2026-06-01')
        ->assertSee('Cloud masked')
        ->assertSee('Local upload')
        ->assertSee('REVISED')
        ->assertSee('Revised metadata');
});
