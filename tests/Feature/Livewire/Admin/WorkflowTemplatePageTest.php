<?php

use App\Enums\RoleName;
use App\Livewire\Admin\WorkflowTemplatePage;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakeWorkflowTemplateResponse(array $overrides = []): array
{
    return array_merge([
        'id' => 'template-1',
        'hazard_type' => 'FLOOD',
        'name' => 'Flood — standard 5-stage',
        'version' => 1,
        'status' => 'PUBLISHED',
        'stage_definitions' => [
            ['stage_type' => 'HAZARD', 'required_predecessors' => [], 'trigger_mode' => 'AUTOMATIC', 'max_attempts' => 3],
            ['stage_type' => 'EXPOSURE', 'required_predecessors' => [], 'trigger_mode' => 'AUTOMATIC', 'max_attempts' => 3],
            ['stage_type' => 'VULNERABILITY', 'required_predecessors' => ['HAZARD', 'EXPOSURE'], 'trigger_mode' => 'AUTOMATIC', 'max_attempts' => 3],
        ],
        'created_at' => now()->toISOString(),
    ], $overrides);
}

it('aborts with 403 for a role that lacks workflow_template:view', function () {
    actingAsGeoRisk(RoleName::Viewer, []);

    Livewire::test(WorkflowTemplatePage::class)->assertStatus(403);
});

it('loads real templates from the plain-array GET /workflow-templates response', function () {
    actingAsGeoRisk(RoleName::Analyst, ['workflow_template:view']);

    // Deliberately a bare JSON array, not {data, next_cursor, has_more} —
    // this route's response_model really is list[WorkflowTemplateResponse],
    // confirmed against the backend source (WorkflowTemplateRepository).
    Http::fake(['*/workflow-templates' => Http::response([fakeWorkflowTemplateResponse()], 200)]);

    Livewire::test(WorkflowTemplatePage::class)
        ->assertSee('Flood — standard 5-stage')
        ->assertSee('Flood (FIRAS)')
        ->assertSee('Published')
        ->assertSee('3'); // stage count
});

it('shows the real empty state when the tenant has no templates yet', function () {
    actingAsGeoRisk(RoleName::Analyst, ['workflow_template:view']);

    Http::fake(['*/workflow-templates' => Http::response([], 200)]);

    Livewire::test(WorkflowTemplatePage::class)->assertSee('No workflow templates yet');
});

it('publishes a template via the row action and surfaces the honest backend rejection if it fails', function () {
    actingAsGeoRisk(RoleName::Admin, ['workflow_template:view', 'workflow_template:manage']);

    Http::fake([
        '*/workflow-templates/template-1/actions/publish' => Http::response(
            ['detail' => 'Template is already PUBLISHED'],
            409,
        ),
        '*/workflow-templates' => Http::response([fakeWorkflowTemplateResponse()], 200),
    ]);

    Livewire::test(WorkflowTemplatePage::class)
        ->call('handleRowAction', 'publish', 'template-1')
        ->assertDispatched('toast', message: 'Template is already PUBLISHED', severity: 'error');
});
