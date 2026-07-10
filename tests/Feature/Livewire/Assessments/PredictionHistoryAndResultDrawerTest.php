<?php

use App\Enums\RoleName;
use App\Livewire\Assessments\PredictionTab;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakeHistoryRunResponse(array $overrides = []): array
{
    return array_merge([
        'id' => 'run-1',
        'tenant_id' => 'tenant-1',
        'assessment_id' => 'assessment-1',
        'variable_selection_id' => 'selection-1',
        'sampling_campaign_id' => 'campaign-1',
        'method' => 'PEARSON_CORRELATION',
        'version' => 1,
        'status' => 'COMPLETED',
        'error' => null,
        'issued_by' => 'user-1',
        'created_at' => now()->toISOString(),
        'model_metadata' => [
            'model_type' => 'PEARSON_CORRELATION',
            'formula_version' => 'pearson-v1',
            'predictor_variable_codes' => ['a', 'b'],
            'dependent_variable_code' => null,
            'sample_size' => 500,
            'computed_at' => now()->toISOString(),
        ],
        'correlation_pairs' => [
            ['variable_a' => 'a', 'variable_b' => 'b', 'coefficient' => 0.5, 'sample_size' => 500],
        ],
        'intercept' => null,
        'variables' => null,
        'r_squared' => null,
        'adjusted_r_squared' => null,
        'rmse' => null,
        'mae' => null,
    ], $overrides);
}

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'assessment:manage', 'dataset:view', 'dataset:manage']);
});

it('shows Previous Prediction Runs with real Status, Model Type, Created Date, and Latest Result', function () {
    Http::fake([
        '*/predictor-variables*' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/sampling-campaigns' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => [
            fakeHistoryRunResponse(['id' => 'run-1', 'method' => 'PEARSON_CORRELATION', 'version' => 1]),
            fakeHistoryRunResponse(['id' => 'run-2', 'method' => 'MULTIPLE_LINEAR_REGRESSION', 'version' => 1, 'correlation_pairs' => null, 'intercept' => 0.1, 'variables' => [], 'r_squared' => 0.5, 'adjusted_r_squared' => 0.49, 'rmse' => 0.2, 'mae' => 0.1, 'model_metadata' => ['model_type' => 'MULTIPLE_LINEAR_REGRESSION', 'formula_version' => 'mlr-ols-v1', 'predictor_variable_codes' => ['a'], 'dependent_variable_code' => 'b', 'sample_size' => 500, 'computed_at' => now()->toISOString()]]),
        ]], 200),
    ]);

    Livewire::test(PredictionTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => null])
        ->call('load')
        ->assertSee('Completed')
        ->assertSee('Pearson correlation')
        ->assertSee('Multiple linear regression')
        ->assertSee('1 pair(s) computed')
        ->assertSee('R² = 0.5000');
});

it('shows an empty state when no prediction runs exist yet', function () {
    Http::fake([
        '*/predictor-variables*' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/sampling-campaigns' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => []], 200),
    ]);

    Livewire::test(PredictionTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => null])
        ->call('load')
        ->assertSee('No prediction runs yet');
});

it('shows real Model Metadata, Formula Version, Variable Selection, and Metrics in the Result Details drawer', function () {
    Http::fake([
        '*/predictor-variables*' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/sampling-campaigns' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => [fakeHistoryRunResponse()]], 200),
    ]);

    Livewire::test(PredictionTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => null])
        ->call('load')
        ->assertSee('pearson-v1')
        ->assertSee('Predictors:')
        ->assertSee('500'); // sample size
});

it('surfaces a FAILED run\'s real error inside the Result Details drawer', function () {
    Http::fake([
        '*/predictor-variables*' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/sampling-campaigns' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => [
            fakeHistoryRunResponse([
                'status' => 'FAILED',
                'error' => 'SamplingCampaign campaign-1 has no generated sample points',
                'model_metadata' => null,
                'correlation_pairs' => null,
            ]),
        ]], 200),
    ]);

    Livewire::test(PredictionTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => null])
        ->call('load')
        ->assertSee('SamplingCampaign campaign-1 has no generated sample points');
});
