<?php

use App\Enums\RoleName;
use App\Livewire\Assessments\DatasetsTab;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakeIntegrationDatasetResponse(array $overrides = []): array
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
            ['timestamp' => now()->toISOString(), 'actor' => 'user-1', 'action' => 'CATALOGUED', 'description' => "Initial cataloguing", 'source_reference' => null],
        ],
        'catalogued_by' => 'user-1',
        'created_at' => now()->toISOString(),
    ], $overrides);
}

function fakeIntegrationJobResponse(array $overrides = []): array
{
    return array_merge([
        'id' => 'job-1',
        'tenant_id' => 'tenant-1',
        'provider' => 'LOCAL_UPLOAD',
        'source_reference' => 'manual-test-upload.geojson',
        'format' => 'GEOJSON',
        'dataset_source_id' => 'source-1',
        'declared_crs' => 'EPSG:4326',
        'status' => 'SCHEDULED',
        'dataset_id' => null,
        'error' => null,
        'requested_by' => 'user-1',
        'provenance' => [
            ['timestamp' => now()->toISOString(), 'actor' => 'user-1', 'action' => 'SCHEDULED', 'description' => 'Acquisition scheduled from LOCAL_UPLOAD', 'source_reference' => null],
        ],
        'scheduled_at' => now()->toISOString(),
        'started_at' => null,
        'completed_at' => null,
        'remote_sensing_source' => null,
        'aoi_id' => null,
        'temporal_start' => null,
        'temporal_end' => null,
        'comparison_temporal_start' => null,
        'comparison_temporal_end' => null,
        'requested_preprocessing' => [],
        'requested_indices' => [],
        'applied_preprocessing' => [],
        'extracted_features' => null,
        'skipped_features' => null,
    ], $overrides);
}

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'assessment:manage', 'dataset:view', 'dataset:manage']);
});

it('shows an honest message when this assessment has no AOI yet, instead of a fake "linked" list', function () {
    Http::fake([
        '*/datasets*' => Http::response(['data' => []], 200),
        '*/dataset-sources' => Http::response(['data' => []], 200),
        '*/acquisition-jobs' => Http::response(['data' => []], 200),
    ]);

    Livewire::test(DatasetsTab::class, ['assessmentId' => 'assessment-1', 'aoiId' => null])
        ->call('load')
        ->assertSee('Define an AOI');
});

it('links only the real acquisition jobs whose aoi_id matches this assessment\'s own AOI', function () {
    Http::fake([
        '*/datasets*' => Http::response(['data' => [
            fakeIntegrationDatasetResponse(['id' => 'dataset-linked', 'name' => 'linked-dataset.tif']),
            fakeIntegrationDatasetResponse(['id' => 'dataset-other', 'name' => 'other-tenant-dataset.tif']),
        ]], 200),
        '*/dataset-sources' => Http::response(['data' => []], 200),
        '*/acquisition-jobs' => Http::response(['data' => [
            fakeIntegrationJobResponse(['id' => 'job-linked', 'aoi_id' => 'aoi-1', 'status' => 'COMPLETED', 'dataset_id' => 'dataset-linked']),
            fakeIntegrationJobResponse(['id' => 'job-other-aoi', 'aoi_id' => 'aoi-999', 'status' => 'COMPLETED', 'dataset_id' => 'dataset-other']),
            fakeIntegrationJobResponse(['id' => 'job-no-aoi', 'aoi_id' => null, 'status' => 'COMPLETED', 'dataset_id' => 'dataset-other']),
        ]], 200),
    ]);

    $component = Livewire::test(DatasetsTab::class, ['assessmentId' => 'assessment-1', 'aoiId' => 'aoi-1'])
        ->call('load');

    $linkedIds = array_map(fn ($d) => $d->id, $component->instance()->linkedDatasets());
    expect($linkedIds)->toBe(['dataset-linked']);
});

it('walks the full flow: schedule a real acquisition, launch it, then see it linked and refreshed', function () {
    Http::fake([
        '*/datasets*' => Http::sequence()
            ->push(['data' => []], 200) // initial load — nothing catalogued yet
            ->push(['data' => []], 200) // after scheduling — still nothing catalogued (job not launched yet)
            ->push(['data' => [fakeIntegrationDatasetResponse(['id' => 'dataset-1', 'name' => 'freshly-acquired.geojson'])]], 200), // after launching
        '*/dataset-sources' => Http::response(['data' => [
            ['id' => 'source-1', 'tenant_id' => 'tenant-1', 'name' => 'Local upload source', 'provider' => 'LOCAL_UPLOAD', 'description' => '', 'is_active' => true, 'created_by' => 'user-1', 'created_at' => now()->toISOString()],
        ]], 200),
        '*/acquisition-jobs' => Http::sequence()
            ->push(['data' => []], 200) // initial load
            ->push(['data' => [fakeIntegrationJobResponse(['id' => 'job-1', 'aoi_id' => 'aoi-1', 'status' => 'SCHEDULED'])]], 200) // after scheduling
            ->push(['data' => [fakeIntegrationJobResponse(['id' => 'job-1', 'aoi_id' => 'aoi-1', 'status' => 'COMPLETED', 'dataset_id' => 'dataset-1'])]], 200), // after launching
        '*/acquisition-jobs/job-1/actions/execute' => Http::response(fakeIntegrationJobResponse(['id' => 'job-1', 'aoi_id' => 'aoi-1', 'status' => 'COMPLETED', 'dataset_id' => 'dataset-1']), 200),
    ]);

    $tab = Livewire::test(DatasetsTab::class, ['assessmentId' => 'assessment-1', 'aoiId' => 'aoi-1'])
        ->call('load')
        ->assertSet('view', 'catalog')
        ->call('openWizard')
        ->assertSet('view', 'wizard');

    $tab->dispatch('acquisition-job-scheduled');
    $tab->assertSet('view', 'catalog');
    $tab->assertSet('acquisitionJobs', fn ($jobs) => count($jobs) === 1 && $jobs[0]->status->value === 'SCHEDULED');

    $tab->call('launchAcquisition', 'job-1');
    $tab->assertSet('acquisitionJobs', fn ($jobs) => $jobs[0]->status->value === 'COMPLETED');

    $linkedNames = array_map(fn ($d) => $d->name, $tab->instance()->linkedDatasets());
    expect($linkedNames)->toBe(['freshly-acquired.geojson']);
});
