<?php

namespace App\DTOs;

use App\Enums\StageType;
use App\Enums\TriggerMode;
use Livewire\Wireable;

/** Mirrors georisk-platform's StageDefinitionResponse (assessment/interface/workflow_schemas.py). */
final readonly class StageDefinitionDto implements Wireable
{
    /** @param  list<StageType>  $requiredPredecessors */
    public function __construct(
        public StageType $stageType,
        public array $requiredPredecessors,
        public TriggerMode $triggerMode,
        public int $maxAttempts,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            stageType: StageType::from($data['stage_type']),
            requiredPredecessors: array_map(StageType::from(...), $data['required_predecessors']),
            triggerMode: TriggerMode::from($data['trigger_mode']),
            maxAttempts: $data['max_attempts'],
        );
    }

    public function toLivewire(): array
    {
        return [
            'stage_type' => $this->stageType->value,
            'required_predecessors' => array_map(fn (StageType $s) => $s->value, $this->requiredPredecessors),
            'trigger_mode' => $this->triggerMode->value,
            'max_attempts' => $this->maxAttempts,
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
