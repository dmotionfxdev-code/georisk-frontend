<?php

namespace App\DTOs;

use App\Enums\AoiStatus;
use Carbon\CarbonImmutable;
use Livewire\Wireable;

/**
 * Mirrors georisk-platform's AoiResponse field-for-field
 * (contexts/geospatial/interface/schemas.py). Geometry is a plain GeoJSON
 * array — validated GeoJSON in JSONB on the backend, never a native
 * PostGIS type, which is exactly why Leaflet (native GeoJSON in/out) was
 * chosen for MapCanvas (Wave 0 spec §7).
 *
 * Implements Wireable for the same reason AssessmentDto does — see that
 * class's docblock.
 */
final readonly class AoiDto implements Wireable
{
    public function __construct(
        public string $id,
        public string $tenantId,
        public string $assessmentId,
        public int $version,
        public string $status,
        public array $geometry,
        public string $name,
        public string $source,
        public string $notes,
        public float $areaM2,
        public float $perimeterM,
        public float $centroidLongitude,
        public float $centroidLatitude,
        public array $bbox,
        public string $createdBy,
        public CarbonImmutable $createdAt,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            assessmentId: $data['assessment_id'],
            version: $data['version'],
            status: $data['status'],
            geometry: $data['geometry'],
            name: $data['name'],
            source: $data['source'],
            notes: $data['notes'] ?? '',
            areaM2: (float) $data['area_m2'],
            perimeterM: (float) $data['perimeter_m'],
            centroidLongitude: (float) $data['centroid_longitude'],
            centroidLatitude: (float) $data['centroid_latitude'],
            bbox: $data['bbox'],
            createdBy: $data['created_by'],
            createdAt: CarbonImmutable::parse($data['created_at']),
        );
    }

    public function toLivewire(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenantId,
            'assessment_id' => $this->assessmentId,
            'version' => $this->version,
            'status' => $this->status,
            'geometry' => $this->geometry,
            'name' => $this->name,
            'source' => $this->source,
            'notes' => $this->notes,
            'area_m2' => $this->areaM2,
            'perimeter_m' => $this->perimeterM,
            'centroid_longitude' => $this->centroidLongitude,
            'centroid_latitude' => $this->centroidLatitude,
            'bbox' => $this->bbox,
            'created_by' => $this->createdBy,
            'created_at' => $this->createdAt->toISOString(),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }

    /**
     * Wave 3 additions — purely additive convenience reads over the same
     * `status` string this DTO already carried in Wave 0; nothing above
     * this line changed.
     */
    public function statusEnum(): AoiStatus
    {
        return AoiStatus::from($this->status);
    }

    public function isActive(): bool
    {
        return $this->statusEnum() === AoiStatus::Active;
    }

    public function areaKm2(): float
    {
        return $this->areaM2 / 1_000_000;
    }

    public function perimeterKm(): float
    {
        return $this->perimeterM / 1_000;
    }
}
