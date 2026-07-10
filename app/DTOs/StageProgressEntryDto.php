<?php

namespace App\DTOs;

use App\Enums\StageExecutionStatus;
use App\Enums\StageType;
use Carbon\CarbonImmutable;
use Livewire\Wireable;

/** Mirrors georisk-platform's StageProgressEntryResponse (assessment/interface/workflow_schemas.py). */
final readonly class StageProgressEntryDto implements Wireable
{
    public function __construct(
        public StageType $stageType,
        public StageExecutionStatus $status,
        public int $attemptCount,
        public ?string $stageResultRef,
        public ?CarbonImmutable $startedAt,
        public ?CarbonImmutable $completedAt,
        public ?string $lastError,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            stageType: StageType::from($data['stage_type']),
            status: StageExecutionStatus::from($data['status']),
            attemptCount: $data['attempt_count'],
            stageResultRef: $data['stage_result_ref'],
            startedAt: $data['started_at'] ? CarbonImmutable::parse($data['started_at']) : null,
            completedAt: $data['completed_at'] ? CarbonImmutable::parse($data['completed_at']) : null,
            lastError: $data['last_error'],
        );
    }

    public function toLivewire(): array
    {
        return [
            'stage_type' => $this->stageType->value,
            'status' => $this->status->value,
            'attempt_count' => $this->attemptCount,
            'stage_result_ref' => $this->stageResultRef,
            'started_at' => $this->startedAt?->toISOString(),
            'completed_at' => $this->completedAt?->toISOString(),
            'last_error' => $this->lastError,
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
