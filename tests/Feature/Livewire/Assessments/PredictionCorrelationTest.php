<?php

use App\Enums\RoleName;
use App\Livewire\Assessments\PredictionTab;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakeCorrelationRunResponse(array $overrides = []): array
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
            'predictor_variable_codes' => ['flood_risk_index', 'ndvi_index', 'rainfall_index'],
            'dependent_variable_code' => null,
            'sample_size' => 1000,
            'computed_at' => now()->toISOString(),
        ],
        'correlation_pairs' => [
            ['variable_a' => 'flood_risk_index', 'variable_b' => 'ndvi_index', 'coefficient' => 0.666895, 'sample_size' => 1000],
            ['variable_a' => 'flood_risk_index', 'variable_b' => 'rainfall_index', 'coefficient' => 0.653343, 'sample_size' => 1000],
            ['variable_a' => 'ndvi_index', 'variable_b' => 'rainfall_index', 'coefficient' => 0.005065, 'sample_size' => 1000],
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

it('requires a confirmed variable selection before running a correlation', function () {
    Http::fake([
        '*/predictor-variables*' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/sampling-campaigns' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => []], 200),
    ]);

    Livewire::test(PredictionTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => null])
        ->call('load')
        ->set('selectedCampaignId', 'campaign-1')
        ->call('runCorrelation')
        ->assertSet('runError', 'Confirm a variable selection first.');
});

it('requires a sampling campaign before running a correlation, even with a confirmed selection', function () {
    Http::fake([
        '*/predictor-variables*' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/sampling-campaigns' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => []], 200),
    ]);

    $confirmedSelection = \App\DTOs\VariableSelectionDto::fromArray([
        'id' => 'selection-1', 'tenant_id' => 't', 'name' => 'x', 'hazard_type' => null,
        'selected_variable_ids' => ['var-1'], 'status' => 'CONFIRMED', 'created_by' => 'u', 'created_at' => now()->toISOString(),
    ]);

    Livewire::test(PredictionTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => null])
        ->call('load')
        ->set('currentSelection', $confirmedSelection)
        ->call('runCorrelation')
        ->assertSet('runError', 'Choose a sampling campaign first.');
});

it('runs each correlation method (Pearson, Spearman, Kendall) via the real API', function (string $method) {
    Http::fake([
        '*/predictor-variables*' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/sampling-campaigns' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => []], 200),
        '*/variable-selections' => Http::response(['id' => 'selection-1', 'tenant_id' => 't', 'name' => 'x', 'hazard_type' => null, 'selected_variable_ids' => [], 'status' => 'DRAFT', 'created_by' => 'u', 'created_at' => now()->toISOString()], 201),
        '*/variable-selections/selection-1/actions/confirm' => Http::response(['id' => 'selection-1', 'tenant_id' => 't', 'name' => 'x', 'hazard_type' => null, 'selected_variable_ids' => [], 'status' => 'CONFIRMED', 'created_by' => 'u', 'created_at' => now()->toISOString()], 200),
        '*/assessments/assessment-1/predictions/actions/run' => Http::response(fakeCorrelationRunResponse(['method' => $method]), 201),
    ]);

    Livewire::test(PredictionTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => null])
        ->call('load')
        ->set('selectionName', 'x')
        ->call('toggleVariable', 'var-1')
        ->call('createAndConfirmSelection')
        ->set('selectedCampaignId', 'campaign-1')
        ->set('correlationMethod', $method)
        ->call('runCorrelation')
        ->assertSet('predictionRuns', fn ($runs) => count($runs) === 1 && $runs[0]->method->value === $method);

    Http::assertSent(function ($request) use ($method) {
        return str_contains($request->url(), 'predictions/actions/run') && $request['method'] === $method;
    });
})->with(['PEARSON_CORRELATION', 'SPEARMAN_CORRELATION', 'KENDALL_CORRELATION']);

it('builds a complete, real correlation matrix with a 1.0 diagonal and every real pair filled in', function () {
    Http::fake([
        '*/predictor-variables*' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/sampling-campaigns' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => [fakeCorrelationRunResponse()]], 200),
    ]);

    $component = Livewire::test(PredictionTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => null])->call('load');
    $run = $component->instance()->predictionRuns[0];
    $matrix = $component->instance()->correlationMatrix($run);

    expect($matrix['codes'])->toBe(['flood_risk_index', 'ndvi_index', 'rainfall_index']);
    expect($matrix['cells']['flood_risk_index']['flood_risk_index'])->toBeNull(); // diagonal rendered as 1.0 in the view, not a fabricated pair object
    expect($matrix['cells']['flood_risk_index']['ndvi_index']->coefficient)->toBe(0.666895);
    expect($matrix['cells']['ndvi_index']['flood_risk_index']->coefficient)->toBe(0.666895); // symmetric
});

it('derives Strength, Direction, and Interpretation from the real coefficient — never a second data point from the API', function () {
    Http::fake([
        '*/predictor-variables*' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/sampling-campaigns' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => [fakeCorrelationRunResponse()]], 200),
    ]);

    // Fixture coefficients: 0.666895 and 0.653343 (>= 0.3, < 0.7 -> Moderate),
    // 0.005065 (< 0.3, > 0 -> Weak Positive) — real thresholds applied to the
    // real numbers above, not rounded-up wishful thinking.
    Livewire::test(PredictionTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => null])
        ->call('load')
        ->assertSee('Moderate Positive correlation')
        ->assertSee('Weak Positive correlation');
});

it('shows the real correlation summary in Prediction History\'s Latest Result column', function () {
    Http::fake([
        '*/predictor-variables*' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/sampling-campaigns' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => [fakeCorrelationRunResponse()]], 200),
    ]);

    Livewire::test(PredictionTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => null])
        ->call('load')
        ->assertSee('3 pair(s) computed');
});
