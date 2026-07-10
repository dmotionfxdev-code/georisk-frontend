<?php

use App\Enums\AssessmentStatus;
use App\Enums\HazardType;
use App\Enums\RoleName;
use App\Livewire\Assessments\WorkflowTimeline;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakeWorkflowResponse(array $overrides = []): array
{
    return array_merge([
        'assessment_id' => 'assessment-1',
        'workflow_template_id' => null,
        'assessment_status' => 'READY',
        'entries' => [],
    ], $overrides);
}

function fakeTemplateResponse(array $overrides = []): array
{
    return array_merge([
        'id' => 'template-1',
        'hazard_type' => 'FLOOD',
        'name' => 'Flood — standard 5-stage',
        'version' => 1,
        'status' => 'PUBLISHED',
        'stage_definitions' => [
            ['stage_type' => 'HAZARD', 'required_predecessors' => [], 'trigger_mode' => 'AUTOMATIC', 'max_attempts' => 3],
        ],
        'created_at' => now()->toISOString(),
    ], $overrides);
}

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'assessment:manage']);
});

it('shows a loading skeleton before wire:init fires', function () {
    Livewire::test(WorkflowTimeline::class, [
        'assessmentId' => 'assessment-1',
        'hazardType' => HazardType::Flood,
        'assessmentStatus' => AssessmentStatus::Draft,
    ])->assertSet('loaded', false);
});

it('tells the user to mark the assessment Ready first, when still DRAFT', function () {
    Http::fake(['*/assessments/assessment-1/workflow' => Http::response(fakeWorkflowResponse(['assessment_status' => 'DRAFT']), 200)]);

    Livewire::test(WorkflowTimeline::class, [
        'assessmentId' => 'assessment-1',
        'hazardType' => HazardType::Flood,
        'assessmentStatus' => AssessmentStatus::Draft,
    ])
        ->call('load')
        ->assertSee('Not ready yet');
});

it('offers only published templates matching this assessment\'s hazard type', function () {
    Http::fake([
        '*/assessments/assessment-1/workflow' => Http::response(fakeWorkflowResponse(), 200),
        '*/workflow-templates' => Http::response([
            fakeTemplateResponse(['id' => 'flood-published', 'hazard_type' => 'FLOOD', 'status' => 'PUBLISHED', 'name' => 'Flood Published']),
            fakeTemplateResponse(['id' => 'flood-draft', 'hazard_type' => 'FLOOD', 'status' => 'DRAFT', 'name' => 'Flood Draft']),
            fakeTemplateResponse(['id' => 'wildfire-published', 'hazard_type' => 'WILDFIRE', 'status' => 'PUBLISHED', 'name' => 'Wildfire Published']),
        ], 200),
    ]);

    Livewire::test(WorkflowTimeline::class, [
        'assessmentId' => 'assessment-1',
        'hazardType' => HazardType::Flood,
        'assessmentStatus' => AssessmentStatus::Ready,
    ])
        ->call('load')
        ->assertSee('Flood Published')
        ->assertDontSee('Flood Draft')
        ->assertDontSee('Wildfire Published');
});

it('requires a template to be chosen before starting the workflow', function () {
    Http::fake([
        '*/assessments/assessment-1/workflow' => Http::response(fakeWorkflowResponse(), 200),
        '*/workflow-templates' => Http::response([fakeTemplateResponse()], 200),
    ]);

    Livewire::test(WorkflowTimeline::class, [
        'assessmentId' => 'assessment-1',
        'hazardType' => HazardType::Flood,
        'assessmentStatus' => AssessmentStatus::Ready,
    ])
        ->call('load')
        ->set('selectedTemplateId', '')
        ->call('startWorkflow')
        ->assertSet('actionError', 'Choose a workflow template first.');
});

it('starts the workflow via the real action route and syncs the new status up to the parent', function () {
    Http::fake([
        '*/assessments/assessment-1/actions/start-workflow' => Http::response([
            'id' => 'assessment-1', 'tenant_id' => 't', 'name' => 'X', 'hazard_type' => 'FLOOD',
            'status' => 'RUNNING', 'created_by' => 'u', 'created_at' => now()->toISOString(),
            'updated_at' => now()->toISOString(), 'cancellation_reason' => '',
        ], 200),
        '*/assessments/assessment-1/workflow' => Http::response(fakeWorkflowResponse([
            'assessment_status' => 'RUNNING',
            'workflow_template_id' => 'template-1',
            'entries' => [
                ['stage_type' => 'HAZARD', 'status' => 'NOT_STARTED', 'attempt_count' => 0, 'stage_result_ref' => null, 'started_at' => null, 'completed_at' => null, 'last_error' => null],
            ],
        ]), 200),
        '*/workflow-templates' => Http::response([fakeTemplateResponse()], 200),
    ]);

    Livewire::test(WorkflowTimeline::class, [
        'assessmentId' => 'assessment-1',
        'hazardType' => HazardType::Flood,
        'assessmentStatus' => AssessmentStatus::Ready,
    ])
        ->call('load')
        ->set('selectedTemplateId', 'template-1')
        ->call('startWorkflow')
        ->assertDispatched('assessment-status-changed', status: 'RUNNING')
        ->assertDispatched('toast')
        ->assertSet('assessmentStatus', AssessmentStatus::Running)
        ->assertSee('Hazard');
});

it('surfaces the real backend rejection verbatim when the template guard fails', function () {
    Http::fake([
        '*/assessments/assessment-1/workflow' => Http::response(fakeWorkflowResponse(), 200),
        '*/workflow-templates' => Http::response([fakeTemplateResponse()], 200),
        '*/assessments/assessment-1/actions/start-workflow' => Http::response(
            ['detail' => 'WorkflowTemplate template-1 is not PUBLISHED'],
            409,
        ),
    ]);

    Livewire::test(WorkflowTimeline::class, [
        'assessmentId' => 'assessment-1',
        'hazardType' => HazardType::Flood,
        'assessmentStatus' => AssessmentStatus::Ready,
    ])
        ->call('load')
        ->set('selectedTemplateId', 'template-1')
        ->call('startWorkflow')
        ->assertSet('actionError', 'WorkflowTemplate template-1 is not PUBLISHED');
});

it('renders the real stage DAG once the workflow is running', function () {
    Http::fake(['*/assessments/assessment-1/workflow' => Http::response(fakeWorkflowResponse([
        'assessment_status' => 'RUNNING',
        'workflow_template_id' => 'template-1',
        'entries' => [
            ['stage_type' => 'HAZARD', 'status' => 'COMPLETE', 'attempt_count' => 1, 'stage_result_ref' => 'ref-1', 'started_at' => now()->subMinute()->toISOString(), 'completed_at' => now()->toISOString(), 'last_error' => null],
            ['stage_type' => 'EXPOSURE', 'status' => 'FAILED', 'attempt_count' => 2, 'stage_result_ref' => null, 'started_at' => now()->toISOString(), 'completed_at' => null, 'last_error' => 'Timed out calling the indicator provider'],
        ],
    ]), 200)]);

    Livewire::test(WorkflowTimeline::class, [
        'assessmentId' => 'assessment-1',
        'hazardType' => HazardType::Flood,
        'assessmentStatus' => AssessmentStatus::Running,
    ])
        ->call('load')
        ->assertSee('Hazard')
        ->assertSee('Complete')
        ->assertSee('Exposure')
        ->assertSee('Failed')
        ->assertSee('Timed out calling the indicator provider');
});

it('hides the Start Workflow control from a role that lacks assessment:manage', function () {
    actingAsGeoRisk(RoleName::Viewer, ['assessment:view']);

    Http::fake([
        '*/assessments/assessment-1/workflow' => Http::response(fakeWorkflowResponse(), 200),
        '*/workflow-templates' => Http::response([fakeTemplateResponse()], 200),
    ]);

    Livewire::test(WorkflowTimeline::class, [
        'assessmentId' => 'assessment-1',
        'hazardType' => HazardType::Flood,
        'assessmentStatus' => AssessmentStatus::Ready,
    ])
        ->call('load')
        ->assertDontSee('Start workflow');
});
