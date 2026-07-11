<?php

namespace App\DTOs;

use Livewire\Wireable;

/** Mirrors georisk-platform's KpiWidgetResponse (dashboard/interface/schemas.py). */
final readonly class KpiWidgetDto implements Wireable
{
    public function __construct(
        public string $label,
        public float $value,
        public string $unit,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(label: $data['label'], value: (float) $data['value'], unit: $data['unit']);
    }

    public function toLivewire(): array
    {
        return ['label' => $this->label, 'value' => $this->value, 'unit' => $this->unit];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
