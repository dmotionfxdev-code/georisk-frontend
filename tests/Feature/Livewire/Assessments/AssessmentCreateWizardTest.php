<?php

use App\Enums\RoleName;
use App\Livewire\Assessments\AssessmentCreateWizard;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakeCreatedAssessment(array $overrides = []): array
{
    return array_merge([
        'id' => 'new-assessment-1',
        'tenant_id' => 'tenant-1',
        'name' => 'Rufiji Basin — Q3 Flood Watch',
        'hazard_type' => 'FLOOD',
        'status' => 'DRAFT',
        'created_by' => 'user-1',
        'created_at' => now()->toISOString(),
        'updated_at' => now()->toISOString(),
        'cancellation_reason' => '',
    ], $overrides);
}

it('aborts with 403 for a role that lacks assessment:manage', function () {
    actingAsGeoRisk(RoleName::Viewer, ['assessment:view']);

    Livewire::test(AssessmentCreateWizard::class)->assertStatus(403);
});

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'assessment:manage']);
});

it('starts on step 1 and requires a name before advancing to step 2', function () {
    Livewire::test(AssessmentCreateWizard::class)
        ->assertSet('step', 1)
        ->set('name', '')
        ->call('goToStep', 2)
        ->assertHasErrors(['name'])
        ->assertSet('step', 1);
});

it('advances to step 2 once a name is present', function () {
    Livewire::test(AssessmentCreateWizard::class)
        ->set('name', 'Rufiji Basin — Q3 Flood Watch')
        ->call('goToStep', 2)
        ->assertSet('step', 2)
        ->assertSee('Hazard Type');
});

it('only lets an available hazard type be selected', function () {
    Livewire::test(AssessmentCreateWizard::class)
        ->set('name', 'X')
        ->call('goToStep', 2)
        ->call('selectHazard', 'DROUGHT') // not yet available
        ->assertSet('hazardType', null)
        ->call('selectHazard', 'FLOOD')
        ->assertSet('hazardType', 'FLOOD');
});

it('will not advance to step 3 without a chosen hazard type', function () {
    Livewire::test(AssessmentCreateWizard::class)
        ->set('name', 'X')
        ->call('goToStep', 2)
        ->call('goToStep', 3)
        ->assertSet('step', 2);
});

it('loads only published templates matching the chosen hazard type on step 3', function () {
    Http::fake(['*/workflow-templates' => Http::response([
        fakeTemplateResponse(['id' => 'flood-pub', 'hazard_type' => 'FLOOD', 'status' => 'PUBLISHED', 'name' => 'Flood Published']),
        fakeTemplateResponse(['id' => 'flood-draft', 'hazard_type' => 'FLOOD', 'status' => 'DRAFT', 'name' => 'Flood Draft']),
        fakeTemplateResponse(['id' => 'wildfire-pub', 'hazard_type' => 'WILDFIRE', 'status' => 'PUBLISHED', 'name' => 'Wildfire Published']),
    ], 200)]);

    Livewire::test(AssessmentCreateWizard::class)
        ->set('name', 'X')
        ->call('goToStep', 2)
        ->call('selectHazard', 'FLOOD')
        ->call('goToStep', 3)
        ->assertSee('Flood Published')
        ->assertDontSee('Flood Draft')
        ->assertDontSee('Wildfire Published');
});

it('shows an honest empty state on step 3 when no template is published for that hazard yet', function () {
    Http::fake(['*/workflow-templates' => Http::response([], 200)]);

    Livewire::test(AssessmentCreateWizard::class)
        ->set('name', 'X')
        ->call('goToStep', 2)
        ->call('selectHazard', 'WILDFIRE')
        ->call('goToStep', 3)
        ->assertSee('No published templates for this hazard yet');
});

it('creates the assessment in DRAFT and never calls mark-ready/start-workflow when no template is chosen', function () {
    Http::fake([
        '*/workflow-templates' => Http::response([], 200),
        '*/assessments' => Http::response(fakeCreatedAssessment(), 201),
    ]);

    Livewire::test(AssessmentCreateWizard::class)
        ->set('name', 'Rufiji Basin — Q3 Flood Watch')
        ->call('goToStep', 2)
        ->call('selectHazard', 'FLOOD')
        ->call('goToStep', 3)
        ->call('goToStep', 4)
        ->call('submit')
        ->assertRedirect(route('assessments.show', 'new-assessment-1'));

    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'mark-ready') || str_contains($request->url(), 'start-workflow'));
});

it('chains create -> mark-ready -> start-workflow when a template is chosen', function () {
    Http::fake([
        '*/workflow-templates' => Http::response([fakeTemplateResponse(['id' => 'flood-pub', 'hazard_type' => 'FLOOD', 'status' => 'PUBLISHED'])], 200),
        '*/assessments/new-assessment-1/actions/mark-ready' => Http::response(fakeCreatedAssessment(['status' => 'READY']), 200),
        '*/assessments/new-assessment-1/actions/start-workflow' => Http::response(fakeCreatedAssessment(['status' => 'RUNNING']), 200),
        '*/assessments' => Http::response(fakeCreatedAssessment(), 201),
    ]);

    Livewire::test(AssessmentCreateWizard::class)
        ->set('name', 'Rufiji Basin — Q3 Flood Watch')
        ->call('goToStep', 2)
        ->call('selectHazard', 'FLOOD')
        ->call('goToStep', 3)
        ->set('selectedTemplateId', 'flood-pub')
        ->call('goToStep', 4)
        ->call('submit')
        ->assertRedirect(route('assessments.show', 'new-assessment-1'));

    Http::assertSent(fn ($request) => str_contains($request->url(), 'mark-ready'));
    Http::assertSent(fn ($request) => str_contains($request->url(), 'start-workflow'));
});

it('surfaces the real backend rejection verbatim on submit failure', function () {
    Http::fake([
        '*/workflow-templates' => Http::response([], 200),
        '*/assessments' => Http::response(['detail' => [['loc' => ['body', 'name'], 'msg' => 'Field required']]], 422),
    ]);

    Livewire::test(AssessmentCreateWizard::class)
        ->set('name', 'X')
        ->call('goToStep', 2)
        ->call('selectHazard', 'FLOOD')
        ->call('goToStep', 3)
        ->call('goToStep', 4)
        ->call('submit')
        ->assertSet('submitError', 'Validation failed.')
        ->assertNoRedirect();
});
