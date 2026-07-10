<?php

use App\DTOs\AcquisitionJobDto;
use App\DTOs\DatasetSourceDto;
use App\Enums\RoleName;
use App\Livewire\Assessments\ScheduleAcquisitionWizard;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakeDatasetSourceDto(string $id = 'source-1', string $name = 'Local upload source'): DatasetSourceDto
{
    return DatasetSourceDto::fromArray([
        'id' => $id,
        'tenant_id' => 'tenant-1',
        'name' => $name,
        'provider' => 'LOCAL_UPLOAD',
        'description' => '',
        'is_active' => true,
        'created_by' => 'user-1',
        'created_at' => now()->toISOString(),
    ]);
}

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'assessment:manage', 'dataset:view', 'dataset:manage']);
});

it('blocks a Google Earth Engine job with no AOI — mirrors the real backend guard', function () {
    Livewire::test(ScheduleAcquisitionWizard::class, [
        'assessmentId' => 'assessment-1',
        'aoiId' => null,
        'datasetSources' => [fakeDatasetSourceDto()],
        'retryFrom' => null,
    ])
        ->set('provider', 'GOOGLE_EARTH_ENGINE')
        ->set('datasetSourceId', 'source-1')
        ->set('sourceReference', 'sentinel-2-test')
        ->call('submit')
        ->assertSet('submitError', fn ($msg) => str_contains($msg, 'require this assessment'));
});

it('schedules a real LOCAL_UPLOAD job with an uploaded file, base64-encoded', function () {
    Http::fake(['*/acquisition-jobs' => Http::response([
        'id' => 'job-1', 'tenant_id' => 't', 'provider' => 'LOCAL_UPLOAD', 'source_reference' => 'my-upload.geojson',
        'format' => 'GEOJSON', 'dataset_source_id' => 'source-1', 'declared_crs' => 'EPSG:4326', 'status' => 'SCHEDULED',
        'dataset_id' => null, 'error' => null, 'requested_by' => 'user-1', 'provenance' => [],
        'scheduled_at' => now()->toISOString(), 'started_at' => null, 'completed_at' => null,
        'remote_sensing_source' => null, 'aoi_id' => null, 'temporal_start' => null, 'temporal_end' => null,
        'comparison_temporal_start' => null, 'comparison_temporal_end' => null,
        'requested_preprocessing' => [], 'requested_indices' => [], 'applied_preprocessing' => [],
        'extracted_features' => null, 'skipped_features' => null,
    ], 201)]);

    $file = UploadedFile::fake()->create('my-upload.geojson', 5);

    Livewire::test(ScheduleAcquisitionWizard::class, [
        'assessmentId' => 'assessment-1',
        'aoiId' => null,
        'datasetSources' => [fakeDatasetSourceDto()],
        'retryFrom' => null,
    ])
        ->set('provider', 'LOCAL_UPLOAD')
        ->set('datasetSourceId', 'source-1')
        ->set('sourceReference', 'my-upload.geojson')
        ->set('uploadedFile', $file)
        ->call('submit')
        ->assertDispatched('acquisition-job-scheduled')
        ->assertDispatched('toast');

    Http::assertSent(function ($request) {
        return $request['provider'] === 'LOCAL_UPLOAD'
            && $request['raw_content_base64'] !== null
            && base64_decode($request['raw_content_base64']) !== false;
    });
});

it('requires choosing a file before submitting a LOCAL_UPLOAD job', function () {
    Livewire::test(ScheduleAcquisitionWizard::class, [
        'assessmentId' => 'assessment-1',
        'aoiId' => null,
        'datasetSources' => [fakeDatasetSourceDto()],
        'retryFrom' => null,
    ])
        ->set('provider', 'LOCAL_UPLOAD')
        ->set('datasetSourceId', 'source-1')
        ->set('sourceReference', 'my-upload.geojson')
        ->call('submit')
        ->assertSet('submitError', 'Choose a file to upload.');
});

it('schedules a real Google Earth Engine job carrying the assessment AOI, remote sensing source, and temporal range', function () {
    Http::fake(['*/acquisition-jobs' => Http::response([
        'id' => 'job-2', 'tenant_id' => 't', 'provider' => 'GOOGLE_EARTH_ENGINE', 'source_reference' => 'sentinel-2-test',
        'format' => 'GEOTIFF', 'dataset_source_id' => 'source-1', 'declared_crs' => 'EPSG:4326', 'status' => 'SCHEDULED',
        'dataset_id' => null, 'error' => null, 'requested_by' => 'user-1', 'provenance' => [],
        'scheduled_at' => now()->toISOString(), 'started_at' => null, 'completed_at' => null,
        'remote_sensing_source' => 'SENTINEL_2', 'aoi_id' => 'aoi-1', 'temporal_start' => now()->toISOString(), 'temporal_end' => now()->toISOString(),
        'comparison_temporal_start' => null, 'comparison_temporal_end' => null,
        'requested_preprocessing' => [], 'requested_indices' => [], 'applied_preprocessing' => [],
        'extracted_features' => null, 'skipped_features' => null,
    ], 201)]);

    Livewire::test(ScheduleAcquisitionWizard::class, [
        'assessmentId' => 'assessment-1',
        'aoiId' => 'aoi-1',
        'datasetSources' => [fakeDatasetSourceDto()],
        'retryFrom' => null,
    ])
        ->set('provider', 'GOOGLE_EARTH_ENGINE')
        ->set('datasetSourceId', 'source-1')
        ->set('sourceReference', 'sentinel-2-test')
        ->set('format', 'GEOTIFF')
        ->set('remoteSensingSource', 'SENTINEL_2')
        ->set('temporalStart', '2026-01-01')
        ->set('temporalEnd', '2026-06-01')
        ->call('submit')
        ->assertDispatched('acquisition-job-scheduled');

    Http::assertSent(function ($request) {
        return $request['provider'] === 'GOOGLE_EARTH_ENGINE'
            && $request['aoi_id'] === 'aoi-1'
            && $request['remote_sensing_source'] === 'SENTINEL_2';
    });
});

it('surfaces the real backend rejection verbatim when scheduling fails', function () {
    Http::fake(['*/acquisition-jobs' => Http::response(['detail' => 'GOOGLE_EARTH_ENGINE acquisition jobs require an aoi_id'], 400)]);

    Livewire::test(ScheduleAcquisitionWizard::class, [
        'assessmentId' => 'assessment-1',
        'aoiId' => 'aoi-1',
        'datasetSources' => [fakeDatasetSourceDto()],
        'retryFrom' => null,
    ])
        ->set('provider', 'GOOGLE_EARTH_ENGINE')
        ->set('datasetSourceId', 'source-1')
        ->set('sourceReference', 'sentinel-2-test')
        ->call('submit')
        ->assertSet('submitError', 'GOOGLE_EARTH_ENGINE acquisition jobs require an aoi_id');
});

it('pre-fills every field from a real FAILED job when retrying', function () {
    $retryFrom = AcquisitionJobDto::fromArray([
        'id' => 'job-1', 'tenant_id' => 't', 'provider' => 'GOOGLE_EARTH_ENGINE', 'source_reference' => 'failed-upload.geojson',
        'format' => 'GEOTIFF', 'dataset_source_id' => 'source-1', 'declared_crs' => 'EPSG:4326', 'status' => 'FAILED',
        'dataset_id' => null, 'error' => 'boom', 'requested_by' => 'user-1', 'provenance' => [],
        'scheduled_at' => now()->toISOString(), 'started_at' => now()->toISOString(), 'completed_at' => now()->toISOString(),
        'remote_sensing_source' => 'SENTINEL_1', 'aoi_id' => 'aoi-1', 'temporal_start' => '2026-01-01T00:00:00Z', 'temporal_end' => '2026-02-01T00:00:00Z',
        'comparison_temporal_start' => null, 'comparison_temporal_end' => null,
        'requested_preprocessing' => ['CLOUD_MASKING'], 'requested_indices' => ['NDVI'], 'applied_preprocessing' => [],
        'extracted_features' => null, 'skipped_features' => null,
    ]);

    Livewire::test(ScheduleAcquisitionWizard::class, [
        'assessmentId' => 'assessment-1',
        'aoiId' => 'aoi-1',
        'datasetSources' => [fakeDatasetSourceDto()],
        'retryFrom' => $retryFrom,
    ])
        ->assertSet('provider', 'GOOGLE_EARTH_ENGINE')
        ->assertSet('sourceReference', 'failed-upload.geojson')
        ->assertSet('format', 'GEOTIFF')
        ->assertSet('remoteSensingSource', 'SENTINEL_1')
        ->assertSet('requestedPreprocessing', ['CLOUD_MASKING'])
        ->assertSet('requestedIndices', ['NDVI']);
});
