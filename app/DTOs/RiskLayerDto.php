<?php

namespace App\DTOs;

use App\Enums\HazardType;
use App\Enums\StageType;
use Carbon\CarbonImmutable;
use Livewire\Wireable;

/**
 * Wave 8 — mirrors georisk-platform's RiskLayerResponse (analysis/
 * interface/schemas.py) field-for-field. Metadata only — the real
 * FeatureCollection body lives behind GET /risk-layer.geojson instead
 * (RiskLayerRepository::geojson()), never re-fetched/re-decoded here.
 */
final readonly class RiskLayerDto implements Wireable
{
    /** @param  array{0: float, 1: float, 2: float, 3: float}  $boundingBox */
    public function __construct(
        public string $id,
        public string $assessmentId,
        public HazardType $hazardType,
        public StageType $stageType,
        public string $stageResultId,
        public string $datasetId,
        public int $version,
        public string $geometryType,
        public int $featureCount,
        public array $boundingBox,
        public string $crs,
        public float $riskIndex,
        public string $riskLevel,
        public string $classification,
        public string $formulaVersion,
        public CarbonImmutable $generatedAt,
        public RasterMetadataDto $rasterMetadata,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            assessmentId: $data['assessment_id'],
            hazardType: HazardType::from($data['hazard_type']),
            stageType: StageType::from($data['stage_type']),
            stageResultId: $data['stage_result_id'],
            datasetId: $data['dataset_id'],
            version: $data['version'],
            geometryType: $data['geometry_type'],
            featureCount: $data['feature_count'],
            boundingBox: $data['bounding_box'],
            crs: $data['crs'],
            riskIndex: $data['risk_index'],
            riskLevel: $data['risk_level'],
            classification: $data['classification'],
            formulaVersion: $data['formula_version'],
            generatedAt: CarbonImmutable::parse($data['generated_at']),
            rasterMetadata: RasterMetadataDto::fromArray($data['raster_metadata']),
        );
    }

    public function toLivewire(): array
    {
        return [
            'id' => $this->id,
            'assessment_id' => $this->assessmentId,
            'hazard_type' => $this->hazardType->value,
            'stage_type' => $this->stageType->value,
            'stage_result_id' => $this->stageResultId,
            'dataset_id' => $this->datasetId,
            'version' => $this->version,
            'geometry_type' => $this->geometryType,
            'feature_count' => $this->featureCount,
            'bounding_box' => $this->boundingBox,
            'crs' => $this->crs,
            'risk_index' => $this->riskIndex,
            'risk_level' => $this->riskLevel,
            'classification' => $this->classification,
            'formula_version' => $this->formulaVersion,
            'generated_at' => $this->generatedAt->toISOString(),
            'raster_metadata' => $this->rasterMetadata->toLivewire(),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
