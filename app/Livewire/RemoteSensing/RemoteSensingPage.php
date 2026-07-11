<?php

namespace App\Livewire\RemoteSensing;

use App\DTOs\AcquisitionJobDto;
use App\DTOs\AssessmentDto;
use App\DTOs\DatasetSourceDto;
use App\Enums\AcquisitionFormat;
use App\Enums\AcquisitionJobStatus;
use App\Enums\DataProvider;
use App\Enums\PreprocessingStep;
use App\Enums\RemoteSensingSource;
use App\Enums\SpectralIndex;
use App\Repositories\AssessmentRepository;
use App\Repositories\DataAcquisitionRepository;
use App\Repositories\GeospatialRepository;
use App\Services\GeoRisk\Exceptions\ApiException;
use App\Support\SatelliteCatalog;
use Carbon\CarbonImmutable;
use Livewire\Component;

/**
 * Wave 11 — the dedicated "Remote Sensing" module (spec §1-8), reached
 * from the sidebar's "Data Acquisition" nav item (previously an
 * unavailable placeholder every wave since Wave 0). Five tabs, one
 * component — same reasoning as every other all-in-one feature component
 * this app already uses (HazardAnalysisTab, DatasetsTab,
 * NotificationCenterPage): the tabs all read the same already-loaded
 * tenant-wide `AcquisitionJob`/`DatasetSource` lists.
 *
 * Deliberately does NOT reuse the per-assessment `ScheduleAcquisitionWizard`
 * — that component's generality (5 providers, LOCAL_UPLOAD file step,
 * dataset-source creation) is overkill for what this module needs (one
 * provider, GOOGLE_EARTH_ENGINE, driven by a chosen assessment's AOI), and
 * inlining a focused GEE-only form here touches zero existing, tested
 * Wave 5 code.
 *
 * Several spec requirements name a capability the real backend does not
 * expose at all (a live per-scene catalog, a raster/thumbnail preview, a
 * runtime credentials-config endpoint, a dataset re-download endpoint,
 * a numeric cloud-cover percentage, a byte-size/storage field). Every one
 * of those gaps is disclosed directly in the relevant tab's own markup
 * rather than silently faked — see this wave's report for the full,
 * itemized confirmation.
 */
class RemoteSensingPage extends Component
{
    public string $tab = 'dashboard';

    public bool $loaded = false;

    public ?string $loadError = null;

    /** @var list<AcquisitionJobDto> */
    public array $jobs = [];

    /** @var list<DatasetSourceDto> */
    public array $datasetSources = [];

    /** @var list<AssessmentDto> */
    public array $assessmentOptions = [];

    // --- Acquire & Preview ---
    public string $acquireAssessmentId = '';

    public ?string $acquireAoiId = null;

    public ?string $acquireAoiError = null;

    public string $acquireRemoteSensingSource = 'SENTINEL_2';

    public string $acquireTemporalStart = '';

    public string $acquireTemporalEnd = '';

    public bool $acquireUseComparisonWindow = false;

    public string $acquireComparisonStart = '';

    public string $acquireComparisonEnd = '';

    /** @var list<string> */
    public array $acquireRequestedPreprocessing = ['CLOUD_MASKING', 'RADIOMETRIC_CORRECTION', 'AOI_CLIPPING'];

    /** @var list<string> */
    public array $acquireRequestedIndices = ['NDVI'];

    public ?string $acquireError = null;

    public ?AcquisitionJobDto $acquireResultJob = null;

    // --- Configuration / Test Connectivity ---
    public string $testAssessmentId = '';

    public ?string $testAoiId = null;

    public ?string $testAoiError = null;

    public ?string $testError = null;

    public ?AcquisitionJobDto $testResultJob = null;

    // --- History ---
    public string $historyStatusFilter = '';

    public string $historySourceFilter = '';

    public string $historySearch = '';

    public int $historyPerPage = 20;

    public int $historyPage = 1;

    /** Triggered by wire:init — the first real fetch happens after the initial paint, not blocking it. */
    public function load(DataAcquisitionRepository $repo, AssessmentRepository $assessments): void
    {
        $this->loadError = null;

        try {
            $this->jobs = $repo->listAcquisitionJobs();
            $this->datasetSources = $repo->listDatasetSources();
            $this->assessmentOptions = $assessments->list()->data;
        } catch (ApiException $e) {
            $this->loadError = $e->getMessage();

            return;
        }

        $this->loaded = true;
    }

    public function switchTab(string $tab): void
    {
        $this->tab = $tab;
        $this->acquireError = null;
        $this->testError = null;
    }

    /** The real, already-registered GOOGLE_EARTH_ENGINE DatasetSource, if any — every AcquisitionJob requires one. */
    public function geeDatasetSourceId(): ?string
    {
        foreach ($this->datasetSources as $source) {
            if ($source->provider === DataProvider::GoogleEarthEngine) {
                return $source->id;
            }
        }

        return null;
    }

    public function registerGeeDatasetSource(DataAcquisitionRepository $repo): void
    {
        try {
            $source = $repo->createDatasetSource(
                'Google Earth Engine',
                DataProvider::GoogleEarthEngine,
                'Registered from the Remote Sensing module (Wave 11).',
            );
        } catch (ApiException $e) {
            $this->acquireError = $e->getMessage();

            return;
        }

        $this->datasetSources = [...$this->datasetSources, $source];
        $this->dispatch('toast', message: 'Google Earth Engine dataset source registered.', severity: 'success');
    }

    // ================= Dashboard (spec §6) — all computed client-side
    // from the real, already-loaded tenant-wide job/dataset-source lists.

    /** @return list<AcquisitionJobDto> */
    public function recentAcquisitions(int $limit = 8): array
    {
        $sorted = $this->jobs;
        usort($sorted, fn (AcquisitionJobDto $a, AcquisitionJobDto $b) => $b->scheduledAt <=> $a->scheduledAt);

        return array_slice($sorted, 0, $limit);
    }

    /** @return list<AcquisitionJobDto> real jobs not yet finished — the closest real analog to a "processing queue" this synchronous backend has. */
    public function processingQueue(): array
    {
        return array_values(array_filter(
            $this->jobs,
            fn (AcquisitionJobDto $j) => in_array($j->status, [AcquisitionJobStatus::Scheduled, AcquisitionJobStatus::Running], true),
        ));
    }

    /** @return list<AcquisitionJobDto> real completed Google Earth Engine jobs, newest first. */
    public function latestImagery(int $limit = 5): array
    {
        $completed = array_values(array_filter(
            $this->jobs,
            fn (AcquisitionJobDto $j) => $j->provider === DataProvider::GoogleEarthEngine && $j->status === AcquisitionJobStatus::Completed,
        ));
        usort($completed, fn (AcquisitionJobDto $a, AcquisitionJobDto $b) => $b->completedAt <=> $a->completedAt);

        return array_slice($completed, 0, $limit);
    }

    /**
     * "Cloud coverage" (spec §6) — the real backend never returns a
     * numeric cloud-cover percentage for a composite (confirmed in
     * `gee_connector.py`), so this widget honestly reports the real
     * count of completed jobs eligible for cloud masking vs. how many
     * actually had it applied, never a fabricated percentage.
     *
     * @return array{eligible: int, applied: int}
     */
    public function cloudMaskingSummary(): array
    {
        $eligible = array_values(array_filter(
            $this->jobs,
            fn (AcquisitionJobDto $j) => $j->status === AcquisitionJobStatus::Completed
                && $j->remoteSensingSource !== null
                && SatelliteCatalog::isCloudMaskable($j->remoteSensingSource),
        ));
        $applied = array_filter($eligible, fn (AcquisitionJobDto $j) => in_array(PreprocessingStep::CloudMasking, $j->appliedPreprocessing, true));

        return ['eligible' => count($eligible), 'applied' => count($applied)];
    }

    /** @return array<string,int> real completed-job counts per RemoteSensingSource. */
    public function datasetUsageBySource(): array
    {
        $counts = [];
        foreach (RemoteSensingSource::cases() as $source) {
            $counts[$source->value] = 0;
        }
        foreach ($this->jobs as $job) {
            if ($job->status === AcquisitionJobStatus::Completed && $job->remoteSensingSource !== null) {
                $counts[$job->remoteSensingSource->value]++;
            }
        }

        return $counts;
    }

    /** @return array{total: int, completed: int, failed: int} */
    public function geeJobCounts(): array
    {
        $gee = array_values(array_filter($this->jobs, fn (AcquisitionJobDto $j) => $j->provider === DataProvider::GoogleEarthEngine));

        return [
            'total' => count($gee),
            'completed' => count(array_filter($gee, fn (AcquisitionJobDto $j) => $j->status === AcquisitionJobStatus::Completed)),
            'failed' => count(array_filter($gee, fn (AcquisitionJobDto $j) => $j->status === AcquisitionJobStatus::Failed)),
        ];
    }

    // ================= Satellite Catalog (spec §1)

    /** @return array<int, array{source: RemoteSensingSource, mission: string, collectionAssetId: string, resolutionMetres: int, processingLevel: string, coverage: string, cloudMaskable: bool, atmosphericallyCorrected: bool, computableIndices: list<SpectralIndex>}> */
    public function catalogRows(): array
    {
        return SatelliteCatalog::rows();
    }

    /**
     * "Availability" — real, derived the same honest way Wave 5's
     * `DatasetsTab::providerStatuses()` already does (no dedicated
     * provider-health endpoint exists): from the most recent real
     * GOOGLE_EARTH_ENGINE job's own outcome, not a live check.
     *
     * @return array{state: string, detail: string}
     */
    public function geeAvailability(): array
    {
        $geeJobs = array_values(array_filter($this->jobs, fn (AcquisitionJobDto $j) => $j->provider === DataProvider::GoogleEarthEngine));

        if ($geeJobs === []) {
            return ['state' => 'unknown', 'detail' => 'No Google Earth Engine acquisition has been attempted yet in this tenant.'];
        }

        usort($geeJobs, fn (AcquisitionJobDto $a, AcquisitionJobDto $b) => $a->scheduledAt <=> $b->scheduledAt);
        $latest = end($geeJobs);

        return match (true) {
            $latest->status === AcquisitionJobStatus::Completed => ['state' => 'configured', 'detail' => 'Most recent real Google Earth Engine job completed successfully.'],
            $latest->status === AcquisitionJobStatus::Failed && $latest->looksLikeProviderNotConfigured() => ['state' => 'not_configured', 'detail' => (string) $latest->error],
            $latest->status === AcquisitionJobStatus::Failed => ['state' => 'error', 'detail' => (string) $latest->error],
            default => ['state' => 'pending', 'detail' => 'Most recent job is still '.$latest->status->label().'.'],
        };
    }

    public function lastAcquiredAt(RemoteSensingSource $source): ?CarbonImmutable
    {
        $matching = array_values(array_filter(
            $this->jobs,
            fn (AcquisitionJobDto $j) => $j->remoteSensingSource === $source && $j->status === AcquisitionJobStatus::Completed,
        ));
        if ($matching === []) {
            return null;
        }
        usort($matching, fn (AcquisitionJobDto $a, AcquisitionJobDto $b) => $b->completedAt <=> $a->completedAt);

        return $matching[0]->completedAt;
    }

    // ================= Acquire & Preview (spec §3, §4)

    public function updatedAcquireAssessmentId(GeospatialRepository $geo): void
    {
        [$this->acquireAoiId, $this->acquireAoiError] = $this->resolveAoi($geo, $this->acquireAssessmentId);
    }

    public function updatedTestAssessmentId(GeospatialRepository $geo): void
    {
        [$this->testAoiId, $this->testAoiError] = $this->resolveAoi($geo, $this->testAssessmentId);
    }

    /** @return array{0: ?string, 1: ?string} [aoiId, error] */
    private function resolveAoi(GeospatialRepository $geo, string $assessmentId): array
    {
        if ($assessmentId === '') {
            return [null, null];
        }

        try {
            $aoi = $geo->currentAoi($assessmentId);
        } catch (ApiException $e) {
            return [null, $e->getMessage()];
        }

        if ($aoi === null) {
            return [null, 'This assessment has no AOI defined yet — define one on its AOI tab first.'];
        }

        return [$aoi->id, null];
    }

    /** @return list<SpectralIndex> */
    public function computableIndicesForAcquireSource(): array
    {
        return SatelliteCatalog::computableIndices(RemoteSensingSource::from($this->acquireRemoteSensingSource));
    }

    public function submitAcquisition(DataAcquisitionRepository $repo): void
    {
        $this->acquireError = null;
        $this->acquireResultJob = null;

        if ($this->acquireAoiId === null) {
            $this->acquireError = 'Choose an assessment with a real AOI first.';

            return;
        }

        $datasetSourceId = $this->geeDatasetSourceId();
        if ($datasetSourceId === null) {
            $this->acquireError = 'Register a Google Earth Engine dataset source first (below).';

            return;
        }

        if (trim($this->acquireTemporalStart) === '' || trim($this->acquireTemporalEnd) === '') {
            $this->acquireError = 'Choose a date range.';

            return;
        }

        $source = RemoteSensingSource::from($this->acquireRemoteSensingSource);

        try {
            $job = $repo->scheduleAcquisitionJob(
                provider: DataProvider::GoogleEarthEngine,
                sourceReference: $source->label().' acquisition '.now()->toISOString(),
                format: AcquisitionFormat::GeoTiff,
                datasetSourceId: $datasetSourceId,
                remoteSensingSource: $source,
                aoiId: $this->acquireAoiId,
                temporalStart: $this->acquireTemporalStart.'T00:00:00',
                temporalEnd: $this->acquireTemporalEnd.'T00:00:00',
                comparisonTemporalStart: $this->acquireUseComparisonWindow && trim($this->acquireComparisonStart) !== '' ? $this->acquireComparisonStart.'T00:00:00' : null,
                comparisonTemporalEnd: $this->acquireUseComparisonWindow && trim($this->acquireComparisonEnd) !== '' ? $this->acquireComparisonEnd.'T00:00:00' : null,
                requestedPreprocessing: array_map(PreprocessingStep::from(...), $this->acquireRequestedPreprocessing),
                requestedIndices: array_map(SpectralIndex::from(...), $this->acquireRequestedIndices),
            );
            $job = $repo->executeAcquisitionJob($job->id);
        } catch (ApiException $e) {
            $this->acquireError = $e->getMessage();

            return;
        }

        $this->acquireResultJob = $job;
        $this->jobs = [$job, ...array_values(array_filter($this->jobs, fn (AcquisitionJobDto $j) => $j->id !== $job->id))];

        if ($job->status === AcquisitionJobStatus::Completed) {
            $this->dispatch('toast', message: 'Acquisition completed — real imagery statistics computed.', severity: 'success');
        } else {
            $this->dispatch('toast', message: 'Acquisition failed: '.$job->error, severity: 'error');
        }
    }

    // ================= History (spec §5)

    public function updatingHistorySearch(): void
    {
        $this->historyPage = 1;
    }

    public function updatingHistoryStatusFilter(): void
    {
        $this->historyPage = 1;
    }

    public function updatingHistorySourceFilter(): void
    {
        $this->historyPage = 1;
    }

    public function goToHistoryPage(int $page): void
    {
        $this->historyPage = max(1, $page);
    }

    /** @return list<AcquisitionJobDto> every job matching the current filters, newest first — pagination happens client-side over this same assembled array (this app owns no Eloquent models to page over, the same reasoning Wave 10's Activity Log already documents). */
    public function filteredJobs(): array
    {
        $rows = $this->jobs;

        if ($this->historyStatusFilter !== '') {
            $rows = array_values(array_filter($rows, fn (AcquisitionJobDto $j) => $j->status->value === $this->historyStatusFilter));
        }

        if ($this->historySourceFilter !== '') {
            $rows = array_values(array_filter($rows, fn (AcquisitionJobDto $j) => $j->remoteSensingSource?->value === $this->historySourceFilter));
        }

        if (trim($this->historySearch) !== '') {
            $needle = strtolower($this->historySearch);
            $rows = array_values(array_filter(
                $rows,
                fn (AcquisitionJobDto $j) => str_contains(strtolower($j->sourceReference), $needle)
                    || str_contains(strtolower($j->provider->label()), $needle)
                    || str_contains(strtolower($j->remoteSensingSource?->label() ?? ''), $needle),
            ));
        }

        usort($rows, fn (AcquisitionJobDto $a, AcquisitionJobDto $b) => $b->scheduledAt <=> $a->scheduledAt);

        return $rows;
    }

    /** @return list<AcquisitionJobDto> */
    public function paginatedJobs(): array
    {
        $filtered = $this->filteredJobs();
        $offset = ($this->historyPage - 1) * $this->historyPerPage;

        return array_slice($filtered, $offset, $this->historyPerPage);
    }

    public function historyTotalPages(): int
    {
        return (int) max(1, ceil(count($this->filteredJobs()) / $this->historyPerPage));
    }

    // ================= Configuration (spec §2)

    /**
     * "Credentials validation" (spec §2) — the real backend has no
     * endpoint to view/set/validate GEE credentials at runtime (they are
     * process-level environment variables read once at startup; confirmed
     * by reading `georisk-platform/src/georisk/settings.py` and
     * `api/app.py` directly — no context anywhere exposes them). The only
     * genuine validation possible from this frontend is to actually run a
     * real, minimal Google Earth Engine acquisition and observe its real
     * outcome — there is no dry-run/no-op check on the real API.
     */
    public function testConnectivity(DataAcquisitionRepository $repo): void
    {
        $this->testError = null;
        $this->testResultJob = null;

        if ($this->testAoiId === null) {
            $this->testError = 'Choose an assessment with a real AOI first.';

            return;
        }

        $datasetSourceId = $this->geeDatasetSourceId();
        if ($datasetSourceId === null) {
            $this->testError = 'Register a Google Earth Engine dataset source first (Acquire & Preview tab).';

            return;
        }

        try {
            $job = $repo->scheduleAcquisitionJob(
                provider: DataProvider::GoogleEarthEngine,
                sourceReference: 'Connectivity test '.now()->toISOString(),
                format: AcquisitionFormat::GeoTiff,
                datasetSourceId: $datasetSourceId,
                remoteSensingSource: RemoteSensingSource::Sentinel2,
                aoiId: $this->testAoiId,
                temporalStart: now()->subDays(10)->toIso8601String(),
                temporalEnd: now()->toIso8601String(),
            );
            $job = $repo->executeAcquisitionJob($job->id);
        } catch (ApiException $e) {
            $this->testError = $e->getMessage();

            return;
        }

        $this->testResultJob = $job;
        $this->jobs = [$job, ...array_values(array_filter($this->jobs, fn (AcquisitionJobDto $j) => $j->id !== $job->id))];
    }

    public function render()
    {
        return view('pages.remote-sensing.index')->layout('layouts.app', [
            'activeSection' => 'data-acquisition',
            'title' => 'Remote Sensing — NOVA GeoRisk',
        ]);
    }
}
