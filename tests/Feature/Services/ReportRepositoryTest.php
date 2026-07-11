<?php

use App\Enums\RoleName;
use App\Repositories\ReportRepository;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'assessment:manage']);
});

function fakeReport(array $overrides = []): array
{
    return array_merge([
        'id' => 'report-1',
        'tenant_id' => 'tenant-1',
        'assessment_id' => 'assessment-1',
        'version' => 1,
        'status' => 'DRAFT',
        'generated_at' => now()->toISOString(),
        'issued_by' => 'user-1',
        'error' => null,
        'finalized_by' => null,
        'finalized_at' => null,
        'strategy_version' => 'firas-2.0',
        'formula_versions' => [
            ['stage_type' => 'RISK', 'formula_version' => 'fri-multiplicative-v2'],
        ],
        'assessment_summary' => [
            'assessment_id' => 'assessment-1',
            'name' => 'Rufiji Basin — Q3 Flood Watch',
            'hazard_type' => 'FLOOD',
            'status' => 'VALIDATED',
            'created_at' => now()->toISOString(),
            'aoi_name' => 'Rufiji AOI',
            'aoi_version' => 1,
            'aoi_area_m2' => 122_720_000.0,
            'sampling_campaign_name' => 'W9 sampling',
            'sample_count' => 1000,
        ],
        'risk_summary' => [
            'hazard_type' => 'FLOOD',
            'stages' => [
                [
                    'stage_type' => 'RISK',
                    'status' => 'COMPLETE',
                    'confidence_tier' => 'LOW',
                    'indicators' => ['flood_risk_index' => 0.1143],
                    'computed_at' => now()->toISOString(),
                ],
            ],
        ],
        'predictor_summary' => [
            [
                'prediction_run_id' => 'run-1',
                'method' => 'MULTIPLE_LINEAR_REGRESSION',
                'formula_version' => 'mlr-ols-v1',
                'sample_size' => 44,
                'predictor_variable_codes' => ['rainfall_index'],
                'dependent_variable_code' => 'flood_risk_index',
                'correlation_pairs' => [],
                'regression' => [
                    'intercept' => 0.0533,
                    'coefficients' => ['rainfall_index' => 0.0947],
                    'r_squared' => 0.112,
                    'adjusted_r_squared' => 0.0909,
                    'rmse' => 0.0195,
                    'mae' => 0.0106,
                ],
            ],
        ],
        'dataset_provenance' => [],
        'validation_summary' => [
            'validation_run_id' => 'validation-1',
            'subject_type' => 'PREDICTION',
            'verdict' => 'FAIL',
            'sample_size' => 44,
            'mode' => 'REGRESSION',
            'overall_accuracy' => null,
            'precision' => null,
            'recall' => null,
            'f1_score' => null,
            'kappa' => null,
            'auc' => null,
            'rmse' => 0.0195,
            'mae' => 0.0106,
            'mse' => 0.0004,
            'r_squared' => 0.112,
            'adjusted_r_squared' => 0.0909,
            'computed_at' => now()->toISOString(),
        ],
    ], $overrides);
}

it('maps GET /assessments/{id}/reports into real, typed DTOs', function () {
    Http::fake([
        '*/assessments/assessment-1/reports' => Http::response(['data' => [fakeReport()]], 200),
    ]);

    $reports = app(ReportRepository::class)->list('assessment-1');

    expect($reports)->toHaveCount(1)
        ->and($reports[0]->version)->toBe(1)
        ->and($reports[0]->assessmentSummary->name)->toBe('Rufiji Basin — Q3 Flood Watch')
        ->and($reports[0]->riskSummary->stages[0]->indicators['flood_risk_index'])->toBe(0.1143)
        ->and($reports[0]->predictorSummary[0]->regression->rSquared)->toBe(0.112)
        ->and($reports[0]->validationSummary->verdict)->toBe('FAIL');
});

it('returns null (not an error) when no report has been generated yet', function () {
    Http::fake([
        '*/assessments/assessment-1/reports/latest' => Http::response(['detail' => 'No report found'], 404),
    ]);

    expect(app(ReportRepository::class)->latest('assessment-1'))->toBeNull();
});

it('fetches a specific report version by id', function () {
    Http::fake([
        '*/assessments/assessment-1/reports/report-1' => Http::response(fakeReport(), 200),
    ]);

    $report = app(ReportRepository::class)->get('assessment-1', 'report-1');

    expect($report->id)->toBe('report-1');
});

it('returns null when a specific report id does not exist', function () {
    Http::fake([
        '*/assessments/assessment-1/reports/missing' => Http::response(['detail' => 'Not found'], 404),
    ]);

    expect(app(ReportRepository::class)->get('assessment-1', 'missing'))->toBeNull();
});

it('generates a new report via POST .../reports/actions/generate', function () {
    Http::fake([
        '*/assessments/assessment-1/reports/actions/generate' => Http::response(fakeReport(['version' => 2]), 201),
    ]);

    $report = app(ReportRepository::class)->generate('assessment-1');

    expect($report->version)->toBe(2);
    Http::assertSent(fn ($request) => $request->method() === 'POST' && str_contains($request->url(), '/reports/actions/generate'));
});

it('finalizes a report via POST .../reports/{id}/actions/finalize', function () {
    Http::fake([
        '*/assessments/assessment-1/reports/report-1/actions/finalize' => Http::response(fakeReport(['status' => 'FINALIZED', 'finalized_by' => 'user-1', 'finalized_at' => now()->toISOString()]), 200),
    ]);

    $report = app(ReportRepository::class)->finalize('assessment-1', 'report-1');

    expect($report->status->value)->toBe('FINALIZED')
        ->and($report->finalizedBy)->toBe('user-1');
});

it('lists every report across the tenant via GET /dashboard/reports', function () {
    Http::fake([
        '*/dashboard/reports' => Http::response(['data' => [fakeReport(), fakeReport(['id' => 'report-2', 'assessment_id' => 'assessment-2'])]], 200),
    ]);

    $reports = app(ReportRepository::class)->listForTenant();

    expect($reports)->toHaveCount(2);
});
