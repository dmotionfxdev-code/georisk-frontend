<?php

namespace App\DTOs;

use Carbon\CarbonImmutable;
use Livewire\Wireable;

/**
 * Mirrors georisk-platform's ProvenanceEntryResponse (data_acquisition/interface/schemas.py)
 * — an append-only lineage record shared by both Dataset and AcquisitionJob
 * responses. Backs both "Dataset Provenance" (Wave 5 spec §2) and "Job
 * Timeline" (spec §6): a job's provenance already carries SCHEDULED/
 * STARTED/COMPLETED-or-FAILED timestamped entries.
 */
final readonly class ProvenanceEntryDto implements Wireable
{
    public function __construct(
        public CarbonImmutable $timestamp,
        public string $actor,
        public string $action,
        public string $description,
        public ?string $sourceReference,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            timestamp: CarbonImmutable::parse($data['timestamp']),
            actor: $data['actor'],
            action: $data['action'],
            description: $data['description'],
            sourceReference: $data['source_reference'],
        );
    }

    public function toLivewire(): array
    {
        return [
            'timestamp' => $this->timestamp->toISOString(),
            'actor' => $this->actor,
            'action' => $this->action,
            'description' => $this->description,
            'source_reference' => $this->sourceReference,
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
