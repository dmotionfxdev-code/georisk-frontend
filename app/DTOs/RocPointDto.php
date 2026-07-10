<?php

namespace App\DTOs;

use Livewire\Wireable;

/** Mirrors georisk-platform's RocPointResponse (validation/interface/schemas.py). */
final readonly class RocPointDto implements Wireable
{
    public function __construct(
        public float $fpr,
        public float $tpr,
        public float $threshold,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            fpr: (float) $data['fpr'],
            tpr: (float) $data['tpr'],
            threshold: (float) $data['threshold'],
        );
    }

    public function toLivewire(): array
    {
        return [
            'fpr' => $this->fpr,
            'tpr' => $this->tpr,
            'threshold' => $this->threshold,
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
