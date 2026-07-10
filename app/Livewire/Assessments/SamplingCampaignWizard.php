<?php

namespace App\Livewire\Assessments;

use App\Enums\AllocationMethod;
use App\Enums\OutputFormat;
use App\Enums\SamplingMethod;
use App\Repositories\SamplingRepository;
use App\Services\GeoRisk\Exceptions\ApiException;
use App\Support\SamplingBounds;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Wave 3 §3 — three steps, one Livewire component, mirroring
 * AssessmentCreateWizard's own reasoning (Wave 2): a generic WizardShell
 * still isn't worth building for a second, differently-shaped wizard.
 *
 * This only ever creates a DRAFT campaign (POST /sampling-campaigns).
 * Generating the actual sample points is a separate backend action
 * (`actions/generate-points`) surfaced on SamplingCampaignDetails, not
 * here — conflating the two would misrepresent the real DRAFT ->
 * GENERATED lifecycle as a single step.
 */
class SamplingCampaignWizard extends Component
{
    #[Locked]
    public string $assessmentId;

    #[Locked]
    public ?string $aoiId = null;

    public int $step = 1;

    // Step 1 — Basic Info & Method
    public string $name = '';

    public string $method = 'SIMPLE_RANDOM';

    // Step 2 — Strategy
    public int $sampleSize = SamplingBounds::DEFAULT_SAMPLE_SIZE;

    public string $allocationMethod = 'PROPORTIONAL';

    /** @var list<string> */
    public array $outputFormats = ['GEOJSON'];

    /** @var list<array{label: string, proportion: float}> */
    public array $strata = [];

    public ?string $submitError = null;

    public function mount(string $assessmentId, ?string $aoiId): void
    {
        $this->assessmentId = $assessmentId;
        $this->aoiId = $aoiId;
    }

    /** @return list<SamplingMethod> */
    public function methods(): array
    {
        return SamplingMethod::cases();
    }

    /** @return list<AllocationMethod> */
    public function allocationMethods(): array
    {
        return AllocationMethod::cases();
    }

    /** @return list<OutputFormat> */
    public function outputFormatOptions(): array
    {
        return OutputFormat::cases();
    }

    public function requiresStrata(): bool
    {
        return SamplingMethod::from($this->method)->requiresStrata();
    }

    public function addStratum(): void
    {
        $this->strata[] = ['label' => '', 'proportion' => 0.0];
    }

    public function removeStratum(int $index): void
    {
        unset($this->strata[$index]);
        $this->strata = array_values($this->strata);
    }

    public function goToStep(int $step): void
    {
        if ($step >= 2 && trim($this->name) === '') {
            return;
        }

        $this->step = $step;
    }

    /**
     * Client-side mirror of ConfigureSamplingCampaignHandler's own guard
     * (STRATIFIED_RANDOM requires non-empty strata) — doesn't replace the
     * backend check, just avoids a round trip for the obvious case.
     */
    public function submit(SamplingRepository $sampling): void
    {
        $this->submitError = null;

        if ($this->aoiId === null) {
            $this->submitError = 'This assessment has no AOI defined yet — define one on the AOI tab first.';

            return;
        }

        if (trim($this->name) === '') {
            $this->submitError = 'Name is required.';

            return;
        }

        if ($this->sampleSize < SamplingBounds::MIN_SAMPLE_SIZE || $this->sampleSize > SamplingBounds::MAX_SAMPLE_SIZE) {
            $this->submitError = sprintf(
                'Sample size must be between %d and %d.',
                SamplingBounds::MIN_SAMPLE_SIZE,
                SamplingBounds::MAX_SAMPLE_SIZE,
            );

            return;
        }

        if ($this->requiresStrata() && count($this->strata) === 0) {
            $this->submitError = 'Stratified random sampling requires at least one stratum.';

            return;
        }

        try {
            $campaign = $sampling->create(
                assessmentId: $this->assessmentId,
                aoiId: $this->aoiId,
                name: $this->name,
                method: SamplingMethod::from($this->method),
                sampleSize: $this->sampleSize,
                strata: $this->requiresStrata() ? $this->strata : [],
                allocationMethod: AllocationMethod::from($this->allocationMethod),
                outputFormats: array_map(OutputFormat::from(...), $this->outputFormats),
            );
        } catch (ApiException $e) {
            // Honest rejection, verbatim — e.g. proportions the backend
            // rejects, or an AOI that no longer exists.
            $this->submitError = $e->getMessage();

            return;
        }

        $this->dispatch('toast', message: "Sampling campaign \"{$campaign->name}\" created.", severity: 'success');
        $this->dispatch('sampling-campaign-saved');
        $this->dispatch('sampling-campaign-selected', campaignId: $campaign->id);
    }

    public function render()
    {
        return view('pages.assessments.sampling-campaign-wizard');
    }
}
