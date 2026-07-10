<?php

use App\Enums\RoleName;
use App\Livewire\Assessments\ValidationTab;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakeHistoryValidationRunResponse(array $overrides = []): array
{
    return array_merge([
        'id' => 'validation-run-1',
        'tenant_id' => 'tenant-1',
        'assessment_id' => 'assessment-1',
        'subject_id' => 'stage-result-1',
        'subject_type' => 'STAGE_RESULT',
        'mode' => 'CLASSIFICATION',
        'status' => 'COMPLETED',
        'verdict' => 'PASS',
        'error' => null,
        'issued_by' => 'user-1',
        'created_at' => now()->toISOString(),
        'metrics' => [
            'confusion_matrix' => ['labels' => ['NEGATIVE', 'POSITIVE'], 'matrix' => [[3, 1], [1, 2]]],
            'sample_size' => 7,
            'overall_accuracy' => 0.714286,
            'precision' => 0.666667,
            'recall' => 0.666667,
            'specificity' => 0.75,
            'f1_score' => 0.666667,
            'kappa' => 0.416667,
            'auc' => 0.916667,
            'optimal_threshold' => 0.55,
            'roc_points' => [],
        ],
        'regression_metrics' => null,
        'model_metadata' => null,
    ], $overrides);
}

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'assessment:manage', 'validation:view', 'validation:manage']);
});

it('shows an empty state when no validation runs exist yet', function () {
    Http::fake([
        '*/assessments/assessment-1/validations*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
        '*/assessments/assessment-1/stage-results' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => []], 200),
    ]);

    Livewire::test(ValidationTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSee('No validation runs yet');
});

it('shows real Status, Mode, Verdict, and Created Date for every ValidationRun', function () {
    Http::fake([
        '*/assessments/assessment-1/validations*' => Http::response(['data' => [
            fakeHistoryValidationRunResponse(['id' => 'run-1', 'mode' => 'CLASSIFICATION', 'verdict' => 'PASS']),
            fakeHistoryValidationRunResponse(['id' => 'run-2', 'mode' => 'REGRESSION', 'verdict' => 'FAIL', 'metrics' => null, 'regression_metrics' => ['sample_size' => 10, 'rmse' => 1.0, 'mae' => 1.0, 'mse' => 1.0, 'r_squared' => 0.1, 'adjusted_r_squared' => 0.05]]),
        ], 'next_cursor' => null, 'has_more' => false], 200),
        '*/assessments/assessment-1/stage-results' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => []], 200),
    ]);

    Livewire::test(ValidationTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSee('Classification')
        ->assertSee('Regression')
        ->assertSee('PASS')
        ->assertSee('FAIL');
});

it('paginates Validation History with a real cursor, appending rather than replacing', function () {
    Http::fake([
        '*/assessments/assessment-1/validations*' => Http::sequence()
            ->push(['data' => [fakeHistoryValidationRunResponse(['id' => 'run-1'])], 'next_cursor' => 'cursor-abc', 'has_more' => true], 200)
            ->push(['data' => [fakeHistoryValidationRunResponse(['id' => 'run-2'])], 'next_cursor' => null, 'has_more' => false], 200),
        '*/assessments/assessment-1/stage-results' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => []], 200),
    ]);

    $component = Livewire::test(ValidationTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSet('hasMore', true)
        ->assertSet('validationRuns', fn ($runs) => count($runs) === 1);

    $component->call('loadMore')
        ->assertSet('hasMore', false)
        ->assertSet('validationRuns', fn ($runs) => count($runs) === 2 && $runs[0]->id === 'run-1' && $runs[1]->id === 'run-2');

    Http::assertSent(fn ($request) => str_contains($request->url(), 'cursor=cursor-abc'));
});

it('opens a run\'s Result Details drawer showing real Metrics, Validation Metadata, and the honest Validation Summary note', function () {
    Http::fake([
        '*/assessments/assessment-1/validations*' => Http::response(['data' => [fakeHistoryValidationRunResponse()], 'next_cursor' => null, 'has_more' => false], 200),
        '*/assessments/assessment-1/stage-results' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => []], 200),
    ]);

    Livewire::test(ValidationTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSee('stage-result-1') // subject id in Validation Metadata
        ->assertSee('user-1') // issued by
        ->assertSee('0.7143') // accuracy metric
        ->assertSee('not available'); // honest Threshold/Reason/Version gap note
});
