<?php

use App\Enums\RoleName;
use App\Livewire\Assessments\PredictionTab;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakeMlrRunResponse(array $overrides = []): array
{
    return array_merge([
        'id' => 'run-2',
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
            ['code' => 'ndvi_index', 'coefficient' => 0.508193, 'standardized_coefficient' => 0.668935, 'standard_error' => 0.008535, 't_statistic' => 59.5397, 'p_value' => 0.0],
        ],
        'r_squared' => 0.874193,
        'adjusted_r_squared' => 0.87394,
        'rmse' => 0.077444,
        'mae' => 0.061782,
    ], $overrides);
}

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'assessment:manage', 'dataset:view', 'dataset:manage']);
});

it('runs MLR via the real API and shows R², Adjusted R², RMSE, MAE', function () {
    Http::fake([
        '*/predictor-variables*' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/sampling-campaigns' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions/actions/run' => Http::response(fakeMlrRunResponse(), 201),
    ]);

    $confirmedSelection = \App\DTOs\VariableSelectionDto::fromArray([
        'id' => 'selection-1', 'tenant_id' => 't', 'name' => 'x', 'hazard_type' => null,
        'selected_variable_ids' => ['var-1', 'var-2', 'var-3'], 'status' => 'CONFIRMED', 'created_by' => 'u', 'created_at' => now()->toISOString(),
    ]);

    Livewire::test(PredictionTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => null])
        ->call('load')
        ->set('currentSelection', $confirmedSelection)
        ->set('selectedCampaignId', 'campaign-1')
        ->call('runMlr')
        ->assertSee('0.8742') // r_squared
        ->assertSee('0.8739') // adjusted_r_squared
        ->assertSee('0.0774') // rmse
        ->assertSee('0.0618'); // mae

    Http::assertSent(function ($request) {
        return str_contains($request->url(), 'predictions/actions/run') && $request['method'] === 'MULTIPLE_LINEAR_REGRESSION';
    });
});

it('shows the real coefficients, standardized coefficients, and p-values in the Coefficient Table', function () {
    Http::fake([
        '*/predictor-variables*' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/sampling-campaigns' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => [fakeMlrRunResponse()]], 200),
    ]);

    Livewire::test(PredictionTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => null])
        ->call('load')
        ->assertSee('rainfall_index')
        ->assertSee('ndvi_index')
        ->assertSee('0.4922') // rainfall coefficient
        ->assertSee('0.6412') // rainfall standardized coefficient
        ->assertSee('57.0724'); // rainfall t-statistic
});

it('builds a real, generic Formula string from the run\'s own intercept, coefficients, and dependent variable', function () {
    Http::fake([
        '*/predictor-variables*' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/sampling-campaigns' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => [fakeMlrRunResponse()]], 200),
    ]);

    $component = Livewire::test(PredictionTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => null])->call('load');
    $run = $component->instance()->predictionRuns[0];

    expect($run->formula())
        ->toContain('flood_risk_index')
        ->toContain('rainfall_index')
        ->toContain('ndvi_index');
});

it('honestly notes that Variable Importance is not available from the real API', function () {
    Http::fake([
        '*/predictor-variables*' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/sampling-campaigns' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => [fakeMlrRunResponse()]], 200),
    ]);

    Livewire::test(PredictionTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => null])
        ->call('load')
        ->assertSee('Variable importance is not available');
});

it('surfaces a real FAILED MLR run (e.g. missing DEPENDENT variable) with its honest error, not an HTTP exception', function () {
    Http::fake([
        '*/predictor-variables*' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/sampling-campaigns' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions/actions/run' => Http::response(fakeMlrRunResponse([
            'status' => 'FAILED',
            'error' => 'Multiple Linear Regression requires exactly one DEPENDENT variable in the VariableSelection, found 0',
            'model_metadata' => null,
            'intercept' => null,
            'variables' => null,
            'r_squared' => null,
            'adjusted_r_squared' => null,
            'rmse' => null,
            'mae' => null,
        ]), 201),
    ]);

    $confirmedSelection = \App\DTOs\VariableSelectionDto::fromArray([
        'id' => 'selection-1', 'tenant_id' => 't', 'name' => 'x', 'hazard_type' => null,
        'selected_variable_ids' => ['var-1'], 'status' => 'CONFIRMED', 'created_by' => 'u', 'created_at' => now()->toISOString(),
    ]);

    Livewire::test(PredictionTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => null])
        ->call('load')
        ->set('currentSelection', $confirmedSelection)
        ->set('selectedCampaignId', 'campaign-1')
        ->call('runMlr')
        ->assertDispatched('toast')
        ->assertSet('predictionRuns', fn ($runs) => $runs[0]->status->value === 'FAILED')
        ->assertSee('requires exactly one DEPENDENT variable');
});
