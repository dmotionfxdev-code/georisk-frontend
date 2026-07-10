<?php

use App\Enums\RoleName;
use Illuminate\Support\Facades\Http;

function fakeRiskLayerGeojsonForDownload(): array
{
    return [
        'type' => 'FeatureCollection',
        'features' => [
            [
                'type' => 'Feature',
                'geometry' => ['type' => 'Polygon', 'coordinates' => [[[0, 0], [0, 10], [10, 10], [10, 0], [0, 0]]]],
                'properties' => ['assessment_id' => 'assessment-1', 'risk_level' => 'LOW'],
            ],
        ],
    ];
}

it('streams the real backend GeoJSON as a file download with no backend change', function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view']);
    Http::fake([
        '*/assessments/assessment-1/risk-layer.geojson' => Http::response(fakeRiskLayerGeojsonForDownload(), 200),
    ]);

    $response = $this->get('/assessments/assessment-1/risk-layer/download');

    $response->assertOk();
    $response->assertHeader('Content-Disposition', 'attachment; filename="risk-layer-assessment-1.geojson"');
    expect($response->json('type'))->toBe('FeatureCollection');
    expect($response->json('features.0.properties.risk_level'))->toBe('LOW');
});

it('returns a 404 (not a crash) when no risk layer has been generated yet', function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view']);
    Http::fake([
        '*/assessments/assessment-1/risk-layer.geojson' => Http::response(['detail' => 'Not found'], 404),
    ]);

    $response = $this->get('/assessments/assessment-1/risk-layer/download');

    $response->assertNotFound();
});

it('rejects a user without assessment:view before ever calling the backend', function () {
    actingAsGeoRisk(RoleName::Analyst, []);
    Http::fake();

    $response = $this->get('/assessments/assessment-1/risk-layer/download');

    $response->assertForbidden();
    Http::assertNothingSent();
});

it('requires authentication', function () {
    $response = $this->get('/assessments/assessment-1/risk-layer/download');

    $response->assertRedirect('/login');
});
