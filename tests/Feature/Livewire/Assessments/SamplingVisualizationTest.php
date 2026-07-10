<?php

use App\Enums\RoleName;
use App\Livewire\Assessments\SamplingCampaignDetails;
use App\Livewire\Shared\MapCanvas;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakeSamplingCampaignDetailsResponse(array $overrides = []): array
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

$aoiGeometry = ['type' => 'Polygon', 'coordinates' => [[[35.0, -6.8], [35.1, -6.8], [35.1, -6.9], [35.0, -6.9], [35.0, -6.8]]]];

it('does not show the map yet for a DRAFT campaign with no generated points', function () use ($aoiGeometry) {
    Http::fake(['*/assessments/assessment-1/sampling-campaigns/campaign-1' => Http::response(fakeSamplingCampaignDetailsResponse(['status' => 'DRAFT']), 200)]);

    Livewire::test(SamplingCampaignDetails::class, [
        'assessmentId' => 'assessment-1',
        'campaignId' => 'campaign-1',
        'aoiGeometry' => $aoiGeometry,
    ])
        ->call('load')
        ->assertSee('Generate sample points')
        ->assertSet('points', []);
});

it('fetches and renders real sample points once a campaign is GENERATED', function () use ($aoiGeometry) {
    Http::fake([
        '*/assessments/assessment-1/sampling-campaigns/campaign-1/points' => Http::response(['data' => [
            ['id' => 'p1', 'longitude' => 35.02, 'latitude' => -6.82, 'stratum' => 'Flooded'],
            ['id' => 'p2', 'longitude' => 35.06, 'latitude' => -6.86, 'stratum' => null],
        ]], 200),
        '*/assessments/assessment-1/sampling-campaigns/campaign-1' => Http::response(fakeSamplingCampaignDetailsResponse(['status' => 'GENERATED', 'sample_count' => 2]), 200),
    ]);

    $component = Livewire::test(SamplingCampaignDetails::class, [
        'assessmentId' => 'assessment-1',
        'campaignId' => 'campaign-1',
        'aoiGeometry' => $aoiGeometry,
    ])->call('load');

    $component->assertSet('points', [
        ['longitude' => 35.02, 'latitude' => -6.82, 'stratum' => 'Flooded'],
        ['longitude' => 35.06, 'latitude' => -6.86, 'stratum' => null],
    ]);
});

it('generates points via the real action route, then loads them and refreshes the parent list', function () use ($aoiGeometry) {
    Http::fake([
        '*/assessments/assessment-1/sampling-campaigns/campaign-1/actions/generate-points' => Http::response(fakeSamplingCampaignDetailsResponse(['status' => 'GENERATED', 'sample_count' => 1]), 200),
        '*/assessments/assessment-1/sampling-campaigns/campaign-1/points' => Http::response(['data' => [
            ['id' => 'p1', 'longitude' => 35.02, 'latitude' => -6.82, 'stratum' => null],
        ]], 200),
        '*/assessments/assessment-1/sampling-campaigns/campaign-1' => Http::response(fakeSamplingCampaignDetailsResponse(['status' => 'DRAFT']), 200),
    ]);

    Livewire::test(SamplingCampaignDetails::class, [
        'assessmentId' => 'assessment-1',
        'campaignId' => 'campaign-1',
        'aoiGeometry' => $aoiGeometry,
    ])
        ->call('load')
        ->call('generatePoints')
        ->assertDispatched('sampling-campaign-saved')
        ->assertDispatched('toast')
        ->assertSet('points', [['longitude' => 35.02, 'latitude' => -6.82, 'stratum' => null]]);
});

it('mounts MapCanvas in sampling mode carrying the AOI boundary and real sample points', function () {
    $geometry = ['type' => 'Polygon', 'coordinates' => [[[1, 1], [2, 1], [2, 2], [1, 1]]]];
    $points = [['longitude' => 35.02, 'latitude' => -6.82, 'stratum' => 'Flooded']];

    Livewire::test(MapCanvas::class, [
        'initialGeojson' => $geometry,
        'points' => $points,
        'mode' => 'sampling',
    ])
        ->assertSet('mode', 'sampling')
        ->assertSet('initialGeojson', $geometry)
        ->assertSet('points', $points);
});

it('mounts MapCanvas in compare mode carrying both the primary and the ghost-overlay geometry', function () {
    $left = ['type' => 'Polygon', 'coordinates' => [[[1, 1], [2, 1], [2, 2], [1, 1]]]];
    $right = ['type' => 'Polygon', 'coordinates' => [[[3, 3], [4, 3], [4, 4], [3, 3]]]];

    Livewire::test(MapCanvas::class, [
        'initialGeojson' => $left,
        'compareGeojson' => $right,
        'mode' => 'compare',
    ])
        ->assertSet('mode', 'compare')
        ->assertSet('initialGeojson', $left)
        ->assertSet('compareGeojson', $right);
});
