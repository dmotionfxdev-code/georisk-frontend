<?php

namespace App\DTOs;

use Carbon\CarbonImmutable;
use Livewire\Wireable;

/**
 * Wave 10 — Activity Log (spec §7). NOT a mirror of any single backend
 * response: georisk-platform has no dedicated audit/activity-log endpoint
 * (every domain event is written to `public.outbox_event` for audit
 * purposes only — nothing exposes it via API yet, confirmed by reading
 * the backend source). This is a frontend-assembled projection built
 * from several real, already-existing list endpoints (Assessments,
 * Acquisition Jobs' own real provenance entries, Reports, Notifications)
 * — every field traces to a real timestamp/actor/status already returned
 * by one of those endpoints; nothing here is synthesized or guessed.
 */
final readonly class ActivityEntryDto implements Wireable
{
    public function __construct(
        public CarbonImmutable $timestamp,
        public string $user,
        public string $action,
        public ?string $assessmentId,
        public ?string $assessmentName,
        public string $status,
        public string $sourceType,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            timestamp: CarbonImmutable::parse($data['timestamp']),
            user: $data['user'],
            action: $data['action'],
            assessmentId: $data['assessment_id'],
            assessmentName: $data['assessment_name'],
            status: $data['status'],
            sourceType: $data['source_type'],
        );
    }

    public function toLivewire(): array
    {
        return [
            'timestamp' => $this->timestamp->toISOString(),
            'user' => $this->user,
            'action' => $this->action,
            'assessment_id' => $this->assessmentId,
            'assessment_name' => $this->assessmentName,
            'status' => $this->status,
            'source_type' => $this->sourceType,
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
