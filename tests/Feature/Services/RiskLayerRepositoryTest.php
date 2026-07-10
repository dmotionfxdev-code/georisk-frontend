<?php

use App\Enums\RoleName;
use App\Repositories\RiskLayerRepository;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view']);
});

function fakeRiskLayer(array $overrides = []): array
{
    return array_merge([
        'id' => 'risk-layer-1',
        'assessment_id' => 'assessment-1',
        'hazard_type' => 'FLOOD',
        'stage_type' => 'RISK',
        'stage_result_id' => 'stage-result-1',
        'dataset_id' => 'dataset-1',
        'version' => 1,
        'geometry_type' => 'Polygon',
        'feature_count' => 2,
        'bounding_box' => [0.0, 0.0, 30.0, 30.0],
        'crs' => 'EPSG:4326',
        'risk_index' => 0.1101,
        'risk_level' => 'LOW',
        'classification' => 'Low Risk',
        'formula_version' => 'fri-multiplicative-v2',
        'generated_at' => now()->toISOString(),
        'raster_metadata' => [
            'available' => false,
            'reason' => 'This platform\'s GIS dependencies are vector-only.',
            'suggested_bounding_box' => [0.0, 0.0, 30.0, 30.0],
            'suggested_crs' => 'EPSG:4326',
        ],
    ], $overrides);
}

function fakeRiskLayerGeojson(): array
{
    return [
        'type' => 'FeatureCollection',
        'features' => [
            [
                'type' => 'Feature',
                'geometry' => ['type' => 'Polygon', 'coordinates' => [[[0, 0], [0, 10], [10, 10], [10, 0], [0, 0]]]],
                'properties' => [
                    'assessment_id' => 'assessment-1',
                    'hazard_type' => 'FLOOD',
                    'stage_type' => 'RISK',
                    'risk_index' => 0.1101,
                    'risk_level' => 'LOW',
                    'classification' => 'Low Risk',
                    'analysis_timestamp' => now()->toISOString(),
                    'formula_version' => 'fri-multiplicative-v2',
                    'dataset_id' => 'dataset-1',
                    'geometry_type' => 'Polygon',
                    'source_attributes' => ['name' => 'Field A'],
                ],
            ],
        ],
    ];
}

it('maps GET /assessments/{id}/risk-layer into a real, typed DTO', function () {
    Http::fake([
        '*/assessments/assessment-1/risk-layer' => Http::response(fakeRiskLayer(), 200),
    ]);

    $layer = app(RiskLayerRepository::class)->latest('assessment-1');

    expect($layer->riskIndex)->toBe(0.1101)
        ->and($layer->riskLevel)->toBe('LOW')
        ->and($layer->classification)->toBe('Low Risk')
        ->and($layer->featureCount)->toBe(2)
        ->and($layer->geometryType)->toBe('Polygon')
        ->and($layer->rasterMetadata->available)->toBeFalse();
});

it('returns null (not an error) when no risk layer has been generated yet', function () {
    Http::fake([
        '*/assessments/assessment-1/risk-layer' => Http::response(['detail' => 'No risk layer has been generated for assessment assessment-1'], 404),
    ]);

    expect(app(RiskLayerRepository::class)->latest('assessment-1'))->toBeNull();
});

it('fetches the real GeoJSON FeatureCollection from /risk-layer.geojson', function () {
    Http::fake([
        '*/assessments/assessment-1/risk-layer.geojson' => Http::response(fakeRiskLayerGeojson(), 200),
    ]);

    $geojson = app(RiskLayerRepository::class)->geojson('assessment-1');

    expect($geojson['type'])->toBe('FeatureCollection')
        ->and($geojson['features'])->toHaveCount(1)
        ->and($geojson['features'][0]['properties']['risk_level'])->toBe('LOW')
        ->and($geojson['features'][0]['properties']['source_attributes']['name'])->toBe('Field A');
});

it('returns null geojson (not an error) when no risk layer has been generated yet', function () {
    Http::fake([
        '*/assessments/assessment-1/risk-layer.geojson' => Http::response(['detail' => 'Not found'], 404),
    ]);

    expect(app(RiskLayerRepository::class)->geojson('assessment-1'))->toBeNull();
});
