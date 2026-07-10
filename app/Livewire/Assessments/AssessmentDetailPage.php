<?php

namespace App\Livewire\Assessments;

use App\DTOs\AoiDto;
use App\DTOs\AssessmentDto;
use App\Repositories\AssessmentRepository;
use App\Repositories\GeospatialRepository;
use App\Services\GeoRisk\Exceptions\ApiException;
use App\Support\Breadcrumb;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class AssessmentDetailPage extends Component
{
    #[Locked]
    public string $assessmentId;

    public ?AssessmentDto $assessment = null;

    public ?AoiDto $aoi = null;

    public ?string $loadError = null;

    public ?string $flashMessage = null;

    // --- Wave 2 additions: Action Bar (Mark Ready / Cancel) ----------------
    public bool $showCancelPrompt = false;

    public string $cancelReason = '';

    public ?string $actionError = null;

    public function mount(string $assessmentId, AssessmentRepository $assessments, GeospatialRepository $geospatial): void
    {
        $this->assessmentId = $assessmentId;
        $this->loadAssessment($assessments, $geospatial);
    }

    private function loadAssessment(AssessmentRepository $assessments, GeospatialRepository $geospatial): void
    {
        $this->loadError = null;

        try {
            $this->assessment = $assessments->find($this->assessmentId);
            $this->aoi = $geospatial->currentAoi($this->assessmentId);
        } catch (ApiException $e) {
            $this->loadError = $e->getMessage();
        }
    }

    /**
     * The other end of MapCanvas's bridge (Wave 0 spec §7): a real
     * Livewire event, dispatched by App\Livewire\Shared\MapCanvas once a
     * polygon is drawn. This page decides what a drawn AOI *means* here
     * (persist it against this assessment) — MapCanvas itself never
     * calls GeospatialRepository.
     */
    #[On('geometry-drawn')]
    public function handleAoiDrawn(array $geojson, GeospatialRepository $geospatial): void
    {
        try {
            $this->aoi = $geospatial->defineAoi(
                assessmentId: $this->assessmentId,
                name: $this->assessment->name.' — AOI',
                geometry: $geojson,
            );
            $this->flashMessage = "AOI saved — version {$this->aoi->version}.";
        } catch (ApiException $e) {
            $this->flashMessage = null;
            $this->loadError = $e->getMessage();
        }
    }

    /** Action Bar — opens the shared ConfirmDialog (Wave 1) rather than building a new modal for this one action. */
    public function confirmMarkReady(): void
    {
        $this->dispatch(
            'open-confirm',
            title: 'Mark this assessment Ready?',
            body: 'This unlocks starting its workflow from the Workflow tab.',
            confirmEvent: 'mark-ready-confirmed',
            confirmLabel: 'Mark Ready',
        );
    }

    /** DRAFT -> READY, once ConfirmDialog reports back that the user confirmed. */
    #[On('mark-ready-confirmed')]
    public function markReady(AssessmentRepository $assessments): void
    {
        $this->actionError = null;

        try {
            $this->assessment = $assessments->markReady($this->assessmentId);
            $this->dispatch('toast', message: 'Assessment marked Ready.', severity: 'success');
        } catch (ApiException $e) {
            $this->actionError = $e->getMessage();
        }
    }

    public function openCancelPrompt(): void
    {
        $this->cancelReason = '';
        $this->actionError = null;
        $this->showCancelPrompt = true;
    }

    /** Action Bar — DRAFT/READY/RUNNING -> CANCELLED. The backend requires a non-empty reason. */
    public function cancel(AssessmentRepository $assessments): void
    {
        $this->actionError = null;

        if (trim($this->cancelReason) === '') {
            $this->actionError = 'A cancellation reason is required.';

            return;
        }

        try {
            $this->assessment = $assessments->cancel($this->assessmentId, $this->cancelReason);
            $this->showCancelPrompt = false;
            $this->dispatch('toast', message: 'Assessment cancelled.', severity: 'success');
        } catch (ApiException $e) {
            $this->actionError = $e->getMessage();
        }
    }

    /** The Workflow tab (WorkflowTimeline) dispatches this after start-workflow succeeds, so the header's status chip stays in sync. */
    #[On('assessment-status-changed')]
    public function syncAssessmentStatus(string $status): void
    {
        if ($this->assessment !== null) {
            $this->assessment = new AssessmentDto(
                id: $this->assessment->id,
                tenantId: $this->assessment->tenantId,
                name: $this->assessment->name,
                hazardType: $this->assessment->hazardType,
                status: \App\Enums\AssessmentStatus::from($status),
                createdBy: $this->assessment->createdBy,
                createdAt: $this->assessment->createdAt,
                updatedAt: $this->assessment->updatedAt,
                cancellationReason: $this->assessment->cancellationReason,
            );
        }
    }

    public function render()
    {
        return view('pages.assessments.detail')->layout('layouts.app', [
            'activeSection' => 'assessments',
            'breadcrumbs' => [
                new Breadcrumb('Assessments', route('assessments.index')),
                new Breadcrumb($this->assessment->name ?? 'Assessment'),
            ],
            'title' => ($this->assessment->name ?? 'Assessment').' — NOVA GeoRisk',
        ]);
    }
}
