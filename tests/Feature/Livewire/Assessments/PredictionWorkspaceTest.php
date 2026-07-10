<?php

use App\Enums\RoleName;
use App\Livewire\Assessments\PredictionTab;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakePredictorVariableResponse(array $overrides = []): array
{
    return array_merge([
        'id' => 'var-1',
        'tenant_id' => 'tenant-1',
        'name' => 'Rainfall Index',
        'code' => 'rainfall_index',
        'category' => 'METEOROLOGICAL',
        'variable_role' => 'INDEPENDENT',
        'data_type' => 'CONTINUOUS',
        'unit' => 'index',
        'value_min' => 0.0,
        'value_max' => 1.0,
        'is_required_for_mlr' => true,
        'linked_dataset_id' => null,
        'is_active' => true,
        'created_by' => 'user-1',
        'created_at' => now()->toISOString(),
    ], $overrides);
}

function fakeVariableSelectionResponse(array $overrides = []): array
{
    return array_merge([
        'id' => 'selection-1',
        'tenant_id' => 'tenant-1',
        'name' => 'Wave 6 test selection',
        'hazard_type' => 'FLOOD',
        'selected_variable_ids' => ['var-1'],
        'status' => 'DRAFT',
        'created_by' => 'user-1',
        'created_at' => now()->toISOString(),
    ], $overrides);
}

function fakeSamplingCampaignForPredictionResponse(array $overrides = []): array
{
    return array_merge([
        'id' => 'campaign-1',
        'tenant_id' => 'tenant-1',
        'assessment_id' => 'assessment-1',
        'aoi_id' => 'aoi-1',
        'name' => 'Flood sampling',
        'status' => 'GENERATED',
        'strategy' => ['method' => 'SIMPLE_RANDOM', 'sample_size' => 1000, 'min_per_class' => 30, 'allocation_method' => 'PROPORTIONAL', 'random_seed' => 1, 'coordinate_system' => 'EPSG:4326', 'output_formats' => ['GEOJSON']],
        'strata' => [],
        'sample_count' => 1000,
        'created_by' => 'user-1',
        'created_at' => now()->toISOString(),
    ], $overrides);
}

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'assessment:manage', 'dataset:view', 'dataset:manage']);
});

function fakeEmptyPredictionEndpoints(): array
{
    return [
        '*/predictor-variables*' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/sampling-campaigns' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => []], 200),
    ];
}

it('shows a loading skeleton before wire:init fires', function () {
    Livewire::test(PredictionTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => null])
        ->assertSet('loaded', false);
});

it('loads real predictor variables grouped by category — never inventing any', function () {
    Http::fake(array_merge(fakeEmptyPredictionEndpoints(), [
        '*/predictor-variables*' => Http::response(['data' => [
            fakePredictorVariableResponse(['id' => 'var-1', 'name' => 'Rainfall Index', 'category' => 'METEOROLOGICAL']),
            fakePredictorVariableResponse(['id' => 'var-2', 'name' => 'Slope Index', 'category' => 'TERRAIN']),
        ]], 200),
    ]));

    $component = Livewire::test(PredictionTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => null])
        ->call('load')
        ->assertSee('Rainfall Index')
        ->assertSee('Slope Index')
        ->assertSee('Meteorological')
        ->assertSee('Terrain');

    expect(array_keys($component->instance()->variablesByCategory()))->toBe(['METEOROLOGICAL', 'TERRAIN']);
});

it('only offers sampling campaigns that have actually generated sample points', function () {
    Http::fake(array_merge(fakeEmptyPredictionEndpoints(), [
        '*/assessments/assessment-1/sampling-campaigns' => Http::response(['data' => [
            fakeSamplingCampaignForPredictionResponse(['id' => 'campaign-generated', 'status' => 'GENERATED']),
            fakeSamplingCampaignForPredictionResponse(['id' => 'campaign-draft', 'status' => 'DRAFT', 'sample_count' => 0]),
        ]], 200),
    ]));

    $component = Livewire::test(PredictionTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => null])->call('load');

    $ids = array_map(fn ($c) => $c->id, $component->instance()->generatedSamplingCampaigns());
    expect($ids)->toBe(['campaign-generated']);
});

it('toggles a variable selection checkbox on and off', function () {
    Http::fake(array_merge(fakeEmptyPredictionEndpoints(), [
        '*/predictor-variables*' => Http::response(['data' => [fakePredictorVariableResponse()]], 200),
    ]));

    Livewire::test(PredictionTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => null])
        ->call('load')
        ->call('toggleVariable', 'var-1')
        ->assertSet('selectedVariableIds', ['var-1'])
        ->call('toggleVariable', 'var-1')
        ->assertSet('selectedVariableIds', []);
});

it('requires a name and at least one variable before confirming a selection', function () {
    Http::fake(array_merge(fakeEmptyPredictionEndpoints(), [
        '*/predictor-variables*' => Http::response(['data' => [fakePredictorVariableResponse()]], 200),
    ]));

    Livewire::test(PredictionTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => null])
        ->call('load')
        ->call('createAndConfirmSelection')
        ->assertSet('selectionError', 'Name is required.');

    Livewire::test(PredictionTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => null])
        ->call('load')
        ->set('selectionName', 'My selection')
        ->call('createAndConfirmSelection')
        ->assertSet('selectionError', 'Select at least one predictor variable.');
});

it('creates then immediately confirms a real VariableSelection via the real API', function () {
    Http::fake(array_merge(fakeEmptyPredictionEndpoints(), [
        '*/predictor-variables*' => Http::response(['data' => [fakePredictorVariableResponse()]], 200),
        '*/variable-selections' => Http::response(fakeVariableSelectionResponse(['status' => 'DRAFT']), 201),
        '*/variable-selections/selection-1/actions/confirm' => Http::response(fakeVariableSelectionResponse(['status' => 'CONFIRMED']), 200),
    ]));

    Livewire::test(PredictionTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => null])
        ->call('load')
        ->set('selectionName', 'Wave 6 test selection')
        ->call('toggleVariable', 'var-1')
        ->call('createAndConfirmSelection')
        ->assertSet('currentSelection.status', \App\Enums\VariableSelectionStatus::Confirmed)
        ->assertDispatched('toast')
        ->assertSee('Confirmed');

    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/variable-selections') && $request->method() === 'POST');
    Http::assertSent(fn ($request) => str_contains($request->url(), '/variable-selections/selection-1/actions/confirm'));
});

it('surfaces the real backend error message when loading fails', function () {
    Http::fake(['*/predictor-variables*' => Http::response(['detail' => 'Something went wrong'], 500)]);

    Livewire::test(PredictionTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => null])
        ->call('load')
        ->assertSet('loadError', 'Something went wrong');
});
