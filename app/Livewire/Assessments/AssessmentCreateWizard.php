<?php

namespace App\Livewire\Assessments;

use App\DTOs\WorkflowTemplateDto;
use App\Enums\HazardType;
use App\Enums\WorkflowTemplateStatus;
use App\Enums\PermissionCode;
use App\Repositories\AssessmentRepository;
use App\Repositories\WorkflowTemplateRepository;
use App\Services\GeoRisk\Exceptions\ApiException;
use App\Support\Breadcrumb;
use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * Four steps, one Livewire component — a generic WizardShell wasn't built
 * for this (Wave 0 spec's "don't build the abstraction until a second
 * consumer needs it"; this is still the only wizard in the app).
 *
 * Step 3/4 reflect a real backend fact worth stating plainly:
 * `POST /assessments` takes only {name, hazard_type} — there is no
 * workflow_template_id on assessment creation at all. Starting a
 * workflow is a separate action (`start-workflow`) that requires the
 * assessment to already be READY. So choosing a template here is
 * optional; if one is chosen, submission chains create -> mark-ready ->
 * start-workflow for a one-click path to RUNNING. If skipped, the
 * assessment is created in DRAFT and the same choice is available later
 * from the Workspace's Workflow tab.
 */
class AssessmentCreateWizard extends Component
{
    public int $step = 1;

    // Step 1 — Basic Information
    #[Validate('required|min:1|max:200')]
    public string $name = '';

    // Step 2 — Hazard Type
    public ?string $hazardType = null;

    // Step 3 — Workflow Template (optional)
    /** @var list<WorkflowTemplateDto> */
    public array $availableTemplates = [];

    public string $selectedTemplateId = '';

    public bool $templatesLoaded = false;

    public ?string $submitError = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasPermission(PermissionCode::AssessmentManage), 403);
    }

    /** @return list<HazardType> */
    public function availableHazardTypes(): array
    {
        return HazardType::cases();
    }

    public function goToStep(int $step, WorkflowTemplateRepository $templates): void
    {
        if ($step >= 2 && trim($this->name) === '') {
            $this->validate();

            return;
        }

        if ($step >= 3 && $this->hazardType === null) {
            return;
        }

        if ($step === 3 && ! $this->templatesLoaded) {
            $this->loadTemplates($templates);
        }

        $this->step = $step;
    }

    public function selectHazard(string $hazardType): void
    {
        if (! HazardType::from($hazardType)->isAvailable()) {
            return;
        }

        $this->hazardType = $hazardType;
        $this->selectedTemplateId = '';
        $this->templatesLoaded = false;
    }

    private function loadTemplates(WorkflowTemplateRepository $templates): void
    {
        try {
            $all = $templates->list();
        } catch (ApiException) {
            $this->availableTemplates = [];
            $this->templatesLoaded = true;

            return;
        }

        $this->availableTemplates = array_values(array_filter(
            $all,
            fn (WorkflowTemplateDto $t) => $t->hazardType->value === $this->hazardType && $t->status === WorkflowTemplateStatus::Published,
        ));
        $this->templatesLoaded = true;
    }

    /**
     * Step 4 — Review & Submit. Chains create -> [mark-ready ->
     * start-workflow] only if a template was actually chosen; otherwise
     * the assessment is left in DRAFT, same as skipping this step
     * entirely.
     */
    public function submit(AssessmentRepository $assessments): void
    {
        $this->submitError = null;
        $this->validate();

        if ($this->hazardType === null) {
            $this->submitError = 'Choose a hazard type before submitting.';

            return;
        }

        try {
            $assessment = $assessments->create($this->name, HazardType::from($this->hazardType));

            if ($this->selectedTemplateId !== '') {
                $assessments->markReady($assessment->id);
                $assessment = $assessments->startWorkflow($assessment->id, $this->selectedTemplateId);
            }
        } catch (ApiException $e) {
            // Honest rejection, verbatim — e.g. a name-length violation the
            // real backend enforces that this form doesn't independently
            // duplicate, or a template guard failure.
            $this->submitError = $e->getMessage();

            return;
        }

        $this->dispatch('toast', message: "Assessment \"{$assessment->name}\" created.", severity: 'success');
        // Not navigate:true — the destination page mounts a wire:ignore'd
        // Leaflet map (MapCanvas) and a nested lazy-loaded component
        // (WorkflowTimeline); Livewire's SPA-style navigate morph doesn't
        // reconcile cleanly with a page that different from this one, and
        // trips "Could not find Livewire component in DOM tree" in the
        // console — a real, if minor, rough edge, so a full page load is
        // used here instead until Livewire's navigate feature is verified
        // safe for that combination.
        $this->redirect(route('assessments.show', $assessment->id));
    }

    public function render()
    {
        return view('pages.assessments.create')->layout('layouts.app', [
            'activeSection' => 'assessments',
            'breadcrumbs' => [
                new Breadcrumb('Assessments', route('assessments.index')),
                new Breadcrumb('New assessment'),
            ],
            'title' => 'New assessment — NOVA GeoRisk',
        ]);
    }
}
