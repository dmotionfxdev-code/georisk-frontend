<?php

namespace App\Livewire\Assessments;

use App\DTOs\AcquisitionJobDto;
use App\DTOs\DatasetSourceDto;
use App\Enums\AcquisitionFormat;
use App\Enums\DataProvider;
use App\Enums\PreprocessingStep;
use App\Enums\RemoteSensingSource;
use App\Enums\SpectralIndex;
use App\Repositories\DataAcquisitionRepository;
use App\Services\GeoRisk\Exceptions\ApiException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Wave 5 §4 — five steps, one Livewire component (AssessmentCreateWizard/
 * SamplingCampaignWizard's own precedent: a generic WizardShell still
 * isn't worth building for a third, differently-shaped wizard).
 *
 * Only *schedules* a job (POST /acquisition-jobs) — "Launch acquisition"
 * (the separate `actions/execute` call) happens back on the Jobs Queue,
 * matching the real backend's own two-step SCHEDULED -> RUNNING lifecycle
 * rather than collapsing it into one wizard action.
 */
class ScheduleAcquisitionWizard extends Component
{
    use WithFileUploads;

    #[Locked]
    public string $assessmentId;

    #[Locked]
    public ?string $aoiId = null;

    /** @var list<DatasetSourceDto> */
    #[Locked]
    public array $datasetSources = [];

    public int $step = 1;

    // Step 1 — Provider
    public string $provider = 'LOCAL_UPLOAD';

    // Step 2 — Dataset
    public string $datasetSourceId = '';

    public string $sourceReference = '';

    public string $format = 'GEOJSON';

    public string $declaredCrs = 'EPSG:4326';

    public $uploadedFile = null;

    // Step 3 — AOI (only meaningful for GOOGLE_EARTH_ENGINE)
    public bool $useAssessmentAoi = true;

    public string $remoteSensingSource = 'SENTINEL_2';

    public string $temporalStart = '';

    public string $temporalEnd = '';

    // Step 4 — Processing
    /** @var list<string> */
    public array $requestedPreprocessing = [];

    /** @var list<string> */
    public array $requestedIndices = [];

    public ?string $submitError = null;

    public function mount(string $assessmentId, ?string $aoiId, array $datasetSources, ?AcquisitionJobDto $retryFrom = null): void
    {
        $this->assessmentId = $assessmentId;
        $this->aoiId = $aoiId;
        $this->datasetSources = $datasetSources;

        if ($retryFrom !== null) {
            $this->provider = $retryFrom->provider->value;
            $this->datasetSourceId = $retryFrom->datasetSourceId;
            $this->sourceReference = $retryFrom->sourceReference;
            $this->format = $retryFrom->format->value;
            $this->declaredCrs = $retryFrom->declaredCrs;
            $this->remoteSensingSource = $retryFrom->remoteSensingSource?->value ?? $this->remoteSensingSource;
            $this->useAssessmentAoi = $retryFrom->aoiId !== null;
            $this->temporalStart = $retryFrom->temporalStart?->toDateString() ?? '';
            $this->temporalEnd = $retryFrom->temporalEnd?->toDateString() ?? '';
            $this->requestedPreprocessing = array_map(fn (PreprocessingStep $s) => $s->value, $retryFrom->requestedPreprocessing);
            $this->requestedIndices = array_map(fn (SpectralIndex $i) => $i->value, $retryFrom->requestedIndices);
        }
    }

    /** @return list<DataProvider> */
    public function providers(): array
    {
        return DataProvider::acquisitionCapable();
    }

    /** @return list<AcquisitionFormat> */
    public function formats(): array
    {
        return AcquisitionFormat::cases();
    }

    /** @return list<RemoteSensingSource> */
    public function remoteSensingSources(): array
    {
        return RemoteSensingSource::cases();
    }

    /** @return list<PreprocessingStep> */
    public function preprocessingSteps(): array
    {
        return PreprocessingStep::cases();
    }

    /** @return list<SpectralIndex> */
    public function spectralIndices(): array
    {
        return SpectralIndex::cases();
    }

    public function isGoogleEarthEngine(): bool
    {
        return $this->provider === DataProvider::GoogleEarthEngine->value;
    }

    public function isLocalUpload(): bool
    {
        return $this->provider === DataProvider::LocalUpload->value;
    }

    public function goToStep(int $step): void
    {
        if ($step >= 2 && $this->provider === '') {
            return;
        }

        if ($step >= 3 && ($this->datasetSourceId === '' || trim($this->sourceReference) === '')) {
            return;
        }

        $this->step = $step;
    }

    /**
     * Client-side mirror of the real backend guard — "GOOGLE_EARTH_ENGINE
     * acquisition jobs require an aoi_id" (InvalidAcquisitionJobError,
     * confirmed live against the running backend) — doesn't replace it,
     * just avoids an obvious round trip.
     */
    public function submit(DataAcquisitionRepository $repo): void
    {
        $this->submitError = null;

        if ($this->datasetSourceId === '') {
            $this->submitError = 'Choose a dataset source.';

            return;
        }

        if (trim($this->sourceReference) === '') {
            $this->submitError = 'Source reference is required.';

            return;
        }

        if ($this->isGoogleEarthEngine() && ($this->aoiId === null || ! $this->useAssessmentAoi)) {
            $this->submitError = 'Google Earth Engine jobs require this assessment\'s AOI — define one on the AOI tab first.';

            return;
        }

        $rawContentBase64 = null;
        if ($this->isLocalUpload()) {
            if ($this->uploadedFile === null) {
                $this->submitError = 'Choose a file to upload.';

                return;
            }
            $rawContentBase64 = base64_encode($this->uploadedFile->get());
        }

        try {
            $job = $repo->scheduleAcquisitionJob(
                provider: DataProvider::from($this->provider),
                sourceReference: $this->sourceReference,
                format: AcquisitionFormat::from($this->format),
                datasetSourceId: $this->datasetSourceId,
                declaredCrs: $this->declaredCrs,
                rawContentBase64: $rawContentBase64,
                remoteSensingSource: $this->isGoogleEarthEngine() ? RemoteSensingSource::from($this->remoteSensingSource) : null,
                aoiId: $this->isGoogleEarthEngine() && $this->useAssessmentAoi ? $this->aoiId : null,
                temporalStart: $this->temporalStart !== '' ? $this->temporalStart.'T00:00:00' : null,
                temporalEnd: $this->temporalEnd !== '' ? $this->temporalEnd.'T00:00:00' : null,
                requestedPreprocessing: array_map(PreprocessingStep::from(...), $this->requestedPreprocessing),
                requestedIndices: array_map(SpectralIndex::from(...), $this->requestedIndices),
            );
        } catch (ApiException $e) {
            // Honest rejection, verbatim — e.g. the real "requires an
            // aoi_id" guard, or an unsupported provider/format combination.
            $this->submitError = $e->getMessage();

            return;
        }

        $this->dispatch('toast', message: "Acquisition job for \"{$job->sourceReference}\" scheduled.", severity: 'success');
        $this->dispatch('acquisition-job-scheduled');
    }

    public function cancel(): void
    {
        $this->dispatch('acquisition-wizard-cancelled');
    }

    public function render()
    {
        return view('pages.assessments.schedule-acquisition-wizard');
    }
}
