<?php

namespace App\Livewire\Assessments;

use App\DTOs\AcquisitionJobDto;
use App\DTOs\DatasetDto;
use App\DTOs\DatasetSourceDto;
use App\Enums\AcquisitionJobStatus;
use App\Enums\DataProvider;
use App\Repositories\DataAcquisitionRepository;
use App\Services\GeoRisk\Exceptions\ApiException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Reactive;
use Livewire\Component;

/**
 * Wave 5 — Dataset Catalog + Acquisition Jobs + Provider Status, all in
 * one feature component (same reasoning as Wave 4's HazardAnalysisTab:
 * these sections all read the same already-loaded data — the catalog,
 * the job queue, and "linked datasets" all cross-reference each other,
 * so splitting them into separate lazily-loaded components would just
 * mean re-fetching the same lists three times). The Schedule Acquisition
 * Wizard is the one genuinely separate multi-step flow, its own nested
 * component (`ScheduleAcquisitionWizard`), the same List/Wizard split
 * Wave 3's Sampling tab established.
 */
class DatasetsTab extends Component
{
    #[Locked]
    public string $assessmentId;

    /** The assessment's current AOI — the only real link between a tenant-wide catalog resource and one assessment (an AcquisitionJob's own aoi_id). */
    #[Locked]
    #[Reactive]
    public ?string $aoiId = null;

    #[Locked]
    #[Reactive]
    public ?array $aoiGeometry = null;

    public string $view = 'catalog';

    public bool $loaded = false;

    public ?string $loadError = null;

    /** @var list<DatasetDto> */
    public array $datasets = [];

    /** @var list<AcquisitionJobDto> */
    public array $acquisitionJobs = [];

    /** @var list<DatasetSourceDto> */
    public array $datasetSources = [];

    public string $search = '';

    public string $datasetTypeFilter = '';

    public bool $mlrReadyFilter = false;

    public bool $correlationReadyFilter = false;

    public ?string $actionError = null;

    public ?string $retryFromJobId = null;

    public function mount(string $assessmentId, ?string $aoiId = null, ?array $aoiGeometry = null): void
    {
        $this->assessmentId = $assessmentId;
        $this->aoiId = $aoiId;
        $this->aoiGeometry = $aoiGeometry;
    }

    /** Triggered by wire:init — the first real fetch happens after the initial paint, not blocking it. */
    public function load(DataAcquisitionRepository $repo): void
    {
        $this->loadError = null;

        try {
            $this->datasets = $repo->listDatasets(
                $this->datasetTypeFilter !== '' ? $this->datasetTypeFilter : null,
                $this->mlrReadyFilter,
                $this->correlationReadyFilter,
            );
            $this->acquisitionJobs = $repo->listAcquisitionJobs();
            $this->datasetSources = $repo->listDatasetSources();
        } catch (ApiException $e) {
            $this->loadError = $e->getMessage();

            return;
        }

        $this->loaded = true;
    }

    /** The real server-side filters (spec §1) — re-query rather than filtering client-side, unlike free-text search below. */
    public function updatedDatasetTypeFilter(DataAcquisitionRepository $repo): void
    {
        $this->load($repo);
    }

    public function updatedMlrReadyFilter(DataAcquisitionRepository $repo): void
    {
        $this->load($repo);
    }

    public function updatedCorrelationReadyFilter(DataAcquisitionRepository $repo): void
    {
        $this->load($repo);
    }

    /** Client-side substring search over the already-loaded page — the real API has no free-text query param (same honest approach as Wave 2's Assessment List search). */
    public function filteredDatasets(): array
    {
        if (trim($this->search) === '') {
            return $this->datasets;
        }

        $needle = strtolower($this->search);

        return array_values(array_filter(
            $this->datasets,
            fn (DatasetDto $d) => str_contains(strtolower($d->name), $needle)
                || str_contains(strtolower($d->provider->label()), $needle)
                || str_contains(strtolower($d->source), $needle),
        ));
    }

    /** Assessment Integration (spec §5): jobs actually tied to this assessment's own AOI. */
    public function linkedJobs(): array
    {
        if ($this->aoiId === null) {
            return [];
        }

        return array_values(array_filter($this->acquisitionJobs, fn (AcquisitionJobDto $j) => $j->aoiId === $this->aoiId));
    }

    /** The real datasets those linked jobs actually produced. */
    public function linkedDatasets(): array
    {
        $datasetIds = array_filter(array_map(fn (AcquisitionJobDto $j) => $j->datasetId, $this->linkedJobs()));

        return array_values(array_filter($this->datasets, fn (DatasetDto $d) => in_array($d->id, $datasetIds, true)));
    }

    /** @return list<AcquisitionJobDto> */
    public function jobsByStatus(AcquisitionJobStatus $status): array
    {
        return array_values(array_filter($this->acquisitionJobs, fn (AcquisitionJobDto $j) => $j->status === $status));
    }

    public function findJob(?string $jobId): ?AcquisitionJobDto
    {
        foreach ($this->acquisitionJobs as $job) {
            if ($job->id === $jobId) {
                return $job;
            }
        }

        return null;
    }

    public function retryFromJob(): ?AcquisitionJobDto
    {
        return $this->findJob($this->retryFromJobId);
    }

    /**
     * Provider Status (spec §7) — there is no dedicated provider-health
     * endpoint on the real API, so this is honestly derived from the
     * most recent real AcquisitionJob per provider, not a live check.
     *
     * @return list<array{provider: DataProvider, state: string, job: ?AcquisitionJobDto}>
     */
    public function providerStatuses(): array
    {
        $statuses = [];

        foreach (DataProvider::acquisitionCapable() as $provider) {
            $jobsForProvider = array_values(array_filter($this->acquisitionJobs, fn (AcquisitionJobDto $j) => $j->provider === $provider));

            if ($jobsForProvider === []) {
                $statuses[] = ['provider' => $provider, 'state' => 'unused', 'job' => null];

                continue;
            }

            usort($jobsForProvider, fn (AcquisitionJobDto $a, AcquisitionJobDto $b) => $a->scheduledAt <=> $b->scheduledAt);
            $latest = end($jobsForProvider);

            $state = match (true) {
                $latest->status === AcquisitionJobStatus::Completed => 'configured',
                $latest->status === AcquisitionJobStatus::Failed && $latest->looksLikeAuthError() && ! $latest->looksLikeProviderNotConfigured() => 'auth_error',
                $latest->status === AcquisitionJobStatus::Failed => 'unavailable',
                default => 'pending',
            };

            $statuses[] = ['provider' => $provider, 'state' => $state, 'job' => $latest];
        }

        return $statuses;
    }

    public function openWizard(): void
    {
        $this->retryFromJobId = null;
        $this->actionError = null;
        $this->view = 'wizard';
    }

    /** "Retry" (spec §3) — a FAILED job is terminal (the real backend only allows executing a SCHEDULED job), so retrying means scheduling a brand-new job pre-filled from the failed one's own parameters. */
    public function retryJob(string $jobId): void
    {
        $this->retryFromJobId = $jobId;
        $this->actionError = null;
        $this->view = 'wizard';
    }

    /** "Launch acquisition" (spec §5) — executes a SCHEDULED job, then refreshes so its real resulting status/dataset shows up immediately ("Refresh status"). */
    public function launchAcquisition(string $jobId, DataAcquisitionRepository $repo): void
    {
        $this->actionError = null;

        try {
            $repo->executeAcquisitionJob($jobId);
        } catch (ApiException $e) {
            $this->actionError = $e->getMessage();

            return;
        }

        $this->dispatch('toast', message: 'Acquisition executed.', severity: 'success');
        $this->load($repo);
    }

    public function refresh(DataAcquisitionRepository $repo): void
    {
        $this->load($repo);
    }

    #[On('acquisition-job-scheduled')]
    public function backToCatalogAndRefresh(DataAcquisitionRepository $repo): void
    {
        $this->view = 'catalog';
        $this->load($repo);
    }

    #[On('acquisition-wizard-cancelled')]
    public function backToCatalog(): void
    {
        $this->view = 'catalog';
    }

    public function render()
    {
        return view('pages.assessments.datasets-tab');
    }
}
