<?php

namespace App\DTOs;

use App\Enums\AllocationMethod;
use App\Enums\OutputFormat;
use App\Enums\SamplingMethod;
use Livewire\Wireable;

/** Mirrors the `strategy` object embedded in georisk-platform's SamplingCampaignResponse. */
final readonly class SamplingStrategyDto implements Wireable
{
    /** @param  list<OutputFormat>  $outputFormats */
    public function __construct(
        public SamplingMethod $method,
        public int $sampleSize,
        public int $minPerClass,
        public AllocationMethod $allocationMethod,
        public int $randomSeed,
        public string $coordinateSystem,
        public array $outputFormats,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            method: SamplingMethod::from($data['method']),
            sampleSize: $data['sample_size'],
            minPerClass: $data['min_per_class'],
            allocationMethod: AllocationMethod::from($data['allocation_method']),
            randomSeed: $data['random_seed'],
            coordinateSystem: $data['coordinate_system'],
            outputFormats: array_map(OutputFormat::from(...), $data['output_formats']),
        );
    }

    public function toLivewire(): array
    {
        return [
            'method' => $this->method->value,
            'sample_size' => $this->sampleSize,
            'min_per_class' => $this->minPerClass,
            'allocation_method' => $this->allocationMethod->value,
            'random_seed' => $this->randomSeed,
            'coordinate_system' => $this->coordinateSystem,
            'output_formats' => array_map(fn (OutputFormat $f) => $f->value, $this->outputFormats),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
