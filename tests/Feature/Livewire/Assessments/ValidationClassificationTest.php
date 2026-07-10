<?php

use App\Enums\RoleName;
use App\Livewire\Assessments\ValidationTab;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakeClassificationValidationRunResponse(array $overrides = []): array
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
            'roc_points' => [
                ['fpr' => 0.0, 'tpr' => 0.333333, 'threshold' => 0.92],
            ],
        ],
        'regression_metrics' => null,
        'model_metadata' => null,
    ], $overrides);
}

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'assessment:manage', 'validation:view', 'validation:manage']);
});

it('runs classification validation via the real API and shows Accuracy, Precision, Recall, F1', function () {
    // Http::fake matches first-registered-wins for overlapping patterns —
    // the specific /actions/run stub must be registered before the
    // broader /validations* catch-all, or the catch-all shadows it.
    Http::fake([
        '*/assessments/assessment-1/validations/actions/run' => Http::response(fakeClassificationValidationRunResponse(), 201),
        '*/assessments/assessment-1/validations*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
        '*/assessments/assessment-1/stage-results' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => []], 200),
    ]);

    Livewire::test(ValidationTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->set('classificationSubjectId', 'stage-result-1')
        ->call('runClassification')
        ->assertDispatched('toast')
        ->assertSee('0.7143') // accuracy
        ->assertSee('0.6667') // precision/recall/f1 (same value)
        ->assertSee('PASS');

    Http::assertSent(function ($request) {
        return str_contains($request->url(), 'validations/actions/run')
            && $request['subject_id'] === 'stage-result-1'
            && $request['subject_type'] === 'STAGE_RESULT';
    });
});

it('displays the real Confusion Matrix returned by the API', function () {
    Http::fake([
        '*/assessments/assessment-1/validations*' => Http::response(['data' => [fakeClassificationValidationRunResponse()], 'next_cursor' => null, 'has_more' => false], 200),
        '*/assessments/assessment-1/stage-results' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => []], 200),
    ]);

    Livewire::test(ValidationTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSee('NEGATIVE')
        ->assertSee('POSITIVE')
        ->assertSee('Confusion matrix')
        ->assertSee('Sample size: 7');
});

it('surfaces a real FAILED classification run with its honest error, not an HTTP exception', function () {
    Http::fake([
        '*/assessments/assessment-1/validations/actions/run' => Http::response(fakeClassificationValidationRunResponse([
            'status' => 'FAILED',
            'verdict' => null,
            'error' => 'Something went wrong resolving the validation subject',
            'metrics' => null,
        ]), 201),
        '*/assessments/assessment-1/validations*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
        '*/assessments/assessment-1/stage-results' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => []], 200),
    ]);

    Livewire::test(ValidationTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->set('classificationSubjectId', 'stage-result-1')
        ->call('runClassification')
        ->assertDispatched('toast')
        ->assertSet('validationRuns', fn ($runs) => $runs[0]->status->value === 'FAILED')
        ->assertSee('Something went wrong resolving the validation subject');
});

it('shows the honest gap note that Threshold, Reason, and Validation Version are not exposed by the API', function () {
    Http::fake([
        '*/assessments/assessment-1/validations*' => Http::response(['data' => [fakeClassificationValidationRunResponse()], 'next_cursor' => null, 'has_more' => false], 200),
        '*/assessments/assessment-1/stage-results' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/predictions' => Http::response(['data' => []], 200),
    ]);

    Livewire::test(ValidationTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSee('Threshold, Reason, and Validation Version are not available');
});
