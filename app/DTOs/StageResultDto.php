<?php

namespace App\DTOs;

use App\Enums\ConfidenceTier;
use App\Enums\HazardType;
use App\Enums\StageResultStatus;
use App\Enums\StageType;
use Carbon\CarbonImmutable;
use Livewire\Wireable;

/**
 * Mirrors georisk-platform's StageResultResponse (analysis/interface/schemas.py)
 * field-for-field. `snapshot`/`inputs` (the raw ComputationSnapshot the
 * calculator consumed) is NOT part of this response — the real API never
 * exposes it, so the Stage Detail Drawer's "Inputs" section says so
 * honestly rather than inventing a shape (Wave 4 spec §6).
 */
final readonly class StageResultDto implements Wireable
{
    /** @param  list<IndicatorDto>  $indicators */
    public function __construct(
        public string $id,
        public string $tenantId,
        public string $assessmentId,
        public HazardType $hazardType,
        public StageType $stageType,
        public int $version,
        public StageResultStatus $status,
        public ?ConfidenceTier $confidenceTier,
        public ?string $error,
        public string $issuedBy,
        public CarbonImmutable $createdAt,
        public ?string $strategyVersion,
        public ?string $formulaVersion,
        public array $indicators,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            assessmentId: $data['assessment_id'],
            hazardType: HazardType::from($data['hazard_type']),
            stageType: StageType::from($data['stage_type']),
            version: $data['version'],
            status: StageResultStatus::from($data['status']),
            confidenceTier: $data['confidence_tier'] !== null ? ConfidenceTier::from($data['confidence_tier']) : null,
            error: $data['error'],
            issuedBy: $data['issued_by'],
            createdAt: CarbonImmutable::parse($data['created_at']),
            strategyVersion: $data['strategy_version'],
            formulaVersion: $data['formula_version'],
            indicators: array_map(IndicatorDto::fromArray(...), $data['indicators']),
        );
    }

    public function toLivewire(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenantId,
            'assessment_id' => $this->assessmentId,
            'hazard_type' => $this->hazardType->value,
            'stage_type' => $this->stageType->value,
            'version' => $this->version,
            'status' => $this->status->value,
            'confidence_tier' => $this->confidenceTier?->value,
            'error' => $this->error,
            'issued_by' => $this->issuedBy,
            'created_at' => $this->createdAt->toISOString(),
            'strategy_version' => $this->strategyVersion,
            'formula_version' => $this->formulaVersion,
            'indicators' => array_map(fn (IndicatorDto $i) => $i->toLivewire(), $this->indicators),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }

    /**
     * The stage's own composite score — the last indicator with no
     * sub-grouping. Reliably correct across every hazard strategy shipped
     * so far (FIRAS/WRRAS): a stage's raw inputs are either ungrouped
     * (HAZARD) or grouped under their own sub_index (EXPOSURE's "assets",
     * VULNERABILITY's "weights"/"fii"/"wii"), but the final composite
     * value a calculator produces is always appended last with
     * sub_index = null. Used only for RISK/RESILIENCE's Risk Summary
     * (Wave 4 spec §7) — Hazard/Exposure/Vulnerability's own cards render
     * every indicator generically instead of pulling one out as "the"
     * headline, since HAZARD's raw inputs are *also* null-sub_index and
     * would otherwise be mistaken for the composite.
     */
    public function primaryIndicator(): ?IndicatorDto
    {
        $nullSubIndex = array_values(array_filter($this->indicators, fn (IndicatorDto $i) => $i->subIndex === null));

        return $nullSubIndex === [] ? null : end($nullSubIndex);
    }

    /**
     * Every indicator grouped by its sub_index, in first-seen order —
     * the generic mechanism behind "Insecurity (if applicable)" (Wave 4
     * spec §2): whenever a stage's indicators include an "fii"/"wii"
     * group, it shows up as its own labeled subsection without this
     * class (or its renderer) ever naming "fii"/"wii"/"insecurity"
     * specifically. The '' key holds ungrouped (sub_index === null)
     * indicators.
     *
     * @return array<string, list<IndicatorDto>>
     */
    public function indicatorsBySubIndex(): array
    {
        $groups = [];
        foreach ($this->indicators as $indicator) {
            $groups[$indicator->subIndex ?? ''][] = $indicator;
        }

        return $groups;
    }
}
