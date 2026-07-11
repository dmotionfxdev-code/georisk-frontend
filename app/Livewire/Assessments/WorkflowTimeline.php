<?php

namespace App\Livewire\Assessments;

use App\DTOs\AssessmentWorkflowDto;
use App\DTOs\WorkflowTemplateDto;
use App\Enums\AssessmentStatus;
use App\Enums\HazardType;
use App\Enums\PermissionCode;
use App\Enums\WorkflowTemplateStatus;
use App\Repositories\AssessmentRepository;
use App\Repositories\DataAcquisitionRepository;
use App\Repositories\PredictionRepository;
use App\Repositories\ReportRepository;
use App\Repositories\RiskLayerRepository;
use App\Repositories\ValidationRepository;
use App\Repositories\WorkflowTemplateRepository;
use App\Services\GeoRisk\Exceptions\ApiException;
use Carbon\CarbonImmutable;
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

    // Wave 10 (spec §2) — cross-context milestone timeline, additive to
    // the stage DAG table above. Already available from the parent's own
    // mount() (no extra fetch needed for these three).
    public ?CarbonImmutable $assessmentCreatedAt = null;

    public ?string $assessmentCreatedBy = null;

    public ?string $aoiId = null;

    // Fetched lazily alongside the stage DAG (same wire:init call) —
    // each is real, and each is honestly null (never a fabricated
    // "not yet" timestamp) if that milestone hasn't happened.
    public ?CarbonImmutable $datasetUploadedAt = null;

    public ?string $datasetUploadedBy = null;

    public ?\App\DTOs\PredictionRunDto $latestCompletedPrediction = null;

    public ?\App\DTOs\ValidationRunDto $latestCompletedValidation = null;

    public ?\App\DTOs\RiskLayerDto $riskLayer = null;

    public ?\App\DTOs\ReportDto $latestReport = null;

    public function mount(
        string $assessmentId,
        HazardType $hazardType,
        AssessmentStatus $assessmentStatus,
        ?CarbonImmutable $assessmentCreatedAt = null,
        ?string $assessmentCreatedBy = null,
        ?string $aoiId = null,
    ): void {
        $this->assessmentId = $assessmentId;
        $this->hazardType = $hazardType;
        $this->assessmentStatus = $assessmentStatus;
        $this->assessmentCreatedAt = $assessmentCreatedAt;
        $this->assessmentCreatedBy = $assessmentCreatedBy;
        $this->aoiId = $aoiId;
    }

    /** Triggered by wire:init — the first real fetch happens after the initial paint, not blocking it. */
    public function load(
        AssessmentRepository $assessments,
        WorkflowTemplateRepository $templates,
        DataAcquisitionRepository $dataAcquisition,
        PredictionRepository $predictions,
        ValidationRepository $validations,
        RiskLayerRepository $riskLayers,
        ReportRepository $reports,
    ): void {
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

        $this->loadCrossContextMilestones($dataAcquisition, $predictions, $validations, $riskLayers, $reports);

        $this->loaded = true;
    }

    /**
     * Wave 10 (spec §2) — every value here is real, and every value stays
     * null (never fabricated) if that milestone genuinely hasn't happened
     * yet or the underlying data isn't reachable from this assessment
     * (e.g. no AOI-linked dataset job exists — the same real "aoi_id"
     * linkage DatasetsTab already uses, Wave 5).
     */
    private function loadCrossContextMilestones(
        DataAcquisitionRepository $dataAcquisition,
        PredictionRepository $predictions,
        ValidationRepository $validations,
        RiskLayerRepository $riskLayers,
        ReportRepository $reports,
    ): void {
        if ($this->aoiId !== null) {
            try {
                $linkedJob = collect($dataAcquisition->listAcquisitionJobs())
                    ->first(fn ($j) => $j->aoiId === $this->aoiId && $j->status->value === 'COMPLETED');
                if ($linkedJob !== null) {
                    $this->datasetUploadedAt = $linkedJob->completedAt;
                    $this->datasetUploadedBy = $linkedJob->requestedBy ?? null;
                }
            } catch (ApiException) {
            }
        }

        try {
            $completedPredictions = array_values(array_filter($predictions->list($this->assessmentId), fn ($p) => $p->status->value === 'COMPLETED'));
            usort($completedPredictions, fn ($a, $b) => $b->createdAt <=> $a->createdAt);
            $this->latestCompletedPrediction = $completedPredictions[0] ?? null;
        } catch (ApiException) {
        }

        try {
            $validationPage = $validations->list($this->assessmentId);
            $completedValidations = array_values(array_filter($validationPage->data, fn ($v) => $v->status->value === 'COMPLETED'));
            usort($completedValidations, fn ($a, $b) => $b->createdAt <=> $a->createdAt);
            $this->latestCompletedValidation = $completedValidations[0] ?? null;
        } catch (ApiException) {
        }

        try {
            $this->riskLayer = $riskLayers->latest($this->assessmentId);
        } catch (ApiException) {
        }

        try {
            $this->latestReport = $reports->latest($this->assessmentId);
        } catch (ApiException) {
        }
    }

    /**
     * The full cross-context milestone list (spec §2's worked example):
     * Assessment Created -> Dataset Uploaded -> Analysis Started ->
     * Analysis Completed -> Prediction Completed -> Validation Completed
     * -> Risk Layer Generated -> Report Generated. Each entry's
     * `available` flag drives the view's honest "not yet" rendering;
     * `duration` is computed only between two real, already-available
     * timestamps, never estimated.
     *
     * @return list<array{label: string, timestamp: ?CarbonImmutable, user: ?string, status: string, available: bool}>
     */
    public function milestones(): array
    {
        $hazardStages = collect($this->workflow?->entries ?? []);
        $analysisStarted = $hazardStages->first(fn ($e) => $e->startedAt !== null);
        $analysisCompleted = $hazardStages->filter(fn ($e) => $e->status->value === 'COMPLETE')->sortByDesc(fn ($e) => $e->completedAt);
        $allGatingComplete = $hazardStages->isNotEmpty()
            && $hazardStages->filter(fn ($e) => ! $e->stageType->isOptionalNonGating())->every(fn ($e) => $e->status->value === 'COMPLETE');

        $milestones = [
            [
                'label' => 'Assessment Created',
                'timestamp' => $this->assessmentCreatedAt,
                'user' => $this->assessmentCreatedBy,
                'status' => 'COMPLETE',
                'available' => $this->assessmentCreatedAt !== null,
            ],
            [
                'label' => 'Dataset Uploaded',
                'timestamp' => $this->datasetUploadedAt,
                'user' => $this->datasetUploadedBy,
                'status' => $this->datasetUploadedAt !== null ? 'COMPLETE' : 'NOT_AVAILABLE',
                'available' => $this->datasetUploadedAt !== null,
            ],
            [
                'label' => 'Analysis Started',
                'timestamp' => $analysisStarted?->startedAt,
                'user' => null,
                'status' => $analysisStarted !== null ? 'COMPLETE' : 'NOT_AVAILABLE',
                'available' => $analysisStarted !== null,
            ],
            [
                'label' => 'Analysis Completed',
                'timestamp' => $allGatingComplete ? $analysisCompleted->first()?->completedAt : null,
                'user' => null,
                'status' => $allGatingComplete ? 'COMPLETE' : 'NOT_AVAILABLE',
                'available' => $allGatingComplete,
            ],
            [
                'label' => 'Prediction Completed',
                'timestamp' => $this->latestCompletedPrediction?->createdAt,
                'user' => null,
                'status' => $this->latestCompletedPrediction !== null ? 'COMPLETE' : 'NOT_AVAILABLE',
                'available' => $this->latestCompletedPrediction !== null,
            ],
            [
                'label' => 'Validation Completed',
                'timestamp' => $this->latestCompletedValidation?->createdAt,
                'user' => null,
                'status' => $this->latestCompletedValidation !== null ? 'COMPLETE' : 'NOT_AVAILABLE',
                'available' => $this->latestCompletedValidation !== null,
            ],
            [
                'label' => 'Risk Layer Generated',
                'timestamp' => $this->riskLayer?->generatedAt,
                'user' => null,
                'status' => $this->riskLayer !== null ? 'COMPLETE' : 'NOT_AVAILABLE',
                'available' => $this->riskLayer !== null,
            ],
            [
                'label' => 'Report Generated',
                'timestamp' => $this->latestReport?->generatedAt,
                'user' => $this->latestReport?->issuedBy,
                'status' => $this->latestReport?->status->value ?? 'NOT_AVAILABLE',
                'available' => $this->latestReport !== null,
            ],
        ];

        // Duration since the previous *available* milestone — real
        // elapsed time between two real timestamps, never estimated.
        $previousTimestamp = null;
        foreach ($milestones as &$milestone) {
            if ($milestone['available'] && $previousTimestamp !== null) {
                $milestone['durationFromPrevious'] = $milestone['timestamp']->diffForHumans($previousTimestamp, true);
            } else {
                $milestone['durationFromPrevious'] = null;
            }
            if ($milestone['available']) {
                $previousTimestamp = $milestone['timestamp'];
            }
        }

        return $milestones;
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
