<?php

use App\Enums\RoleName;
use App\Livewire\Assessments\DatasetsTab;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakeAcquisitionJobResponse(array $overrides = []): array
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
            ['timestamp' => now()->toISOString(), 'actor' => 'user-1', 'action' => 'SCHEDULED', 'description' => 'Acquisition scheduled from LOCAL_UPLOAD', 'source_reference' => 'manual-test-upload.geojson'],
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

it('groups real acquisition jobs into Scheduled/Running/Completed/Failed', function () {
    Http::fake([
        '*/datasets*' => Http::response(['data' => []], 200),
        '*/dataset-sources' => Http::response(['data' => []], 200),
        '*/acquisition-jobs' => Http::response(['data' => [
            fakeAcquisitionJobResponse(['id' => 'job-1', 'status' => 'SCHEDULED', 'source_reference' => 'scheduled-job']),
            fakeAcquisitionJobResponse(['id' => 'job-2', 'status' => 'COMPLETED', 'source_reference' => 'completed-job', 'dataset_id' => 'dataset-1']),
            fakeAcquisitionJobResponse(['id' => 'job-3', 'status' => 'FAILED', 'source_reference' => 'failed-job', 'error' => 'USGS is not configured (no base_url set)']),
        ]], 200),
    ]);

    $component = Livewire::test(DatasetsTab::class, ['assessmentId' => 'assessment-1'])->call('load');

    $component
        ->assertSee('Scheduled (1)')
        ->assertSee('Completed (1)')
        ->assertSee('Failed (1)')
        ->assertSee('scheduled-job')
        ->assertSee('completed-job')
        ->assertSee('failed-job');
});

it('launches a SCHEDULED job via the real execute action, then refreshes', function () {
    Http::fake([
        '*/datasets*' => Http::response(['data' => []], 200),
        '*/dataset-sources' => Http::response(['data' => []], 200),
        '*/acquisition-jobs/job-1/actions/execute' => Http::response(fakeAcquisitionJobResponse(['status' => 'COMPLETED', 'dataset_id' => 'dataset-1']), 200),
        '*/acquisition-jobs' => Http::response(['data' => [fakeAcquisitionJobResponse(['status' => 'SCHEDULED'])]], 200),
    ]);

    Livewire::test(DatasetsTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->call('launchAcquisition', 'job-1')
        ->assertDispatched('toast');

    Http::assertSent(fn ($request) => str_contains($request->url(), '/acquisition-jobs/job-1/actions/execute'));
});

it('surfaces the real backend rejection when launching an already-run job', function () {
    Http::fake([
        '*/datasets*' => Http::response(['data' => []], 200),
        '*/dataset-sources' => Http::response(['data' => []], 200),
        '*/acquisition-jobs/job-1/actions/execute' => Http::response(['detail' => 'Cannot start AcquisitionJob job-1 from status COMPLETED'], 409),
        '*/acquisition-jobs' => Http::response(['data' => [fakeAcquisitionJobResponse(['status' => 'COMPLETED'])]], 200),
    ]);

    Livewire::test(DatasetsTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->call('launchAcquisition', 'job-1')
        ->assertSet('actionError', 'Cannot start AcquisitionJob job-1 from status COMPLETED');
});

it('offers Retry on a FAILED job, opening the wizard pre-filled from its own real parameters', function () {
    Http::fake([
        '*/datasets*' => Http::response(['data' => []], 200),
        '*/dataset-sources' => Http::response(['data' => []], 200),
        '*/acquisition-jobs' => Http::response(['data' => [
            fakeAcquisitionJobResponse(['id' => 'job-1', 'status' => 'FAILED', 'source_reference' => 'failed-upload.geojson', 'error' => 'boom']),
        ]], 200),
    ]);

    $component = Livewire::test(DatasetsTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->call('retryJob', 'job-1');

    $component
        ->assertSet('view', 'wizard')
        ->assertSet('retryFromJobId', 'job-1');

    expect($component->instance()->retryFromJob()->sourceReference)->toBe('failed-upload.geojson');
});

it('has no Cancel action wired to any real endpoint — honestly disabled since the API has no cancel route', function () {
    Http::fake([
        '*/datasets*' => Http::response(['data' => []], 200),
        '*/dataset-sources' => Http::response(['data' => []], 200),
        '*/acquisition-jobs' => Http::response(['data' => [fakeAcquisitionJobResponse(['status' => 'SCHEDULED'])]], 200),
    ]);

    Livewire::test(DatasetsTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSee('Cancel')
        ->assertSee('supported by the API yet');

    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'cancel'));
});

it('derives Provider Status from the most recent real job per provider', function () {
    Http::fake([
        '*/datasets*' => Http::response(['data' => []], 200),
        '*/dataset-sources' => Http::response(['data' => []], 200),
        '*/acquisition-jobs' => Http::response(['data' => [
            fakeAcquisitionJobResponse(['id' => 'job-1', 'provider' => 'LOCAL_UPLOAD', 'status' => 'COMPLETED', 'scheduled_at' => now()->subMinute()->toISOString()]),
            fakeAcquisitionJobResponse(['id' => 'job-2', 'provider' => 'GOOGLE_EARTH_ENGINE', 'status' => 'FAILED', 'error' => 'Google Earth Engine is not configured (no service account credentials set)', 'scheduled_at' => now()->toISOString()]),
        ]], 200),
    ]);

    $component = Livewire::test(DatasetsTab::class, ['assessmentId' => 'assessment-1'])->call('load');

    $statuses = collect($component->instance()->providerStatuses())->keyBy(fn ($s) => $s['provider']->value);
    expect($statuses['LOCAL_UPLOAD']['state'])->toBe('configured');
    expect($statuses['GOOGLE_EARTH_ENGINE']['state'])->toBe('unavailable');
    expect($statuses['NASA']['state'])->toBe('unused');
});

it('shows the real Job Timeline provenance — Scheduled, Running, Completed/Failed', function () {
    Http::fake([
        '*/datasets*' => Http::response(['data' => []], 200),
        '*/dataset-sources' => Http::response(['data' => []], 200),
        '*/acquisition-jobs' => Http::response(['data' => [
            fakeAcquisitionJobResponse(['status' => 'COMPLETED', 'provenance' => [
                ['timestamp' => now()->subMinutes(3)->toISOString(), 'actor' => 'user-1', 'action' => 'SCHEDULED', 'description' => 'Acquisition scheduled from LOCAL_UPLOAD', 'source_reference' => null],
                ['timestamp' => now()->subMinutes(2)->toISOString(), 'actor' => 'system', 'action' => 'STARTED', 'description' => 'Fetch started', 'source_reference' => null],
                ['timestamp' => now()->subMinute()->toISOString(), 'actor' => 'system', 'action' => 'COMPLETED', 'description' => 'Fetched, validated, and catalogued successfully', 'source_reference' => 'dataset-1'],
            ]]),
        ]], 200),
    ]);

    Livewire::test(DatasetsTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSeeInOrder(['SCHEDULED', 'STARTED', 'COMPLETED'])
        ->assertSee('Fetched, validated, and catalogued successfully');
});
