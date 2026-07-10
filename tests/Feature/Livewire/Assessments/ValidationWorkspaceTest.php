<?php

use App\Enums\RoleName;
use App\Livewire\Assessments\ValidationTab;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakeStageResultForValidation(array $overrides = []): array
{
    return array_merge([
        'id' => 'stage-result-1',
        'tenant_id' => 'tenant-1',
        'assessment_id' => 'assessment-1',
        'hazard_type' => 'FLOOD',
        'stage_type' => 'RISK',
        'version' => 1,
        'status' => 'COMPLETE',
        'confidence_tier' => 'LOW',
        'error' => null,
        'issued_by' => 'system:workflow-engine',
        'created_at' => now()->toISOString(),
        'strategy_version' => 'firas-2.0',
        'formula_version' => 'fri-multiplicative-v2',
        'indicators' => [
            ['code' => 'flood_risk_index', 'value' => 0.1101, 'unit' => 'index', 'sub_index' => null],
        ],
    ], $overrides);
}

function fakePredictionRunForValidation(array $overrides = []): array
{
    return array_merge([
        'id' => 'prediction-run-1',
        'tenant_id' => 'tenant-1',
        'assessment_id' => 'assessment-1',
        'variable_selection_id' => 'selection-1',
        'sampling_campaign_id' => 'campaign-1',
        'method' => 'MULTIPLE_LINEAR_REGRESSION',
        'version' => 1,
        'status' => 'COMPLETED',
        'error' => null,
        'issued_by' => 'user-1',
        'created_at' => now()->toISOString(),
        'model_metadata' => [
            'model_type' => 'MULTIPLE_LINEAR_REGRESSION',
            'formula_version' => 'mlr-ols-v1',
            'predictor_variable_codes' => ['rainfall_index', 'ndvi_index'],
            'dependent_variable_code' => 'flood_risk_index',
            'sample_size' => 1000,
            'computed_at' => now()->toISOString(),
        ],
        'correlation_pairs' => null,
        'intercept' => -0.000754,
        'variables' => [
            ['code' => 'rainfall_index', 'coefficient' => 0.492214, 'standardized_coefficient' => 0.641214, 'standard_error' => 0.008624, 't_statistic' => 57.0724, 'p_value' => 0.0],
        ],
        'r_squared' => 0.874193,
        'adjusted_r_squared' => 0.87394,
        'rmse' => 0.077444,
        'mae' => 0.061782,
    ], $overrides);
}

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'assessment:manage', 'validation:view', 'validation:manage']);
});

function fakeEmptyValidationEndpoints(): array
{
    return [
        '*/assessments/assessment-1/validations*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
        '*/assessments/assessment-1/stage-results' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => []], 200),
    ];
}

it('shows a loading skeleton before wire:init fires', function () {
    Livewire::test(ValidationTab::class, ['assessmentId' => 'assessment-1'])
        ->assertSet('loaded', false);
});

it('loads real stage results and prediction runs to offer as validation subjects', function () {
    Http::fake(array_merge(fakeEmptyValidationEndpoints(), [
        '*/assessments/assessment-1/stage-results' => Http::response(['data' => [fakeStageResultForValidation()]], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => [fakePredictionRunForValidation()]], 200),
    ]));

    Livewire::test(ValidationTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSee('Risk')
        ->assertSee('R² 0.8742');
});

it('only offers COMPLETED Multiple Linear Regression runs as regression validation subjects', function () {
    Http::fake(array_merge(fakeEmptyValidationEndpoints(), [
        '*/assessments/assessment-1/predictions' => Http::response(['data' => [
            fakePredictionRunForValidation(['id' => 'mlr-completed', 'method' => 'MULTIPLE_LINEAR_REGRESSION', 'status' => 'COMPLETED']),
            fakePredictionRunForValidation(['id' => 'mlr-failed', 'method' => 'MULTIPLE_LINEAR_REGRESSION', 'status' => 'FAILED', 'r_squared' => null, 'adjusted_r_squared' => null, 'rmse' => null, 'mae' => null, 'intercept' => null, 'variables' => null, 'model_metadata' => null]),
            fakePredictionRunForValidation(['id' => 'correlation-run', 'method' => 'PEARSON_CORRELATION', 'r_squared' => null, 'adjusted_r_squared' => null, 'rmse' => null, 'mae' => null, 'intercept' => null, 'variables' => null, 'model_metadata' => null, 'correlation_pairs' => []]),
        ]], 200),
    ]));

    $component = Livewire::test(ValidationTab::class, ['assessmentId' => 'assessment-1'])->call('load');

    $ids = array_map(fn ($r) => $r->id, $component->instance()->completedMlrRuns());
    expect($ids)->toBe(['mlr-completed']);
});

it('requires choosing a stage result before running classification validation', function () {
    Http::fake(fakeEmptyValidationEndpoints());

    Livewire::test(ValidationTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->call('runClassification')
        ->assertSet('runError', 'Choose a stage result to reference first.');
});

it('requires choosing a completed MLR run before running regression validation', function () {
    Http::fake(fakeEmptyValidationEndpoints());

    Livewire::test(ValidationTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->call('runRegression')
        ->assertSet('runError', 'Choose a completed MLR prediction run first.');
});

it('surfaces the real backend error message when loading fails', function () {
    Http::fake(['*/assessments/assessment-1/validations*' => Http::response(['detail' => 'Something went wrong'], 500)]);

    Livewire::test(ValidationTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSet('loadError', 'Something went wrong');
});

it('hides the Run Validation actions from a role without validation:manage', function () {
    actingAsGeoRisk(RoleName::Viewer, ['assessment:view', 'validation:view']);

    Http::fake(array_merge(fakeEmptyValidationEndpoints(), [
        '*/assessments/assessment-1/stage-results' => Http::response(['data' => [fakeStageResultForValidation()]], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => [fakePredictionRunForValidation()]], 200),
    ]));

    Livewire::test(ValidationTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertDontSee('Run classification')
        ->assertDontSee('Run regression validation');
});
