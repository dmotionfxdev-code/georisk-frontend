<?php

namespace App\DTOs;

use Livewire\Wireable;

/** Mirrors georisk-platform's DatasetProvenanceEntryResponse (reporting/interface/schemas.py). */
final readonly class ReportDatasetProvenanceEntryDto implements Wireable
{
    public function __construct(
        public string $datasetId,
        public string $name,
        public int $version,
        public string $datasetType,
        public string $provider,
        public string $processingMethod,
        public bool $isMlrReady,
        public bool $isCorrelationReady,
        public int $provenanceEntryCount,
        public ?string $latestProvenanceAction,
        public ?\Carbon\CarbonImmutable $latestProvenanceAt,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            datasetId: $data['dataset_id'],
            name: $data['name'],
            version: $data['version'],
            datasetType: $data['dataset_type'],
            provider: $data['provider'],
            processingMethod: $data['processing_method'],
            isMlrReady: $data['is_mlr_ready'],
            isCorrelationReady: $data['is_correlation_ready'],
            provenanceEntryCount: $data['provenance_entry_count'],
            latestProvenanceAction: $data['latest_provenance_action'],
            latestProvenanceAt: $data['latest_provenance_at'] !== null ? \Carbon\CarbonImmutable::parse($data['latest_provenance_at']) : null,
        );
    }

    public function toLivewire(): array
    {
        return [
            'dataset_id' => $this->datasetId,
            'name' => $this->name,
            'version' => $this->version,
            'dataset_type' => $this->datasetType,
            'provider' => $this->provider,
            'processing_method' => $this->processingMethod,
            'is_mlr_ready' => $this->isMlrReady,
            'is_correlation_ready' => $this->isCorrelationReady,
            'provenance_entry_count' => $this->provenanceEntryCount,
            'latest_provenance_action' => $this->latestProvenanceAction,
            'latest_provenance_at' => $this->latestProvenanceAt?->toISOString(),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
