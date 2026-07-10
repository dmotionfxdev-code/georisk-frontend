<?php

namespace App\Livewire\Assessments;

use App\DTOs\AssessmentWorkflowDto;
use App\DTOs\StageResultDto;
use App\Enums\HazardType;
use App\Enums\StageType;
use App\Repositories\AnalysisRepository;
use App\Repositories\AssessmentRepository;
use App\Services\GeoRisk\Exceptions\ApiException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Wave 4 — the Hazard Analysis tab. One single generic screen for every
 * hazard type (spec §1): it never branches into a separate FIRAS page or
 * WRRAS page — it just renders whatever StageResults the real API
 * returns for this assessment's own `hazard_type`, using $hazardType only
 * to label which analysis system produced them
 * (`HazardType::analysisSystemLabel()`). Lazy `wire:init="load"`, same
 * reasoning as WorkflowTimeline/AoiVersionHistory/SamplingCampaignList:
 * its own fetch, not the parent's mount().
 */
class HazardAnalysisTab extends Component
{
    #[Locked]
    public string $assessmentId;

    #[Locked]
    public HazardType $hazardType;

    /** Passed straight through to MapCanvas (display mode) for the Map Integration panel (spec §8) — already loaded by the parent. */
    public ?array $aoiGeometry = null;

    public bool $loaded = false;

    public ?string $loadError = null;

    /** @var list<StageResultDto> every version, every stage — grouped/filtered for display in the Blade view. */
    public array $stageResults = [];

    public ?AssessmentWorkflowDto $workflow = null;

    /** The five real hazard-strategy stages (spec §2) — VALIDATION and WRRAS's three optional supporting stages are out of scope for this tab. */
    private const DISPLAY_STAGES = [
        StageType::Hazard,
        StageType::Exposure,
        StageType::Vulnerability,
        StageType::Risk,
        StageType::Resilience,
    ];

    public function mount(string $assessmentId, HazardType $hazardType, ?array $aoiGeometry = null): void
    {
        $this->assessmentId = $assessmentId;
        $this->hazardType = $hazardType;
        $this->aoiGeometry = $aoiGeometry;
    }

    /** Triggered by wire:init — the first real fetch happens after the initial paint, not blocking it. */
    public function load(AnalysisRepository $analysis, AssessmentRepository $assessments): void
    {
        $this->loadError = null;

        try {
            $this->stageResults = $analysis->list($this->assessmentId);
            $this->workflow = $assessments->getWorkflow($this->assessmentId);
        } catch (ApiException $e) {
            $this->loadError = $e->getMessage();

            return;
        }

        $this->loaded = true;
    }

    /** Re-fetch when the Workflow tab starts a workflow or advances a stage, so a freshly-computed result shows up here without a manual reload. */
    #[On('assessment-status-changed')]
    public function refresh(AnalysisRepository $analysis, AssessmentRepository $assessments): void
    {
        if ($this->loaded) {
            $this->load($analysis, $assessments);
        }
    }

    /** @return list<StageType> */
    public function displayStages(): array
    {
        return self::DISPLAY_STAGES;
    }

    /** The latest (highest-version) StageResult for a given stage, or null if that stage hasn't computed anything yet. */
    public function latestForStage(StageType $stageType): ?StageResultDto
    {
        $matching = array_values(array_filter(
            $this->stageResults,
            fn (StageResultDto $r) => $r->stageType === $stageType,
        ));

        if ($matching === []) {
            return null;
        }

        usort($matching, fn (StageResultDto $a, StageResultDto $b) => $a->version <=> $b->version);

        return end($matching);
    }

    public function riskResult(): ?StageResultDto
    {
        return $this->latestForStage(StageType::Risk);
    }

    public function resilienceResult(): ?StageResultDto
    {
        return $this->latestForStage(StageType::Resilience);
    }

    public function render()
    {
        return view('pages.assessments.hazard-analysis-tab');
    }
}
