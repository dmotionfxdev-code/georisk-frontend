<?php

use App\Enums\RoleName;
use App\Livewire\Assessments\ValidationTab;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakeRegressionValidationRunResponse(array $overrides = []): array
{
    return array_merge([
        'id' => 'validation-run-2',
        'tenant_id' => 'tenant-1',
        'assessment_id' => 'assessment-1',
        'subject_id' => 'prediction-run-1',
        'subject_type' => 'PREDICTION',
        'mode' => 'REGRESSION',
        'status' => 'COMPLETED',
        'verdict' => 'PASS',
        'error' => null,
        'issued_by' => 'user-1',
        'created_at' => now()->toISOString(),
        'metrics' => null,
        'regression_metrics' => [
            'sample_size' => 1000,
            'rmse' => 0.077444,
            'mae' => 0.061782,
            'mse' => 0.006016,
            'r_squared' => 0.874193,
            'adjusted_r_squared' => 0.87394,
        ],
        'model_metadata' => [
            'prediction_run_id' => 'prediction-run-1',
            'method' => 'MULTIPLE_LINEAR_REGRESSION',
            'formula_version' => 'mlr-ols-v1',
            'predictor_variable_codes' => ['rainfall_index', 'ndvi_index'],
            'dependent_variable_code' => 'flood_risk_index',
            'sample_size' => 1000,
            'computed_at' => now()->toISOString(),
        ],
    ], $overrides);
}

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'assessment:manage', 'validation:view', 'validation:manage']);
});

it('runs regression validation via the real API and shows RMSE, MAE, MSE, R², Adjusted R²', function () {
    Http::fake([
        '*/assessments/assessment-1/validations/actions/run-regression' => Http::response(fakeRegressionValidationRunResponse(), 201),
        '*/assessments/assessment-1/validations*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
        '*/assessments/assessment-1/stage-results' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => []], 200),
    ]);

    Livewire::test(ValidationTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->set('selectedPredictionRunId', 'prediction-run-1')
        ->call('runRegression')
        ->assertDispatched('toast')
        ->assertSee('0.0774') // rmse
        ->assertSee('0.0618') // mae
        ->assertSee('0.0060') // mse
        ->assertSee('0.8742') // r_squared
        ->assertSee('0.8739') // adjusted_r_squared
        ->assertSee('PASS');

    Http::assertSent(fn ($request) => str_contains($request->url(), 'validations/actions/run-regression') && $request['subject_id'] === 'prediction-run-1');
});

it('shows the real Model Metadata, Formula Version, and Prediction Reference from the Prediction integration', function () {
    Http::fake([
        '*/assessments/assessment-1/validations*' => Http::response(['data' => [fakeRegressionValidationRunResponse()], 'next_cursor' => null, 'has_more' => false], 200),
        '*/assessments/assessment-1/stage-results' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => []], 200),
    ]);

    Livewire::test(ValidationTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSee('mlr-ols-v1')
        ->assertSee('prediction-run-1')
        ->assertSee('flood_risk_index')
        ->assertSee('rainfall_index, ndvi_index');
});

it('surfaces a real FAILED regression validation (e.g. a non-existent PredictionRun) with its honest error', function () {
    Http::fake([
        '*/assessments/assessment-1/validations/actions/run-regression' => Http::response(fakeRegressionValidationRunResponse([
            'status' => 'FAILED',
            'verdict' => null,
            'error' => 'PredictionRun 00000000-0000-0000-0000-000000000000 not found',
            'regression_metrics' => null,
            'model_metadata' => null,
        ]), 201),
        '*/assessments/assessment-1/validations*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
        '*/assessments/assessment-1/stage-results' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => []], 200),
    ]);

    Livewire::test(ValidationTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->set('selectedPredictionRunId', '00000000-0000-0000-0000-000000000000')
        ->call('runRegression')
        ->assertDispatched('toast')
        ->assertSet('validationRuns', fn ($runs) => $runs[0]->status->value === 'FAILED')
        ->assertSee('PredictionRun 00000000-0000-0000-0000-000000000000 not found');
});
