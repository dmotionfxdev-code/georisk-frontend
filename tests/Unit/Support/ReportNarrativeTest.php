<?php

use App\DTOs\ReportDto;
use App\DTOs\RiskLayerDto;
use App\Support\ReportNarrative;

function reportDtoWithSections(array $overrides = []): ReportDto
{
    return ReportDto::fromArray(array_merge([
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
        'strategy_version' => null,
        'formula_versions' => [],
        'assessment_summary' => null,
        'risk_summary' => null,
        'predictor_summary' => [],
        'dataset_provenance' => [],
        'validation_summary' => null,
    ], $overrides));
}

function riskLayerDtoForNarrative(): RiskLayerDto
{
    return RiskLayerDto::fromArray([
        'id' => 'risk-layer-1',
        'assessment_id' => 'assessment-1',
        'hazard_type' => 'FLOOD',
        'stage_type' => 'RISK',
        'stage_result_id' => 'stage-result-1',
        'dataset_id' => 'dataset-1',
        'version' => 1,
        'geometry_type' => 'Polygon',
        'feature_count' => 2,
        'bounding_box' => [38.85, -8.05, 38.95, -7.95],
        'crs' => 'EPSG:4326',
        'risk_index' => 0.1143,
        'risk_level' => 'LOW',
        'classification' => 'Low Risk',
        'formula_version' => 'fri-multiplicative-v2',
        'generated_at' => now()->toISOString(),
        'raster_metadata' => [
            'available' => false,
            'reason' => 'vector only',
            'suggested_bounding_box' => [38.85, -8.05, 38.95, -7.95],
            'suggested_crs' => 'EPSG:4326',
        ],
    ]);
}

it('always returns the exact honest sentence for recommendations, never anything else', function () {
    expect(ReportNarrative::recommendations())->toBe('No automated recommendations available.');
});

it('states real risk index/level/classification from the RiskLayerDto, never a fabricated figure', function () {
    $findings = ReportNarrative::keyFindings(reportDtoWithSections(), riskLayerDtoForNarrative());

    expect(implode(' ', $findings))->toContain('0.1143')
        ->toContain('LOW')
        ->toContain('Low Risk')
        ->toContain('fri-multiplicative-v2');
});

it('states real MLR regression figures when present', function () {
    $report = reportDtoWithSections([
        'predictor_summary' => [[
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
        ]],
    ]);

    $findings = ReportNarrative::keyFindings($report, null);

    expect(implode(' ', $findings))->toContain('0.1120')->toContain('0.0195');
});

it('states the real validation verdict honestly, including a FAIL, never softening it', function () {
    $report = reportDtoWithSections([
        'validation_summary' => [
            'validation_run_id' => 'v-1', 'subject_type' => 'PREDICTION', 'verdict' => 'FAIL',
            'sample_size' => 44, 'mode' => 'REGRESSION', 'overall_accuracy' => null, 'precision' => null,
            'recall' => null, 'f1_score' => null, 'kappa' => null, 'auc' => null, 'rmse' => 0.0195,
            'mae' => 0.0106, 'mse' => 0.0004, 'r_squared' => 0.112, 'adjusted_r_squared' => 0.0909,
            'computed_at' => now()->toISOString(),
        ],
    ]);

    $findings = ReportNarrative::keyFindings($report, null);

    expect(implode(' ', $findings))->toContain('FAIL');
});

it('honestly reports nothing was available when every section is empty', function () {
    $findings = ReportNarrative::keyFindings(reportDtoWithSections(), null);

    expect($findings)->toHaveCount(1)
        ->and($findings[0])->toContain('No analysis, prediction, or validation results');
});
