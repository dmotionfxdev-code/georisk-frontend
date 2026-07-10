<?php

namespace App\DTOs;

use Livewire\Wireable;

/**
 * Mirrors georisk-platform's RasterMetadataResponse (analysis/interface/
 * schemas.py) — the backend's own honest documentation stub: `available`
 * is always false today (no rasterio/GDAL-raster binding exists in the
 * platform), never fabricated raster output.
 */
final readonly class RasterMetadataDto implements Wireable
{
    /** @param  array{0: float, 1: float, 2: float, 3: float}  $suggestedBoundingBox */
    public function __construct(
        public bool $available,
        public string $reason,
        public array $suggestedBoundingBox,
        public string $suggestedCrs,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            available: $data['available'],
            reason: $data['reason'],
            suggestedBoundingBox: $data['suggested_bounding_box'],
            suggestedCrs: $data['suggested_crs'],
        );
    }

    public function toLivewire(): array
    {
        return [
            'available' => $this->available,
            'reason' => $this->reason,
            'suggested_bounding_box' => $this->suggestedBoundingBox,
            'suggested_crs' => $this->suggestedCrs,
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
