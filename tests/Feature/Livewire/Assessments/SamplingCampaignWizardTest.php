<?php

use App\Enums\RoleName;
use App\Livewire\Assessments\SamplingCampaignWizard;
use App\Support\SamplingBounds;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakeSamplingCampaignResponse(array $overrides = []): array
{
    return array_merge([
        'id' => 'campaign-1',
        'tenant_id' => 'tenant-1',
        'assessment_id' => 'assessment-1',
        'aoi_id' => 'aoi-1',
        'name' => 'Flood exposure — round 1',
        'status' => 'DRAFT',
        'strategy' => [
            'method' => 'SIMPLE_RANDOM',
            'sample_size' => 5000,
            'min_per_class' => 30,
            'allocation_method' => 'PROPORTIONAL',
            'random_seed' => 12345,
            'coordinate_system' => 'EPSG:4326',
            'output_formats' => ['GEOJSON'],
        ],
        'strata' => [],
        'sample_count' => 0,
        'created_by' => 'user-1',
        'created_at' => now()->toISOString(),
    ], $overrides);
}

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'assessment:manage']);
});

it('blocks submission when this assessment has no AOI defined yet', function () {
    Livewire::test(SamplingCampaignWizard::class, ['assessmentId' => 'assessment-1', 'aoiId' => null])
        ->set('name', 'My campaign')
        ->call('goToStep', 3)
        ->call('submit')
        ->assertSet('submitError', 'This assessment has no AOI defined yet — define one on the AOI tab first.');
});

it('rejects a sample size outside the real backend bounds before ever calling the API', function () {
    Http::fake(); // no route should be hit

    Livewire::test(SamplingCampaignWizard::class, ['assessmentId' => 'assessment-1', 'aoiId' => 'aoi-1'])
        ->set('name', 'My campaign')
        ->set('sampleSize', SamplingBounds::MAX_SAMPLE_SIZE + 1)
        ->call('submit')
        ->assertSet('submitError', fn ($msg) => str_contains($msg, 'Sample size must be between'));

    Http::assertNothingSent();
});

it('requires at least one stratum for stratified random sampling — mirrors the real backend guard', function () {
    Livewire::test(SamplingCampaignWizard::class, ['assessmentId' => 'assessment-1', 'aoiId' => 'aoi-1'])
        ->set('name', 'My campaign')
        ->set('method', 'STRATIFIED_RANDOM')
        ->call('submit')
        ->assertSet('submitError', 'Stratified random sampling requires at least one stratum.');
});

it('creates a DRAFT campaign via the real endpoint with simple random sampling and no strata', function () {
    Http::fake(['*/assessments/assessment-1/sampling-campaigns' => Http::response(fakeSamplingCampaignResponse(), 201)]);

    Livewire::test(SamplingCampaignWizard::class, ['assessmentId' => 'assessment-1', 'aoiId' => 'aoi-1'])
        ->set('name', 'Flood exposure — round 1')
        ->set('method', 'SIMPLE_RANDOM')
        ->set('sampleSize', 5000)
        ->call('submit')
        ->assertDispatched('sampling-campaign-saved')
        ->assertDispatched('sampling-campaign-selected', campaignId: 'campaign-1')
        ->assertDispatched('toast');

    Http::assertSent(function ($request) {
        return str_contains($request->url(), '/sampling-campaigns')
            && $request['method'] === 'SIMPLE_RANDOM'
            && $request['strata'] === [];
    });
});

it('creates a stratified campaign carrying the real strata and allocation method through to the request body', function () {
    Http::fake(['*/assessments/assessment-1/sampling-campaigns' => Http::response(fakeSamplingCampaignResponse([
        'strategy' => array_merge(fakeSamplingCampaignResponse()['strategy'], ['method' => 'STRATIFIED_RANDOM', 'allocation_method' => 'EQUAL']),
        'strata' => [['label' => 'Flooded', 'proportion' => 0.4], ['label' => 'Not flooded', 'proportion' => 0.6]],
    ]), 201)]);

    Livewire::test(SamplingCampaignWizard::class, ['assessmentId' => 'assessment-1', 'aoiId' => 'aoi-1'])
        ->set('name', 'Stratified round')
        ->set('method', 'STRATIFIED_RANDOM')
        ->call('addStratum')
        ->set('strata.0.label', 'Flooded')
        ->set('strata.0.proportion', 0.4)
        ->call('addStratum')
        ->set('strata.1.label', 'Not flooded')
        ->set('strata.1.proportion', 0.6)
        ->set('allocationMethod', 'EQUAL')
        ->call('submit')
        ->assertDispatched('sampling-campaign-selected', campaignId: 'campaign-1');

    Http::assertSent(function ($request) {
        return $request['method'] === 'STRATIFIED_RANDOM'
            && $request['allocation_method'] === 'EQUAL'
            && count($request['strata']) === 2
            && $request['strata'][0]['label'] === 'Flooded';
    });
});

it('surfaces the real backend rejection verbatim when the create request fails', function () {
    Http::fake(['*/assessments/assessment-1/sampling-campaigns' => Http::response(['detail' => 'Strata proportions must sum to 1.0'], 409)]);

    Livewire::test(SamplingCampaignWizard::class, ['assessmentId' => 'assessment-1', 'aoiId' => 'aoi-1'])
        ->set('name', 'Stratified round')
        ->set('method', 'STRATIFIED_RANDOM')
        ->call('addStratum')
        ->set('strata.0.label', 'Flooded')
        ->set('strata.0.proportion', 0.9)
        ->call('submit')
        ->assertSet('submitError', 'Strata proportions must sum to 1.0');
});

it('removes a stratum row', function () {
    Livewire::test(SamplingCampaignWizard::class, ['assessmentId' => 'assessment-1', 'aoiId' => 'aoi-1'])
        ->call('addStratum')
        ->call('addStratum')
        ->assertCount('strata', 2)
        ->call('removeStratum', 0)
        ->assertCount('strata', 1);
});
