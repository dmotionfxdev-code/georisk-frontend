<?php

namespace App\Repositories;

use App\DTOs\AcquisitionJobDto;
use App\DTOs\DatasetDto;
use App\DTOs\DatasetSourceDto;
use App\DTOs\PredictorVariableDto;
use App\DTOs\VariableSelectionDto;
use App\Enums\AcquisitionFormat;
use App\Enums\DataProvider;
use App\Enums\HazardType;
use App\Enums\PreprocessingStep;
use App\Enums\RemoteSensingSource;
use App\Enums\SpectralIndex;
use App\Services\GeoRisk\ApiClientContract;

/**
 * Wave 5 — Dataset Catalog + Acquisition Jobs. Tenant-level catalog
 * resources (`/dataset-sources`, `/datasets`, `/acquisition-jobs`), never
 * nested under `/assessments/{id}/...` — the real routes aren't either
 * (component architecture doc §06: "reference, not owned" resources).
 * Assessment Integration (Wave 5 spec §5) is achieved client-side, by
 * filtering `listAcquisitionJobs()`'s results to the ones whose `aoi_id`
 * matches the current assessment's AOI — `AcquisitionJob` is the only
 * aggregate here that carries an `aoi_id` at all.
 */
class DataAcquisitionRepository
{
    public function __construct(private readonly ApiClientContract $client)
    {
    }

    /** GET /dataset-sources — dataset:view. */
    public function listDatasetSources(): array
    {
        $response = $this->client->get('/dataset-sources');

        return array_map(DatasetSourceDto::fromArray(...), $response['data']);
    }

    /** POST /dataset-sources — dataset:manage. */
    public function createDatasetSource(string $name, DataProvider $provider, string $description = ''): DatasetSourceDto
    {
        return DatasetSourceDto::fromArray($this->client->post('/dataset-sources', [
            'name' => $name,
            'provider' => $provider->value,
            'description' => $description,
        ]));
    }

    /**
     * GET /datasets — dataset:view. `dataset_type`/`mlr_ready`/
     * `correlation_ready` are the only real server-side filters — there is
     * no free-text search query param, so the Dataset Catalog's "Search"
     * (Wave 5 spec §1) filters this already-loaded list client-side, the
     * same honest approach Wave 2's Assessment List search already uses.
     *
     * @return list<DatasetDto>
     */
    public function listDatasets(?string $datasetType = null, bool $mlrReady = false, bool $correlationReady = false): array
    {
        $query = array_filter([
            'dataset_type' => $datasetType,
            'mlr_ready' => $mlrReady ? 'true' : null,
            'correlation_ready' => $correlationReady ? 'true' : null,
        ], fn ($v) => $v !== null);

        $response = $this->client->get('/datasets', $query);

        return array_map(DatasetDto::fromArray(...), $response['data']);
    }

    /** GET /datasets/{id} — dataset:view. */
    public function getDataset(string $id): DatasetDto
    {
        return DatasetDto::fromArray($this->client->get("/datasets/{$id}"));
    }

    /** GET /datasets/by-name/{name}/versions — dataset:view. Every version carries its own full provenance lineage. */
    public function listDatasetVersions(string $name): array
    {
        $response = $this->client->get('/datasets/by-name/'.rawurlencode($name).'/versions');

        return array_map(DatasetDto::fromArray(...), $response['data']);
    }

    /** GET /acquisition-jobs — dataset:view. */
    public function listAcquisitionJobs(): array
    {
        $response = $this->client->get('/acquisition-jobs');

        return array_map(AcquisitionJobDto::fromArray(...), $response['data']);
    }

    /** GET /acquisition-jobs/{id} — dataset:view. */
    public function getAcquisitionJob(string $id): AcquisitionJobDto
    {
        return AcquisitionJobDto::fromArray($this->client->get("/acquisition-jobs/{$id}"));
    }

    /**
     * POST /acquisition-jobs — dataset:manage. Creates a SCHEDULED job —
     * `executeAcquisitionJob()` is the separate action that actually runs
     * the fetch/validate/catalog pipeline (Wave 5 spec §4's Wizard only
     * schedules; "Launch acquisition" in the Jobs Queue is what executes).
     *
     * Wave 11 additive params — `comparisonTemporalStart`/`comparisonTemporalEnd`
     * were already real fields on the backend's `ScheduleAcquisitionJobRequest`
     * (Sprint 14, for dNBR's pre/post-fire comparison window) and already
     * round-tripped on `AcquisitionJobDto`'s *read* side, but Wave 5 never
     * exposed them on this *write* side since its own wizard never asked
     * for a comparison window. Remote Sensing's Acquire & Preview flow does.
     *
     * @param  list<PreprocessingStep>  $requestedPreprocessing
     * @param  list<SpectralIndex>  $requestedIndices
     */
    public function scheduleAcquisitionJob(
        DataProvider $provider,
        string $sourceReference,
        AcquisitionFormat $format,
        string $datasetSourceId,
        string $declaredCrs = 'EPSG:4326',
        ?string $rawContentBase64 = null,
        ?RemoteSensingSource $remoteSensingSource = null,
        ?string $aoiId = null,
        ?string $temporalStart = null,
        ?string $temporalEnd = null,
        ?string $comparisonTemporalStart = null,
        ?string $comparisonTemporalEnd = null,
        array $requestedPreprocessing = [],
        array $requestedIndices = [],
    ): AcquisitionJobDto {
        return AcquisitionJobDto::fromArray($this->client->post('/acquisition-jobs', [
            'provider' => $provider->value,
            'source_reference' => $sourceReference,
            'format' => $format->value,
            'dataset_source_id' => $datasetSourceId,
            'declared_crs' => $declaredCrs,
            'raw_content_base64' => $rawContentBase64,
            'remote_sensing_source' => $remoteSensingSource?->value,
            'aoi_id' => $aoiId,
            'temporal_start' => $temporalStart,
            'temporal_end' => $temporalEnd,
            'comparison_temporal_start' => $comparisonTemporalStart,
            'comparison_temporal_end' => $comparisonTemporalEnd,
            'requested_preprocessing' => array_map(fn (PreprocessingStep $s) => $s->value, $requestedPreprocessing),
            'requested_indices' => array_map(fn (SpectralIndex $i) => $i->value, $requestedIndices),
        ]));
    }

    /** POST /acquisition-jobs/{id}/actions/execute — dataset:manage. Only legal from SCHEDULED; a FAILED/COMPLETED job can never be re-executed (real backend guard) — "Retry" means scheduling a brand-new job, not re-running this one. */
    public function executeAcquisitionJob(string $id): AcquisitionJobDto
    {
        return AcquisitionJobDto::fromArray($this->client->post("/acquisition-jobs/{$id}/actions/execute"));
    }

    /**
     * Wave 6 additions — Prediction's Variable Selection step (spec §2)
     * needs the real predictor variable catalog + the ability to create
     * and confirm a VariableSelection; both routes already existed on
     * this same tenant-level Data Acquisition API (Sprint 7), just
     * without a frontend consumer until now. GET /predictor-variables —
     * dataset:view.
     *
     * @return list<PredictorVariableDto>
     */
    public function listPredictorVariables(?string $category = null): array
    {
        $query = $category !== null ? ['category' => $category] : [];
        $response = $this->client->get('/predictor-variables', $query);

        return array_map(PredictorVariableDto::fromArray(...), $response['data']);
    }

    /**
     * POST /variable-selections — dataset:manage. Starts in DRAFT —
     * `confirmVariableSelection()` is the separate action
     * `RunPredictionHandler` actually requires (a prediction refuses to
     * run against anything but a CONFIRMED selection).
     *
     * @param  list<string>  $selectedVariableIds
     */
    public function createVariableSelection(string $name, ?HazardType $hazardType, array $selectedVariableIds): VariableSelectionDto
    {
        return VariableSelectionDto::fromArray($this->client->post('/variable-selections', [
            'name' => $name,
            'hazard_type' => $hazardType?->value,
            'selected_variable_ids' => $selectedVariableIds,
        ]));
    }

    /** GET /variable-selections/{id} — dataset:view. There is no list-all route — a selection is only ever looked up by an id the caller already has (just created, or referenced by a PredictionRun). */
    public function getVariableSelection(string $id): VariableSelectionDto
    {
        return VariableSelectionDto::fromArray($this->client->get("/variable-selections/{$id}"));
    }

    /** POST /variable-selections/{id}/actions/confirm — dataset:manage. */
    public function confirmVariableSelection(string $id): VariableSelectionDto
    {
        return VariableSelectionDto::fromArray($this->client->post("/variable-selections/{$id}/actions/confirm"));
    }
}
