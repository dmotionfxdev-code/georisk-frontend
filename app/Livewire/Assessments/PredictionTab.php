<?php

namespace App\Livewire\Assessments;

use App\DTOs\CorrelationPairDto;
use App\DTOs\PredictionRunDto;
use App\DTOs\PredictorVariableDto;
use App\DTOs\SamplingCampaignDto;
use App\DTOs\VariableSelectionDto;
use App\Enums\HazardType;
use App\Enums\PredictionMethod;
use App\Repositories\DataAcquisitionRepository;
use App\Repositories\PredictionRepository;
use App\Repositories\SamplingRepository;
use App\Services\GeoRisk\Exceptions\ApiException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Wave 6 — Prediction & Model Analysis. One feature component owning
 * Variable Selection + Correlation + MLR + Prediction History + Result
 * Details (same "these all cross-reference the same loaded lists"
 * reasoning as Wave 4's HazardAnalysisTab and Wave 5's DatasetsTab —
 * a run references a variable_selection_id and sampling_campaign_id,
 * the history table needs both, so splitting these into separately
 * lazy-loaded components would just mean re-fetching the same data).
 *
 * There is no list-all route for VariableSelections (only create/get-by-
 * id/confirm) — this component tracks whichever selection it just
 * created and confirmed as `$currentSelection`, the same "create then
 * use it" flow the real API itself supports, rather than pretending a
 * selection browser exists.
 */
class PredictionTab extends Component
{
    #[Locked]
    public string $assessmentId;

    #[Locked]
    public ?HazardType $hazardType = null;

    public bool $loaded = false;

    public ?string $loadError = null;

    /** @var list<PredictorVariableDto> */
    public array $predictorVariables = [];

    /** @var list<SamplingCampaignDto> */
    public array $samplingCampaigns = [];

    /** @var list<PredictionRunDto> */
    public array $predictionRuns = [];

    // --- Variable Selection (spec §2) ---
    public string $selectionName = '';

    /** @var list<string> */
    public array $selectedVariableIds = [];

    public ?VariableSelectionDto $currentSelection = null;

    public ?string $selectionError = null;

    // --- Run Prediction ---
    public string $selectedCampaignId = '';

    public string $correlationMethod = 'PEARSON_CORRELATION';

    public ?string $runError = null;

    public function mount(string $assessmentId, ?HazardType $hazardType = null): void
    {
        $this->assessmentId = $assessmentId;
        $this->hazardType = $hazardType;
    }

    /** Triggered by wire:init — the first real fetch happens after the initial paint, not blocking it. */
    public function load(DataAcquisitionRepository $dataAcquisition, SamplingRepository $sampling, PredictionRepository $prediction): void
    {
        $this->loadError = null;

        try {
            $this->predictorVariables = $dataAcquisition->listPredictorVariables();
            $this->samplingCampaigns = $sampling->list($this->assessmentId);
            $this->predictionRuns = $prediction->list($this->assessmentId);
        } catch (ApiException $e) {
            $this->loadError = $e->getMessage();

            return;
        }

        $this->loaded = true;
    }

    /** @return array<string, list<PredictorVariableDto>> grouped by category, in first-seen order. */
    public function variablesByCategory(): array
    {
        $groups = [];
        foreach ($this->predictorVariables as $variable) {
            $groups[$variable->category->value][] = $variable;
        }

        return $groups;
    }

    public function toggleVariable(string $variableId): void
    {
        if (in_array($variableId, $this->selectedVariableIds, true)) {
            $this->selectedVariableIds = array_values(array_diff($this->selectedVariableIds, [$variableId]));

            return;
        }

        $this->selectedVariableIds[] = $variableId;
    }

    /** Only GENERATED campaigns have sample points a prediction can actually run against (SamplingCampaignReader's own real guard). */
    public function generatedSamplingCampaigns(): array
    {
        return array_values(array_filter($this->samplingCampaigns, fn (SamplingCampaignDto $c) => $c->status->value === 'GENERATED'));
    }

    /** Creates, then immediately confirms — RunPredictionHandler refuses to run against anything but a CONFIRMED selection. */
    public function createAndConfirmSelection(DataAcquisitionRepository $dataAcquisition): void
    {
        $this->selectionError = null;

        if (trim($this->selectionName) === '') {
            $this->selectionError = 'Name is required.';

            return;
        }

        if (count($this->selectedVariableIds) === 0) {
            $this->selectionError = 'Select at least one predictor variable.';

            return;
        }

        try {
            $selection = $dataAcquisition->createVariableSelection($this->selectionName, $this->hazardType, $this->selectedVariableIds);
            $this->currentSelection = $dataAcquisition->confirmVariableSelection($selection->id);
        } catch (ApiException $e) {
            $this->selectionError = $e->getMessage();

            return;
        }

        $this->dispatch('toast', message: "Variable selection \"{$this->currentSelection->name}\" confirmed.", severity: 'success');
    }

    public function selectedVariables(): array
    {
        return array_values(array_filter($this->predictorVariables, fn (PredictorVariableDto $v) => in_array($v->id, $this->selectedVariableIds, true)));
    }

    private function runPrediction(PredictionMethod $method, PredictionRepository $prediction): void
    {
        $this->runError = null;

        if ($this->currentSelection === null) {
            $this->runError = 'Confirm a variable selection first.';

            return;
        }

        if ($this->selectedCampaignId === '') {
            $this->runError = 'Choose a sampling campaign first.';

            return;
        }

        try {
            $run = $prediction->run($this->assessmentId, $this->currentSelection->id, $this->selectedCampaignId, $method);
        } catch (ApiException $e) {
            // Genuinely rare — the handler catches its own domain guards
            // and returns a FAILED PredictionRun instead of an HTTP error;
            // this only fires for something outside that (e.g. a 404 on
            // the assessment itself).
            $this->runError = $e->getMessage();

            return;
        }

        array_unshift($this->predictionRuns, $run);

        if ($run->status->value === 'COMPLETED') {
            $this->dispatch('toast', message: ucfirst(strtolower($method->label())).' completed.', severity: 'success');
        } else {
            $this->dispatch('toast', message: 'Prediction run failed: '.$run->error, severity: 'error');
        }
    }

    public function runCorrelation(PredictionRepository $prediction): void
    {
        $this->runPrediction(PredictionMethod::from($this->correlationMethod), $prediction);
    }

    public function runMlr(PredictionRepository $prediction): void
    {
        $this->runPrediction(PredictionMethod::MultipleLinearRegression, $prediction);
    }

    /** @return list<PredictionMethod> */
    public function correlationMethods(): array
    {
        return PredictionMethod::correlationMethods();
    }

    /** Prediction History's own "Latest Result" column (spec §1) — a short, real-data summary, not a duplicate of the full drawer. */
    public function resultSummary(PredictionRunDto $run): string
    {
        if ($run->status->value === 'FAILED') {
            return $run->error ?? 'Failed';
        }

        if ($run->isCorrelation()) {
            return count($run->correlationPairs ?? []).' pair(s) computed';
        }

        return $run->rSquared !== null ? 'R² = '.number_format($run->rSquared, 4) : '—';
    }

    /**
     * A real, complete correlation matrix built from this run's own pairs
     * (spec §3: "Correlation Matrix") — self-correlation (the diagonal)
     * is always 1.0 by definition, not a fabricated value; every
     * off-diagonal cell comes straight from `correlation_pairs`.
     *
     * @return array{codes: list<string>, cells: array<string, array<string, ?CorrelationPairDto>>}
     */
    public function correlationMatrix(PredictionRunDto $run): array
    {
        $codes = $run->modelMetadata?->predictorVariableCodes ?? [];
        $lookup = [];
        foreach ($run->correlationPairs ?? [] as $pair) {
            $lookup[$pair->variableA][$pair->variableB] = $pair;
            $lookup[$pair->variableB][$pair->variableA] = $pair;
        }

        $cells = [];
        foreach ($codes as $rowCode) {
            foreach ($codes as $colCode) {
                $cells[$rowCode][$colCode] = $rowCode === $colCode ? null : ($lookup[$rowCode][$colCode] ?? null);
            }
        }

        return ['codes' => $codes, 'cells' => $cells];
    }

    public function render()
    {
        return view('pages.assessments.prediction-tab');
    }
}
