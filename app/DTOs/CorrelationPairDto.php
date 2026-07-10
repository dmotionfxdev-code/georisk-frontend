<?php

namespace App\DTOs;

use Livewire\Wireable;

/** Mirrors georisk-platform's CorrelationPairResponse (prediction/interface/schemas.py). */
final readonly class CorrelationPairDto implements Wireable
{
    public function __construct(
        public string $variableA,
        public string $variableB,
        public float $coefficient,
        public int $sampleSize,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            variableA: $data['variable_a'],
            variableB: $data['variable_b'],
            coefficient: (float) $data['coefficient'],
            sampleSize: $data['sample_size'],
        );
    }

    public function toLivewire(): array
    {
        return [
            'variable_a' => $this->variableA,
            'variable_b' => $this->variableB,
            'coefficient' => $this->coefficient,
            'sample_size' => $this->sampleSize,
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }

    /**
     * Standard Cohen-style |r| thresholds (Wave 6 spec §3: "Strength") —
     * a deterministic classification of the real coefficient, not a
     * second data point the backend provides.
     */
    public function strength(): string
    {
        $abs = abs($this->coefficient);

        return match (true) {
            $abs >= 0.7 => 'Strong',
            $abs >= 0.3 => 'Moderate',
            default => 'Weak',
        };
    }

    public function direction(): string
    {
        return match (true) {
            $this->coefficient > 0 => 'Positive',
            $this->coefficient < 0 => 'Negative',
            default => 'None',
        };
    }

    /** Combines strength() + direction() into the one-line reading spec §3 calls "Interpretation." */
    public function interpretation(): string
    {
        if ($this->direction() === 'None') {
            return 'No linear relationship';
        }

        return "{$this->strength()} {$this->direction()} correlation";
    }
}
