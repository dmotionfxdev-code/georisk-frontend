<?php

namespace App\DTOs;

use App\Enums\AcquisitionFormat;
use App\Enums\AcquisitionJobStatus;
use App\Enums\DataProvider;
use App\Enums\PreprocessingStep;
use App\Enums\RemoteSensingSource;
use App\Enums\SpectralIndex;
use Carbon\CarbonImmutable;
use Livewire\Wireable;

/** Mirrors georisk-platform's AcquisitionJobResponse (data_acquisition/interface/schemas.py). */
final readonly class AcquisitionJobDto implements Wireable
{
    /**
     * @param  list<ProvenanceEntryDto>  $provenance
     * @param  list<PreprocessingStep>  $requestedPreprocessing
     * @param  list<SpectralIndex>  $requestedIndices
     * @param  list<PreprocessingStep>  $appliedPreprocessing
     */
    public function __construct(
        public string $id,
        public string $tenantId,
        public DataProvider $provider,
        public string $sourceReference,
        public AcquisitionFormat $format,
        public string $datasetSourceId,
        public string $declaredCrs,
        public AcquisitionJobStatus $status,
        public ?string $datasetId,
        public ?string $error,
        public string $requestedBy,
        public array $provenance,
        public CarbonImmutable $scheduledAt,
        public ?CarbonImmutable $startedAt,
        public ?CarbonImmutable $completedAt,
        public ?RemoteSensingSource $remoteSensingSource,
        public ?string $aoiId,
        public ?CarbonImmutable $temporalStart,
        public ?CarbonImmutable $temporalEnd,
        public ?CarbonImmutable $comparisonTemporalStart,
        public ?CarbonImmutable $comparisonTemporalEnd,
        public array $requestedPreprocessing,
        public array $requestedIndices,
        public array $appliedPreprocessing,
        public ?array $extractedFeatures,
        public ?array $skippedFeatures,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            provider: DataProvider::from($data['provider']),
            sourceReference: $data['source_reference'],
            format: AcquisitionFormat::from($data['format']),
            datasetSourceId: $data['dataset_source_id'],
            declaredCrs: $data['declared_crs'],
            status: AcquisitionJobStatus::from($data['status']),
            datasetId: $data['dataset_id'],
            error: $data['error'],
            requestedBy: $data['requested_by'],
            provenance: array_map(ProvenanceEntryDto::fromArray(...), $data['provenance']),
            scheduledAt: CarbonImmutable::parse($data['scheduled_at']),
            startedAt: $data['started_at'] ? CarbonImmutable::parse($data['started_at']) : null,
            completedAt: $data['completed_at'] ? CarbonImmutable::parse($data['completed_at']) : null,
            remoteSensingSource: $data['remote_sensing_source'] !== null ? RemoteSensingSource::from($data['remote_sensing_source']) : null,
            aoiId: $data['aoi_id'],
            temporalStart: $data['temporal_start'] ? CarbonImmutable::parse($data['temporal_start']) : null,
            temporalEnd: $data['temporal_end'] ? CarbonImmutable::parse($data['temporal_end']) : null,
            comparisonTemporalStart: $data['comparison_temporal_start'] ? CarbonImmutable::parse($data['comparison_temporal_start']) : null,
            comparisonTemporalEnd: $data['comparison_temporal_end'] ? CarbonImmutable::parse($data['comparison_temporal_end']) : null,
            requestedPreprocessing: array_map(PreprocessingStep::from(...), $data['requested_preprocessing']),
            requestedIndices: array_map(SpectralIndex::from(...), $data['requested_indices']),
            appliedPreprocessing: array_map(PreprocessingStep::from(...), $data['applied_preprocessing']),
            extractedFeatures: $data['extracted_features'],
            skippedFeatures: $data['skipped_features'],
        );
    }

    public function toLivewire(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenantId,
            'provider' => $this->provider->value,
            'source_reference' => $this->sourceReference,
            'format' => $this->format->value,
            'dataset_source_id' => $this->datasetSourceId,
            'declared_crs' => $this->declaredCrs,
            'status' => $this->status->value,
            'dataset_id' => $this->datasetId,
            'error' => $this->error,
            'requested_by' => $this->requestedBy,
            'provenance' => array_map(fn (ProvenanceEntryDto $p) => $p->toLivewire(), $this->provenance),
            'scheduled_at' => $this->scheduledAt->toISOString(),
            'started_at' => $this->startedAt?->toISOString(),
            'completed_at' => $this->completedAt?->toISOString(),
            'remote_sensing_source' => $this->remoteSensingSource?->value,
            'aoi_id' => $this->aoiId,
            'temporal_start' => $this->temporalStart?->toISOString(),
            'temporal_end' => $this->temporalEnd?->toISOString(),
            'comparison_temporal_start' => $this->comparisonTemporalStart?->toISOString(),
            'comparison_temporal_end' => $this->comparisonTemporalEnd?->toISOString(),
            'requested_preprocessing' => array_map(fn (PreprocessingStep $s) => $s->value, $this->requestedPreprocessing),
            'requested_indices' => array_map(fn (SpectralIndex $i) => $i->value, $this->requestedIndices),
            'applied_preprocessing' => array_map(fn (PreprocessingStep $s) => $s->value, $this->appliedPreprocessing),
            'extracted_features' => $this->extractedFeatures,
            'skipped_features' => $this->skippedFeatures,
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }

    /**
     * Best-effort, honest classification of "Provider Status" (Wave 5
     * spec §7) from this job's own real error text — the API has no
     * dedicated provider-health endpoint, so this is derived evidence
     * from the most recent real job for a given provider, not a live
     * check. Every shipped provider adapter's "not configured" message
     * is phrased consistently (see infrastructure/providers.py,
     * gee_connector.py) — anything else is treated as a generic failure.
     */
    public function looksLikeProviderNotConfigured(): bool
    {
        return $this->error !== null && str_contains(strtolower($this->error), 'not configured');
    }

    /** Same honest, keyword-based reasoning as looksLikeProviderNotConfigured() — no structured error code exists to check instead. */
    public function looksLikeAuthError(): bool
    {
        if ($this->error === null) {
            return false;
        }

        $error = strtolower($this->error);

        foreach (['credential', 'auth', 'unauthorized', '401', 'token'] as $keyword) {
            if (str_contains($error, $keyword)) {
                return true;
            }
        }

        return false;
    }
}
