<?php

namespace App\DTOs;

use App\Enums\DataProvider;
use App\Enums\DatasetReadinessTag;
use App\Enums\DatasetStatus;
use App\Enums\DatasetType;
use App\Enums\ProcessingMethod;
use App\Enums\TemporalResolution;
use Carbon\CarbonImmutable;
use Livewire\Wireable;

/** Mirrors georisk-platform's DatasetResponse (data_acquisition/interface/schemas.py). */
final readonly class DatasetDto implements Wireable
{
    /**
     * @param  list<DatasetReadinessTag>  $readiness
     * @param  list<ProvenanceEntryDto>  $provenance
     */
    public function __construct(
        public string $id,
        public string $tenantId,
        public string $datasetSourceId,
        public int $version,
        public DatasetStatus $status,
        public string $name,
        public DatasetType $datasetType,
        public string $source,
        public DataProvider $provider,
        public string $acquisitionDate,
        public ?float $spatialResolutionM,
        public ?TemporalResolution $temporalResolution,
        public string $crs,
        public string $spatialCoverage,
        public CarbonImmutable $temporalCoverageStart,
        public CarbonImmutable $temporalCoverageEnd,
        public ProcessingMethod $processingMethod,
        public ?string $modelUsed,
        public array $readiness,
        public array $provenance,
        public string $cataloguedBy,
        public CarbonImmutable $createdAt,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            datasetSourceId: $data['dataset_source_id'],
            version: $data['version'],
            status: DatasetStatus::from($data['status']),
            name: $data['name'],
            datasetType: DatasetType::from($data['dataset_type']),
            source: $data['source'],
            provider: DataProvider::from($data['provider']),
            acquisitionDate: $data['acquisition_date'],
            spatialResolutionM: $data['spatial_resolution_m'] !== null ? (float) $data['spatial_resolution_m'] : null,
            temporalResolution: $data['temporal_resolution'] !== null ? TemporalResolution::from($data['temporal_resolution']) : null,
            crs: $data['crs'],
            spatialCoverage: $data['spatial_coverage'],
            temporalCoverageStart: CarbonImmutable::parse($data['temporal_coverage_start']),
            temporalCoverageEnd: CarbonImmutable::parse($data['temporal_coverage_end']),
            processingMethod: ProcessingMethod::from($data['processing_method']),
            modelUsed: $data['model_used'],
            readiness: array_map(DatasetReadinessTag::from(...), $data['readiness']),
            provenance: array_map(ProvenanceEntryDto::fromArray(...), $data['provenance']),
            cataloguedBy: $data['catalogued_by'],
            createdAt: CarbonImmutable::parse($data['created_at']),
        );
    }

    public function toLivewire(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenantId,
            'dataset_source_id' => $this->datasetSourceId,
            'version' => $this->version,
            'status' => $this->status->value,
            'name' => $this->name,
            'dataset_type' => $this->datasetType->value,
            'source' => $this->source,
            'provider' => $this->provider->value,
            'acquisition_date' => $this->acquisitionDate,
            'spatial_resolution_m' => $this->spatialResolutionM,
            'temporal_resolution' => $this->temporalResolution?->value,
            'crs' => $this->crs,
            'spatial_coverage' => $this->spatialCoverage,
            'temporal_coverage_start' => $this->temporalCoverageStart->toISOString(),
            'temporal_coverage_end' => $this->temporalCoverageEnd->toISOString(),
            'processing_method' => $this->processingMethod->value,
            'model_used' => $this->modelUsed,
            'readiness' => array_map(fn (DatasetReadinessTag $t) => $t->value, $this->readiness),
            'provenance' => array_map(fn (ProvenanceEntryDto $p) => $p->toLivewire(), $this->provenance),
            'catalogued_by' => $this->cataloguedBy,
            'created_at' => $this->createdAt->toISOString(),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
