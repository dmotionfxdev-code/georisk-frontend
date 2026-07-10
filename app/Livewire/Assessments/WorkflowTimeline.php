<?php

namespace App\Livewire\Assessments;

use App\DTOs\AssessmentWorkflowDto;
use App\DTOs\WorkflowTemplateDto;
use App\Enums\AssessmentStatus;
use App\Enums\HazardType;
use App\Enums\PermissionCode;
use App\Enums\WorkflowTemplateStatus;
use App\Repositories\AssessmentRepository;
use App\Repositories\WorkflowTemplateRepository;
use App\Services\GeoRisk\Exceptions\ApiException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The Workspace's real Workflow tab (Wave 2 §3/§5). Deliberately its own
 * nested component rather than more properties on AssessmentDetailPage:
 * it fetches on `wire:init`, not in the parent's mount() — the parent's
 * existing Wave 0/1 tests fake exactly two endpoints (the assessment and
 * its AOI); adding a third eager fetch there would break them for no
 * reason this tab can't solve on its own.
 */
class WorkflowTimeline extends Component
{
    #[Locked]
    public string $assessmentId;

    public HazardType $hazardType;

    public AssessmentStatus $assessmentStatus;

    public bool $loaded = false;

    public ?AssessmentWorkflowDto $workflow = null;

    public ?string $loadError = null;

    /** @var list<WorkflowTemplateDto> */
    public array $availableTemplates = [];

    public string $selectedTemplateId = '';

    public ?string $actionError = null;

    public function mount(string $assessmentId, HazardType $hazardType, AssessmentStatus $assessmentStatus): void
    {
        $this->assessmentId = $assessmentId;
        $this->hazardType = $hazardType;
        $this->assessmentStatus = $assessmentStatus;
    }

    /** Triggered by wire:init — the first real fetch happens after the initial paint, not blocking it. */
    public function load(AssessmentRepository $assessments, WorkflowTemplateRepository $templates): void
    {
        $this->loadError = null;

        try {
            $this->workflow = $assessments->getWorkflow($this->assessmentId);
        } catch (ApiException $e) {
            $this->loadError = $e->getMessage();

            return;
        }

        if ($this->assessmentStatus === AssessmentStatus::Ready && $this->workflow->workflowTemplateId === null) {
            $this->loadTemplateOptions($templates);
        }

        $this->loaded = true;
    }

    private function loadTemplateOptions(WorkflowTemplateRepository $templates): void
    {
        try {
            $all = $templates->list();
        } catch (ApiException) {
            $this->availableTemplates = [];

            return;
        }

        $this->availableTemplates = array_values(array_filter(
            $all,
            fn (WorkflowTemplateDto $t) => $t->hazardType === $this->hazardType && $t->status === WorkflowTemplateStatus::Published,
        ));
    }

    public function startWorkflow(AssessmentRepository $assessments): void
    {
        $this->actionError = null;

        if ($this->selectedTemplateId === '') {
            $this->actionError = 'Choose a workflow template first.';

            return;
        }

        try {
            $updated = $assessments->startWorkflow($this->assessmentId, $this->selectedTemplateId);
        } catch (ApiException $e) {
            // Honest rejection, verbatim — e.g. a template that isn't
            // PUBLISHED or doesn't match this hazard type (StartWorkflowHandler's
            // own guard, not a client-side assumption).
            $this->actionError = $e->getMessage();

            return;
        }

        $this->assessmentStatus = $updated->status;
        $this->dispatch('assessment-status-changed', status: $updated->status->value);
        $this->dispatch('toast', message: 'Workflow started.', severity: 'success');

        // Re-fetch the real DAG rather than assuming its shape client-side.
        $this->workflow = $assessments->getWorkflow($this->assessmentId);
        $this->availableTemplates = [];
    }

    #[On('assessment-status-changed')]
    public function syncStatus(string $status): void
    {
        $this->assessmentStatus = AssessmentStatus::from($status);
    }

    public function canManage(): bool
    {
        return (bool) auth()->user()?->hasPermission(PermissionCode::AssessmentManage);
    }

    public function render()
    {
        return view('pages.assessments.workflow-timeline');
    }
}
