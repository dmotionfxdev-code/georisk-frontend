<?php

namespace App\DTOs;

use Livewire\Wireable;

/** Mirrors georisk-platform's SummaryCardResponse (dashboard/interface/schemas.py). */
final readonly class SummaryCardDto implements Wireable
{
    /** @param  array<string, int>  $breakdown */
    public function __construct(
        public string $label,
        public int $count,
        public array $breakdown,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(label: $data['label'], count: $data['count'], breakdown: $data['breakdown']);
    }

    public function toLivewire(): array
    {
        return ['label' => $this->label, 'count' => $this->count, 'breakdown' => $this->breakdown];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
