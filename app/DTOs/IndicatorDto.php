<?php

namespace App\DTOs;

use Livewire\Wireable;

/**
 * Mirrors georisk-platform's IndicatorResponse (analysis/interface/schemas.py).
 * Deliberately generic — `code` is whatever string a hazard strategy's
 * calculator chose (e.g. `flood_hazard_index`, `weight_rainfall`,
 * `cpc_score`); nothing in this DTO or its renderer hardcodes a specific
 * indicator's name (Wave 4 spec §3).
 */
final readonly class IndicatorDto implements Wireable
{
    public function __construct(
        public string $code,
        public float $value,
        public string $unit,
        public ?string $subIndex,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            code: $data['code'],
            value: (float) $data['value'],
            unit: $data['unit'],
            subIndex: $data['sub_index'],
        );
    }

    public function toLivewire(): array
    {
        return [
            'code' => $this->code,
            'value' => $this->value,
            'unit' => $this->unit,
            'sub_index' => $this->subIndex,
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }

    /**
     * A generic, presentation-only humanization of the raw `code` — turns
     * `flood_hazard_index` into "Flood hazard index" — never a lookup
     * table of known indicator names (Wave 4 spec §3: "do not hardcode
     * indicator names").
     */
    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->code));
    }

    /**
     * Same generic, non-hardcoded humanization applied to a sub_index
     * grouping key (e.g. the "fii"/"wii"/"weights"/"assets" strings the
     * real API returns) — short all-letter groups are treated as
     * acronyms ("fii" -> "FII"), everything else gets the same
     * underscore-to-space treatment as an indicator code.
     */
    public static function humanizeGroup(string $subIndex): string
    {
        if (strlen($subIndex) <= 4 && ctype_alpha($subIndex)) {
            return strtoupper($subIndex);
        }

        return ucfirst(str_replace('_', ' ', $subIndex));
    }
}
