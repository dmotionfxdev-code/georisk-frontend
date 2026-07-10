<?php

namespace App\DTOs;

use App\Enums\HazardType;
use App\Enums\WorkflowTemplateStatus;
use Carbon\CarbonImmutable;
use Livewire\Wireable;

/** Mirrors georisk-platform's WorkflowTemplateResponse (assessment/interface/workflow_schemas.py). */
final readonly class WorkflowTemplateDto implements Wireable
{
    /** @param  list<StageDefinitionDto>  $stageDefinitions */
    public function __construct(
        public string $id,
        public HazardType $hazardType,
        public string $name,
        public int $version,
        public WorkflowTemplateStatus $status,
        public array $stageDefinitions,
        public CarbonImmutable $createdAt,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            hazardType: HazardType::from($data['hazard_type']),
            name: $data['name'],
            version: $data['version'],
            status: WorkflowTemplateStatus::from($data['status']),
            stageDefinitions: array_map(StageDefinitionDto::fromArray(...), $data['stage_definitions']),
            createdAt: CarbonImmutable::parse($data['created_at']),
        );
    }

    public function toLivewire(): array
    {
        return [
            'id' => $this->id,
            'hazard_type' => $this->hazardType->value,
            'name' => $this->name,
            'version' => $this->version,
            'status' => $this->status->value,
            'stage_definitions' => array_map(fn (StageDefinitionDto $s) => $s->toLivewire(), $this->stageDefinitions),
            'created_at' => $this->createdAt->toISOString(),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
