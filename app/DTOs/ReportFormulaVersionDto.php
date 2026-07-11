<?php

namespace App\DTOs;

use Livewire\Wireable;

/** Mirrors georisk-platform's FormulaVersionResponse (reporting/interface/schemas.py). */
final readonly class ReportFormulaVersionDto implements Wireable
{
    public function __construct(
        public string $stageType,
        public ?string $formulaVersion,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            stageType: $data['stage_type'],
            formulaVersion: $data['formula_version'],
        );
    }

    public function toLivewire(): array
    {
        return ['stage_type' => $this->stageType, 'formula_version' => $this->formulaVersion];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
