<?php

use App\Enums\HazardType;
use App\Enums\RoleName;
use App\Livewire\Assessments\HazardAnalysisTab;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakeStageResult(array $overrides = []): array
{
    return array_merge([
        'id' => 'stage-result-1',
        'tenant_id' => 'tenant-1',
        'assessment_id' => 'assessment-1',
        'hazard_type' => 'FLOOD',
        'stage_type' => 'HAZARD',
        'version' => 1,
        'status' => 'COMPLETE',
        'confidence_tier' => 'LOW',
        'error' => null,
        'issued_by' => 'system:workflow-engine',
        'created_at' => now()->toISOString(),
        'strategy_version' => 'firas-2.0',
        'formula_version' => 'fhi-weighted-linear-v1',
        'indicators' => [
            ['code' => 'rainfall_index', 'value' => 0.65, 'unit' => 'index', 'sub_index' => null],
            ['code' => 'flood_hazard_index', 'value' => 0.565, 'unit' => 'index', 'sub_index' => null],
            ['code' => 'weight_rainfall', 'value' => 0.25, 'unit' => '', 'sub_index' => 'weights'],
        ],
    ], $overrides);
}

function fakeHazardWorkflowResponse(array $overrides = []): array
{
    return array_merge([
        'assessment_id' => 'assessment-1',
        'workflow_template_id' => 'template-1',
        'assessment_status' => 'RUNNING',
        'entries' => [
            ['stage_type' => 'HAZARD', 'status' => 'COMPLETE', 'attempt_count' => 1, 'stage_result_ref' => 'stage-result-1', 'started_at' => now()->subMinutes(5)->toISOString(), 'completed_at' => now()->subMinutes(4)->toISOString(), 'last_error' => null],
            ['stage_type' => 'EXPOSURE', 'status' => 'RUNNING', 'attempt_count' => 1, 'stage_result_ref' => null, 'started_at' => now()->toISOString(), 'completed_at' => null, 'last_error' => null],
            ['stage_type' => 'VULNERABILITY', 'status' => 'NOT_STARTED', 'attempt_count' => 0, 'stage_result_ref' => null, 'started_at' => null, 'completed_at' => null, 'last_error' => null],
            ['stage_type' => 'RISK', 'status' => 'NOT_STARTED', 'attempt_count' => 0, 'stage_result_ref' => null, 'started_at' => null, 'completed_at' => null, 'last_error' => null],
            ['stage_type' => 'RESILIENCE', 'status' => 'NOT_STARTED', 'attempt_count' => 0, 'stage_result_ref' => null, 'started_at' => null, 'completed_at' => null, 'last_error' => null],
        ],
    ], $overrides);
}

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'assessment:manage']);
});

it('shows a loading skeleton before wire:init fires', function () {
    Livewire::test(HazardAnalysisTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => HazardType::Flood])
        ->assertSet('loaded', false);
});

it('labels the screen with the hazard type\'s real analysis system, never a separate FIRAS/WRRAS page', function () {
    Http::fake([
        '*/assessments/assessment-1/stage-results' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/workflow' => Http::response(fakeHazardWorkflowResponse(), 200),
    ]);

    Livewire::test(HazardAnalysisTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => HazardType::Flood])
        ->call('load')
        ->assertSee('FIRAS');
});

it('renders WRRAS for a WILDFIRE assessment using the exact same component and view', function () {
    Http::fake([
        '*/assessments/assessment-1/stage-results' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/workflow' => Http::response(fakeHazardWorkflowResponse(), 200),
    ]);

    Livewire::test(HazardAnalysisTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => HazardType::Wildfire])
        ->call('load')
        ->assertSee('WRRAS')
        ->assertDontSee('FIRAS');
});

it('surfaces the real backend error message when loading fails', function () {
    Http::fake(['*/assessments/assessment-1/stage-results' => Http::response(['detail' => 'Assessment not found'], 404)]);

    Livewire::test(HazardAnalysisTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => HazardType::Flood])
        ->call('load')
        ->assertSet('loadError', 'Assessment not found');
});

it('renders every indicator generically, including a dynamically-named one no formula hardcodes', function () {
    Http::fake([
        '*/assessments/assessment-1/stage-results' => Http::response(['data' => [
            fakeStageResult(['indicators' => [
                ['code' => 'totally_made_up_test_indicator_xyz', 'value' => 0.42, 'unit' => 'widgets', 'sub_index' => null],
            ]]),
        ]], 200),
        '*/assessments/assessment-1/workflow' => Http::response(fakeHazardWorkflowResponse(), 200),
    ]);

    Livewire::test(HazardAnalysisTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => HazardType::Flood])
        ->call('load')
        ->assertSee('totally_made_up_test_indicator_xyz')
        ->assertSee('0.4200');
});

it('groups indicators by their real sub_index, surfacing an insecurity-style group without any hardcoded FIRAS/WRRAS name', function () {
    Http::fake([
        '*/assessments/assessment-1/stage-results' => Http::response(['data' => [
            fakeStageResult([
                'stage_type' => 'VULNERABILITY',
                'formula_version' => 'fvi-entropy-weighted-v2',
                'indicators' => [
                    ['code' => 'flood_vulnerability_index', 'value' => 0.4875, 'unit' => 'index', 'sub_index' => null],
                    ['code' => 'cpc_score', 'value' => 0.4625, 'unit' => '', 'sub_index' => 'fii'],
                    ['code' => 'flood_insecurity_index', 'value' => 0.4792, 'unit' => 'index', 'sub_index' => null],
                ],
            ]),
        ]], 200),
        '*/assessments/assessment-1/workflow' => Http::response(fakeHazardWorkflowResponse(), 200),
    ]);

    Livewire::test(HazardAnalysisTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => HazardType::Flood])
        ->call('load')
        ->assertSee('FII')
        ->assertSee('cpc_score');
});

it('shows an honest "not yet computed" state for a stage with no StageResult yet', function () {
    Http::fake([
        '*/assessments/assessment-1/stage-results' => Http::response(['data' => [fakeStageResult()]], 200),
        '*/assessments/assessment-1/workflow' => Http::response(fakeHazardWorkflowResponse(), 200),
    ]);

    Livewire::test(HazardAnalysisTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => HazardType::Flood])
        ->call('load')
        ->assertSee('Not yet computed')
        ->assertSee('produced a result yet');
});

it('surfaces a FAILED stage result\'s real error message', function () {
    Http::fake([
        '*/assessments/assessment-1/stage-results' => Http::response(['data' => [
            fakeStageResult([
                'stage_type' => 'RISK',
                'status' => 'FAILED',
                'confidence_tier' => null,
                'error' => 'No calculator registered for hazard type FLOOD, stage RISK',
                'indicators' => [],
            ]),
        ]], 200),
        '*/assessments/assessment-1/workflow' => Http::response(fakeHazardWorkflowResponse(), 200),
    ]);

    Livewire::test(HazardAnalysisTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => HazardType::Flood])
        ->call('load')
        ->assertSee('No calculator registered for hazard type FLOOD, stage RISK');
});

it('renders real Workflow Progress — current, completed, running, and failed stages', function () {
    Http::fake([
        '*/assessments/assessment-1/stage-results' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/workflow' => Http::response(fakeHazardWorkflowResponse([
            'entries' => [
                ['stage_type' => 'HAZARD', 'status' => 'COMPLETE', 'attempt_count' => 1, 'stage_result_ref' => 'x', 'started_at' => now()->toISOString(), 'completed_at' => now()->toISOString(), 'last_error' => null],
                ['stage_type' => 'EXPOSURE', 'status' => 'FAILED', 'attempt_count' => 3, 'stage_result_ref' => null, 'started_at' => now()->toISOString(), 'completed_at' => null, 'last_error' => 'Timed out'],
                ['stage_type' => 'VULNERABILITY', 'status' => 'NOT_STARTED', 'attempt_count' => 0, 'stage_result_ref' => null, 'started_at' => null, 'completed_at' => null, 'last_error' => null],
            ],
        ]), 200),
    ]);

    Livewire::test(HazardAnalysisTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => HazardType::Flood])
        ->call('load')
        ->assertSeeInOrder(['Current stage', 'Vulnerability'])
        ->assertSeeInOrder(['Completed stages', 'Hazard'])
        ->assertSeeInOrder(['Failed stage', 'Exposure']);
});

it('computes the Risk Summary from the real RISK/RESILIENCE StageResults, never a hardcoded number', function () {
    Http::fake([
        '*/assessments/assessment-1/stage-results' => Http::response(['data' => [
            fakeStageResult(['stage_type' => 'RISK', 'formula_version' => 'fri-multiplicative-v2', 'confidence_tier' => 'HIGH', 'indicators' => [
                ['code' => 'flood_risk_index', 'value' => 0.1101, 'unit' => 'index', 'sub_index' => null],
            ]]),
            fakeStageResult(['stage_type' => 'RESILIENCE', 'formula_version' => 'cri-ewm-v1', 'indicators' => [
                ['code' => 'community_resilience_index', 'value' => 0.5225, 'unit' => 'index', 'sub_index' => null],
            ]]),
        ]], 200),
        '*/assessments/assessment-1/workflow' => Http::response(fakeHazardWorkflowResponse(), 200),
    ]);

    Livewire::test(HazardAnalysisTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => HazardType::Flood])
        ->call('load')
        ->assertSee('0.1101')
        ->assertSee('0.5225')
        ->assertSee('High');
});

it('refreshes when the workflow advances so a freshly-computed stage shows up without a manual reload', function () {
    Http::fake([
        '*/assessments/assessment-1/stage-results' => Http::sequence()
            ->push(['data' => []], 200)
            ->push(['data' => [fakeStageResult()]], 200),
        '*/assessments/assessment-1/workflow' => Http::response(fakeHazardWorkflowResponse(), 200),
    ]);

    Livewire::test(HazardAnalysisTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => HazardType::Flood])
        ->call('load')
        ->assertSet('stageResults', fn ($results) => count($results) === 0)
        ->dispatch('assessment-status-changed', status: 'VALIDATED')
        ->assertSet('stageResults', fn ($results) => count($results) === 1);
});

it('dispatches a real toast (spec §6) only for a stage that just newly transitioned to COMPLETE', function () {
    Http::fake([
        '*/assessments/assessment-1/stage-results' => Http::sequence()
            ->push(['data' => []], 200)
            ->push(['data' => [fakeStageResult(['stage_type' => 'HAZARD'])]], 200),
        '*/assessments/assessment-1/workflow' => Http::response(fakeHazardWorkflowResponse(), 200),
    ]);

    Livewire::test(HazardAnalysisTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => HazardType::Flood])
        ->call('load')
        ->dispatch('assessment-status-changed', status: 'RUNNING')
        ->assertDispatched('toast', message: 'Hazard analysis stage completed.', severity: 'success');
});

it('does not dispatch a toast when refreshing produces no newly-completed stage', function () {
    Http::fake([
        '*/assessments/assessment-1/stage-results' => Http::response(['data' => [fakeStageResult(['stage_type' => 'HAZARD'])]], 200),
        '*/assessments/assessment-1/workflow' => Http::response(fakeHazardWorkflowResponse(), 200),
    ]);

    Livewire::test(HazardAnalysisTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => HazardType::Flood])
        ->call('load')
        ->dispatch('assessment-status-changed', status: 'RUNNING')
        ->assertNotDispatched('toast');
});

it('keeps the highest version as the latest when a stage has been recomputed', function () {
    Http::fake([
        '*/assessments/assessment-1/stage-results' => Http::response(['data' => [
            fakeStageResult(['version' => 1, 'indicators' => [['code' => 'flood_hazard_index', 'value' => 0.1, 'unit' => 'index', 'sub_index' => null]]]),
            fakeStageResult(['version' => 2, 'indicators' => [['code' => 'flood_hazard_index', 'value' => 0.9, 'unit' => 'index', 'sub_index' => null]]]),
        ]], 200),
        '*/assessments/assessment-1/workflow' => Http::response(fakeHazardWorkflowResponse(), 200),
    ]);

    Livewire::test(HazardAnalysisTab::class, ['assessmentId' => 'assessment-1', 'hazardType' => HazardType::Flood])
        ->call('load')
        ->assertSee('0.9000')
        ->assertDontSee('0.1000');
});
