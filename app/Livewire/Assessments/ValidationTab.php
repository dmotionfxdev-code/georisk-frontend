<?php

namespace App\Livewire\Assessments;

use App\DTOs\PredictionRunDto;
use App\DTOs\StageResultDto;
use App\DTOs\ValidationRunDto;
use App\Enums\SubjectType;
use App\Repositories\AnalysisRepository;
use App\Repositories\PredictionRepository;
use App\Repositories\ValidationRepository;
use App\Services\GeoRisk\Exceptions\ApiException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Wave 7 — Validation Module. One feature component owning both
 * Classification and Regression validation, Validation History, and the
 * Result Details drawer (same all-in-one reasoning as Waves 4/5/6).
 *
 * Regression validation is the real Prediction Context integration (spec
 * §7): it only ever runs against one of this assessment's own real,
 * COMPLETED, MULTIPLE_LINEAR_REGRESSION PredictionRuns (Wave 6) — the
 * composition root adopts that run's already-computed fit statistics
 * directly. Classification validation, by contrast, always resolves
 * against the real API's fixed stub dataset regardless of subject
 * chosen (no real StageResult/Prediction ground-truth resolver exists
 * for it yet) — this component still lets the user pick a real
 * Analysis StageResult as the honest, meaningful subject reference, and
 * says plainly that the backend doesn't use it computationally yet.
 */
class ValidationTab extends Component
{
    #[Locked]
    public string $assessmentId;

    public bool $loaded = false;

    public ?string $loadError = null;

    /** @var list<ValidationRunDto> */
    public array $validationRuns = [];

    public ?string $cursor = null;

    public bool $hasMore = false;

    /** @var list<StageResultDto> */
    public array $stageResults = [];

    /** @var list<PredictionRunDto> */
    public array $predictionRuns = [];

    public string $classificationSubjectId = '';

    public string $selectedPredictionRunId = '';

    public ?string $runError = null;

    public function mount(string $assessmentId): void
    {
        $this->assessmentId = $assessmentId;
    }

    /** Triggered by wire:init — the first real fetch happens after the initial paint, not blocking it. */
    public function load(ValidationRepository $validation, AnalysisRepository $analysis, PredictionRepository $prediction): void
    {
        $this->loadError = null;

        try {
            $page = $validation->list($this->assessmentId);
            $this->validationRuns = $page->data;
            $this->cursor = $page->nextCursor;
            $this->hasMore = $page->hasMore;
            $this->stageResults = $analysis->list($this->assessmentId);
            $this->predictionRuns = $prediction->list($this->assessmentId);
        } catch (ApiException $e) {
            $this->loadError = $e->getMessage();

            return;
        }

        $this->loaded = true;
    }

    public function loadMore(ValidationRepository $validation): void
    {
        if ($this->cursor === null) {
            return;
        }

        try {
            $page = $validation->list($this->assessmentId, $this->cursor);
        } catch (ApiException $e) {
            $this->loadError = $e->getMessage();

            return;
        }

        $this->validationRuns = [...$this->validationRuns, ...$page->data];
        $this->cursor = $page->nextCursor;
        $this->hasMore = $page->hasMore;
    }

    /** Only a COMPLETED Multiple Linear Regression run is a legal Regression validation subject (the real composition-root guard). */
    public function completedMlrRuns(): array
    {
        return array_values(array_filter(
            $this->predictionRuns,
            fn (PredictionRunDto $r) => $r->status->value === 'COMPLETED' && $r->method->value === 'MULTIPLE_LINEAR_REGRESSION',
        ));
    }

    public function runClassification(ValidationRepository $validation): void
    {
        $this->runError = null;

        if ($this->classificationSubjectId === '') {
            $this->runError = 'Choose a stage result to reference first.';

            return;
        }

        try {
            $run = $validation->runClassification($this->assessmentId, $this->classificationSubjectId, SubjectType::StageResult);
        } catch (ApiException $e) {
            $this->runError = $e->getMessage();

            return;
        }

        array_unshift($this->validationRuns, $run);
        $this->dispatch('toast', message: 'Classification validation '.strtolower($run->status->label()).'.', severity: $run->status->value === 'COMPLETED' ? 'success' : 'error');
    }

    public function runRegression(ValidationRepository $validation): void
    {
        $this->runError = null;

        if ($this->selectedPredictionRunId === '') {
            $this->runError = 'Choose a completed MLR prediction run first.';

            return;
        }

        try {
            $run = $validation->runRegression($this->assessmentId, $this->selectedPredictionRunId);
        } catch (ApiException $e) {
            $this->runError = $e->getMessage();

            return;
        }

        array_unshift($this->validationRuns, $run);

        if ($run->status->value === 'COMPLETED') {
            $this->dispatch('toast', message: 'Regression validation completed.', severity: 'success');
        } else {
            $this->dispatch('toast', message: 'Regression validation failed: '.$run->error, severity: 'error');
        }
    }

    public function render()
    {
        return view('pages.assessments.validation-tab');
    }
}
