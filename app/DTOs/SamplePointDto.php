<?php

namespace App\DTOs;

use Livewire\Wireable;

/** Mirrors georisk-platform's SamplePointResponse (geospatial/interface/schemas.py). */
final readonly class SamplePointDto implements Wireable
{
    public function __construct(
        public string $id,
        public float $longitude,
        public float $latitude,
        public ?string $stratum,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            longitude: (float) $data['longitude'],
            latitude: (float) $data['latitude'],
            stratum: $data['stratum'],
        );
    }

    public function toLivewire(): array
    {
        return [
            'id' => $this->id,
            'longitude' => $this->longitude,
            'latitude' => $this->latitude,
            'stratum' => $this->stratum,
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
