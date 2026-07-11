<?php

use App\Enums\RoleName;
use App\Livewire\RemoteSensing\RemoteSensingPage;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakeRsAcquisitionJob(array $overrides = []): array
{
    return array_merge([
        'id' => 'job-1',
        'tenant_id' => 'tenant-1',
        'provider' => 'GOOGLE_EARTH_ENGINE',
        'source_reference' => 'Sentinel-2 acquisition',
        'format' => 'GEOTIFF',
        'dataset_source_id' => 'gee-source-1',
        'declared_crs' => 'EPSG:4326',
        'status' => 'SCHEDULED',
        'dataset_id' => null,
        'error' => null,
        'requested_by' => 'user-1',
        'provenance' => [
            ['timestamp' => now()->toISOString(), 'actor' => 'user-1', 'action' => 'SCHEDULED', 'description' => 'Acquisition scheduled from GOOGLE_EARTH_ENGINE', 'source_reference' => 'Sentinel-2 acquisition'],
        ],
        'scheduled_at' => now()->toISOString(),
        'started_at' => null,
        'completed_at' => null,
        'remote_sensing_source' => 'SENTINEL_2',
        'aoi_id' => 'aoi-1',
        'temporal_start' => now()->subMonth()->toISOString(),
        'temporal_end' => now()->toISOString(),
        'comparison_temporal_start' => null,
        'comparison_temporal_end' => null,
        'requested_preprocessing' => ['CLOUD_MASKING'],
        'requested_indices' => ['NDVI'],
        'applied_preprocessing' => [],
        'extracted_features' => null,
        'skipped_features' => null,
    ], $overrides);
}

function fakeRsDatasetSource(array $overrides = []): array
{
    return array_merge([
        'id' => 'gee-source-1',
        'tenant_id' => 'tenant-1',
        'name' => 'Google Earth Engine',
        'provider' => 'GOOGLE_EARTH_ENGINE',
        'description' => 'Registered from the Remote Sensing module.',
        'is_active' => true,
        'created_by' => 'user-1',
        'created_at' => now()->toISOString(),
    ], $overrides);
}

function fakeRsAssessment(array $overrides = []): array
{
    return array_merge([
        'id' => 'assessment-1', 'tenant_id' => 't-1', 'name' => 'Rufiji Basin', 'hazard_type' => 'FLOOD',
        'status' => 'READY', 'created_by' => 'analyst-1', 'created_at' => now()->toISOString(),
        'updated_at' => now()->toISOString(), 'cancellation_reason' => '',
    ], $overrides);
}

function fakeRsAoi(array $overrides = []): array
{
    return array_merge([
        'id' => 'aoi-1', 'tenant_id' => 't-1', 'assessment_id' => 'assessment-1', 'version' => 1,
        'status' => 'ACTIVE', 'geometry' => ['type' => 'Polygon', 'coordinates' => [[[1, 1], [2, 1], [2, 2], [1, 1]]]],
        'name' => 'AOI', 'source' => 'DRAWN', 'notes' => '', 'area_m2' => 100.0, 'perimeter_m' => 40.0,
        'centroid_longitude' => 1.5, 'centroid_latitude' => 1.5,
        'bbox' => ['min_lon' => 1, 'min_lat' => 1, 'max_lon' => 2, 'max_lat' => 2],
        'created_by' => 'user-1', 'created_at' => now()->toISOString(),
    ], $overrides);
}

beforeEach(function () {
    actingAsGeoRisk(RoleName::Owner, ['assessment:view', 'dataset:view', 'dataset:manage']);
});

it('shows an honest empty-state dashboard before any acquisition exists', function () {
    Http::fake([
        '*/acquisition-jobs' => Http::response(['data' => []], 200),
        '*/dataset-sources' => Http::response(['data' => []], 200),
        '*/assessments*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    Livewire::test(RemoteSensingPage::class)
        ->call('load')
        ->assertSee('No acquisitions yet.')
        ->assertSee('Storage Consumption')
        ->assertSee('Not available');
});

it('renders real recent acquisitions and dataset usage counts', function () {
    Http::fake([
        '*/acquisition-jobs' => Http::response(['data' => [
            fakeRsAcquisitionJob(['id' => 'job-1', 'status' => 'COMPLETED', 'remote_sensing_source' => 'SENTINEL_2', 'extracted_features' => ['NDVI' => 0.42]]),
            fakeRsAcquisitionJob(['id' => 'job-2', 'status' => 'SCHEDULED']),
        ]], 200),
        '*/dataset-sources' => Http::response(['data' => [fakeRsDatasetSource()]], 200),
        '*/assessments*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    Livewire::test(RemoteSensingPage::class)
        ->call('load')
        ->assertSee('Sentinel-2 acquisition')
        ->assertSee('0.4200')
        ->assertSeeInOrder(['Sentinel-2', '1']);
});

it('discloses that the Satellite Catalog is a static reference, not a live scene browser', function () {
    Http::fake([
        '*/acquisition-jobs' => Http::response(['data' => []], 200),
        '*/dataset-sources' => Http::response(['data' => []], 200),
        '*/assessments*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    Livewire::test(RemoteSensingPage::class)
        ->call('load')
        ->call('switchTab', 'catalog')
        ->assertSee('not a live per-scene browser')
        ->assertSee('COPERNICUS/S2_SR_HARMONIZED')
        ->assertSee('Never acquired in this tenant');
});

it('reports Google Earth Engine as not configured from a real job\'s own honest error', function () {
    Http::fake([
        '*/acquisition-jobs' => Http::response(['data' => [
            fakeRsAcquisitionJob(['status' => 'FAILED', 'error' => 'Google Earth Engine is not configured (no service account credentials set)']),
        ]], 200),
        '*/dataset-sources' => Http::response(['data' => []], 200),
        '*/assessments*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    Livewire::test(RemoteSensingPage::class)
        ->call('load')
        ->call('switchTab', 'catalog')
        ->assertSee('not configured')
        ->assertSee('Google Earth Engine is not configured');
});

it('resolves the real AOI for a chosen assessment in the Acquire & Preview tab', function () {
    Http::fake([
        '*/acquisition-jobs' => Http::response(['data' => []], 200),
        '*/dataset-sources' => Http::response(['data' => [fakeRsDatasetSource()]], 200),
        // More specific pattern registered FIRST — Http::fake() resolves
        // overlapping URL patterns in registration order, and the broader
        // '*/assessments*' below would otherwise also match this AOI URL.
        '*/assessments/assessment-1/aoi' => Http::response(fakeRsAoi(), 200),
        '*/assessments*' => Http::response(['data' => [fakeRsAssessment()], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    Livewire::test(RemoteSensingPage::class)
        ->call('load')
        ->set('acquireAssessmentId', 'assessment-1')
        ->assertSet('acquireAoiId', 'aoi-1')
        ->assertSet('acquireAoiError', null);
});

it('honestly reports when the chosen assessment has no AOI yet', function () {
    Http::fake([
        '*/acquisition-jobs' => Http::response(['data' => []], 200),
        '*/dataset-sources' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/aoi' => Http::response(['detail' => 'Not found'], 404),
        '*/assessments*' => Http::response(['data' => [fakeRsAssessment()], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    Livewire::test(RemoteSensingPage::class)
        ->call('load')
        ->set('acquireAssessmentId', 'assessment-1')
        ->assertSet('acquireAoiId', null)
        ->assertSee('no AOI defined yet');
});

it('requires an AOI before submitting an acquisition', function () {
    Http::fake([
        '*/acquisition-jobs' => Http::response(['data' => []], 200),
        '*/dataset-sources' => Http::response(['data' => [fakeRsDatasetSource()]], 200),
        '*/assessments*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    Livewire::test(RemoteSensingPage::class)
        ->call('load')
        ->set('acquireTemporalStart', '2024-01-01')
        ->set('acquireTemporalEnd', '2024-01-31')
        ->call('submitAcquisition')
        ->assertSet('acquireError', 'Choose an assessment with a real AOI first.');
});

it('requires a registered Google Earth Engine dataset source before submitting', function () {
    Http::fake([
        '*/acquisition-jobs' => Http::response(['data' => []], 200),
        '*/dataset-sources' => Http::response(['data' => []], 200),
        '*/assessments*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    Livewire::test(RemoteSensingPage::class)
        ->call('load')
        ->set('acquireAoiId', 'aoi-1')
        ->set('acquireTemporalStart', '2024-01-01')
        ->set('acquireTemporalEnd', '2024-01-31')
        ->call('submitAcquisition')
        ->assertSet('acquireError', 'Register a Google Earth Engine dataset source first (below).');
});

it('schedules and immediately executes a real acquisition, then shows its real computed preview', function () {
    Http::fake([
        '*/acquisition-jobs/job-1/actions/execute' => Http::response(fakeRsAcquisitionJob(['status' => 'COMPLETED', 'applied_preprocessing' => ['CLOUD_MASKING'], 'extracted_features' => ['NDVI' => 0.5123]]), 200),
        '*/acquisition-jobs' => function ($request) {
            return $request->method() === 'POST'
                ? Http::response(fakeRsAcquisitionJob(['status' => 'SCHEDULED']), 201)
                : Http::response(['data' => []], 200);
        },
        '*/dataset-sources' => Http::response(['data' => [fakeRsDatasetSource()]], 200),
        '*/assessments*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    Livewire::test(RemoteSensingPage::class)
        ->call('load')
        ->set('acquireAoiId', 'aoi-1')
        ->set('acquireTemporalStart', '2024-01-01')
        ->set('acquireTemporalEnd', '2024-01-31')
        ->call('submitAcquisition')
        ->assertSet('acquireError', null)
        ->assertSee('0.5123')
        ->assertSee('Cloud masking');
});

it('shows the real honest failure when Google Earth Engine is not configured', function () {
    Http::fake([
        '*/acquisition-jobs/job-1/actions/execute' => Http::response(fakeRsAcquisitionJob(['status' => 'FAILED', 'error' => 'Google Earth Engine is not configured (no service account credentials set)']), 200),
        '*/acquisition-jobs' => function ($request) {
            return $request->method() === 'POST'
                ? Http::response(fakeRsAcquisitionJob(['status' => 'SCHEDULED']), 201)
                : Http::response(['data' => []], 200);
        },
        '*/dataset-sources' => Http::response(['data' => [fakeRsDatasetSource()]], 200),
        '*/assessments*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    Livewire::test(RemoteSensingPage::class)
        ->call('load')
        ->set('acquireAoiId', 'aoi-1')
        ->set('acquireTemporalStart', '2024-01-01')
        ->set('acquireTemporalEnd', '2024-01-31')
        ->call('submitAcquisition')
        ->assertSee('Google Earth Engine is not configured');
});

it('registers a real Google Earth Engine dataset source on demand', function () {
    Http::fake([
        '*/acquisition-jobs' => Http::response(['data' => []], 200),
        '*/dataset-sources' => function ($request) {
            return $request->method() === 'POST'
                ? Http::response(fakeRsDatasetSource(), 201)
                : Http::response(['data' => []], 200);
        },
        '*/assessments*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    Livewire::test(RemoteSensingPage::class)
        ->call('load')
        ->assertSee('Register one now')
        ->call('registerGeeDatasetSource')
        ->assertSet('datasetSources', fn ($sources) => count($sources) === 1);
});

it('filters and paginates the real Acquisition History table', function () {
    $jobs = array_map(
        fn ($i) => fakeRsAcquisitionJob(['id' => "job-$i", 'source_reference' => "Job $i", 'status' => $i % 2 === 0 ? 'COMPLETED' : 'FAILED']),
        range(1, 25),
    );

    Http::fake([
        '*/acquisition-jobs' => Http::response(['data' => $jobs], 200),
        '*/dataset-sources' => Http::response(['data' => []], 200),
        '*/assessments*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    $component = Livewire::test(RemoteSensingPage::class)
        ->call('load')
        ->call('switchTab', 'history');

    expect($component->instance()->historyTotalPages())->toBe(2);

    $component->set('historyStatusFilter', 'FAILED');

    // Asserted against the component's own filtered data (not raw page
    // HTML): every other tab's widgets (e.g. Dashboard's own "Recent
    // Acquisitions") stay mounted off-screen and would also render some
    // of these same fixture jobs, making a blanket assertSee/assertDontSee
    // over the whole page unreliable here.
    $filtered = $component->instance()->filteredJobs();
    expect(collect($filtered)->pluck('sourceReference'))
        ->toContain('Job 1')
        ->not->toContain('Job 2');
});

it('discloses that re-download is never offered, for any provider', function () {
    Http::fake([
        '*/acquisition-jobs' => Http::response(['data' => []], 200),
        '*/dataset-sources' => Http::response(['data' => []], 200),
        '*/assessments*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    Livewire::test(RemoteSensingPage::class)
        ->call('load')
        ->call('switchTab', 'history')
        ->assertSee('Re-download is not offered');
});

it('discloses that Earth Engine credentials are environment-configured, never viewable or settable here', function () {
    Http::fake([
        '*/acquisition-jobs' => Http::response(['data' => []], 200),
        '*/dataset-sources' => Http::response(['data' => []], 200),
        '*/assessments*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    Livewire::test(RemoteSensingPage::class)
        ->call('load')
        ->call('switchTab', 'configuration')
        ->assertSee('GEE_SERVICE_ACCOUNT_EMAIL')
        ->assertSee('no backend API to view, set, or update them at runtime');
});

it('hides the real connectivity test action from a role below Admin', function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'dataset:view']);

    Http::fake([
        '*/acquisition-jobs' => Http::response(['data' => []], 200),
        '*/dataset-sources' => Http::response(['data' => []], 200),
        '*/assessments*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    Livewire::test(RemoteSensingPage::class)
        ->call('load')
        ->call('switchTab', 'configuration')
        ->assertDontSee('Test connectivity');
});

it('runs a real connectivity test and reports the real honest outcome', function () {
    Http::fake([
        '*/acquisition-jobs/job-1/actions/execute' => Http::response(fakeRsAcquisitionJob(['status' => 'FAILED', 'error' => 'Google Earth Engine is not configured (no service account credentials set)']), 200),
        '*/acquisition-jobs' => function ($request) {
            return $request->method() === 'POST'
                ? Http::response(fakeRsAcquisitionJob(['status' => 'SCHEDULED']), 201)
                : Http::response(['data' => []], 200);
        },
        '*/dataset-sources' => Http::response(['data' => [fakeRsDatasetSource()]], 200),
        // More specific pattern registered FIRST — Http::fake() resolves
        // overlapping URL patterns in registration order, and the broader
        // '*/assessments*' below would otherwise also match this AOI URL.
        '*/assessments/assessment-1/aoi' => Http::response(fakeRsAoi(), 200),
        '*/assessments*' => Http::response(['data' => [fakeRsAssessment()], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    Livewire::test(RemoteSensingPage::class)
        ->call('load')
        ->call('switchTab', 'configuration')
        ->set('testAssessmentId', 'assessment-1')
        ->call('testConnectivity')
        ->assertSee('Google Earth Engine is not configured');
});
