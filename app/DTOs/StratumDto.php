<?php

namespace App\DTOs;

use Livewire\Wireable;

/** Mirrors georisk-platform's StratumRequest/domain Stratum VO — a named sub-population and its target share. */
final readonly class StratumDto implements Wireable
{
    public function __construct(
        public string $label,
        public float $proportion,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(label: $data['label'], proportion: (float) $data['proportion']);
    }

    public function toLivewire(): array
    {
        return ['label' => $this->label, 'proportion' => $this->proportion];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
