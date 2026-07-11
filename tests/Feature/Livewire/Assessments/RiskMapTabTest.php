<?php

use App\Enums\RoleName;
use App\Livewire\Assessments\RiskMapTab;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view']);
});

function fakeRiskLayerForMapTab(array $overrides = []): array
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

function fakeRiskLayerGeojsonForMapTab(): array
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

it('shows a loading skeleton before wire:init fires', function () {
    Livewire::test(RiskMapTab::class, ['assessmentId' => 'assessment-1'])
        ->assertSet('loaded', false);
});

it('shows an honest empty state when no risk layer has been generated yet', function () {
    Http::fake([
        '*/assessments/assessment-1/risk-layer' => Http::response(['detail' => 'No risk layer has been generated'], 404),
    ]);

    Livewire::test(RiskMapTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSet('riskLayer', null)
        ->assertSee('No risk layer yet');
});

it('renders the real risk facts from the metadata endpoint, never a hardcoded number', function () {
    Http::fake([
        '*/assessments/assessment-1/risk-layer' => Http::response(fakeRiskLayerForMapTab(['risk_index' => 0.4321, 'risk_level' => 'HIGH', 'classification' => 'High Risk']), 200),
        '*/assessments/assessment-1/risk-layer.geojson' => Http::response(fakeRiskLayerGeojsonForMapTab(), 200),
    ]);

    Livewire::test(RiskMapTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSee('0.4321')
        ->assertSee('HIGH')
        ->assertSee('High Risk');
});

it('surfaces the real backend error message when loading fails', function () {
    Http::fake([
        '*/assessments/assessment-1/risk-layer' => Http::response(['detail' => 'Assessment not found'], 403),
    ]);

    Livewire::test(RiskMapTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSet('loadError', 'Assessment not found');
});

it('refreshes when the workflow advances so a freshly-generated risk layer shows up without a manual reload', function () {
    Http::fake([
        '*/assessments/assessment-1/risk-layer' => Http::sequence()
            ->push(['detail' => 'No risk layer has been generated'], 404)
            ->push(fakeRiskLayerForMapTab(), 200),
        '*/assessments/assessment-1/risk-layer.geojson' => Http::response(fakeRiskLayerGeojsonForMapTab(), 200),
    ]);

    Livewire::test(RiskMapTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSet('riskLayer', null)
        ->dispatch('assessment-status-changed', status: 'VALIDATED')
        ->assertSet('riskLayer', fn ($layer) => $layer !== null && $layer->riskLevel === 'LOW');
});

it('does not refresh before the initial load has ever happened', function () {
    Http::fake([
        '*/assessments/assessment-1/risk-layer' => Http::response(fakeRiskLayerForMapTab(), 200),
        '*/assessments/assessment-1/risk-layer.geojson' => Http::response(fakeRiskLayerGeojsonForMapTab(), 200),
    ]);

    Livewire::test(RiskMapTab::class, ['assessmentId' => 'assessment-1'])
        ->dispatch('assessment-status-changed', status: 'VALIDATED')
        ->assertSet('loaded', false);
});

it('exposes a Download GeoJSON link using the existing backend endpoint', function () {
    Http::fake([
        '*/assessments/assessment-1/risk-layer' => Http::response(fakeRiskLayerForMapTab(), 200),
        '*/assessments/assessment-1/risk-layer.geojson' => Http::response(fakeRiskLayerGeojsonForMapTab(), 200),
    ]);

    Livewire::test(RiskMapTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSee('Download GeoJSON');
});

it('renders the Raster Products panel honestly from the real backend raster_metadata stub, never fabricating availability', function () {
    Http::fake([
        '*/assessments/assessment-1/risk-layer' => Http::response(fakeRiskLayerForMapTab([
            'raster_metadata' => [
                'available' => false,
                'reason' => 'This platform\'s GIS dependencies (pyogrio, shapely) are vector-only (OGR/GEOS) — no rasterio/GDAL-raster binding exists.',
                'suggested_bounding_box' => [1.0, 2.0, 3.0, 4.0],
                'suggested_crs' => 'EPSG:4326',
            ],
        ]), 200),
        '*/assessments/assessment-1/risk-layer.geojson' => Http::response(fakeRiskLayerGeojsonForMapTab(), 200),
    ]);

    Livewire::test(RiskMapTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSee('Raster Products')
        ->assertSee('Raster generation is not available')
        ->assertSee('no rasterio/GDAL-raster binding exists')
        ->assertSee('1.000000')
        ->assertSee('Download raster metadata (JSON)')
        ->assertSee('There is no raster-generation job in this backend at all');
});

it('passes the real Risk Layer CRS through to MapCanvas so an unsupported CRS is never silently mis-rendered', function () {
    Http::fake([
        '*/assessments/assessment-1/risk-layer' => Http::response(fakeRiskLayerForMapTab(['crs' => 'EPSG:32737']), 200),
        '*/assessments/assessment-1/risk-layer.geojson' => Http::response(fakeRiskLayerGeojsonForMapTab(), 200),
    ]);

    Livewire::test(RiskMapTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSeeHtml('EPSG:32737');
});
