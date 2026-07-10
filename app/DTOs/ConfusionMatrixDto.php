<?php

namespace App\DTOs;

use Livewire\Wireable;

/** Mirrors georisk-platform's ConfusionMatrixResponse (validation/interface/schemas.py). `matrix[i][j]` is the count of samples whose actual label is `labels[i]` and predicted label is `labels[j]`. */
final readonly class ConfusionMatrixDto implements Wireable
{
    /**
     * @param  list<string>  $labels
     * @param  list<list<int>>  $matrix
     */
    public function __construct(
        public array $labels,
        public array $matrix,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            labels: $data['labels'],
            matrix: $data['matrix'],
        );
    }

    public function toLivewire(): array
    {
        return [
            'labels' => $this->labels,
            'matrix' => $this->matrix,
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }

    public function total(): int
    {
        return array_sum(array_map('array_sum', $this->matrix));
    }
}
