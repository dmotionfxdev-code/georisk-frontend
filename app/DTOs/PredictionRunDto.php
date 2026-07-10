<?php

namespace App\DTOs;

use App\Enums\PredictionMethod;
use App\Enums\PredictionRunStatus;
use Carbon\CarbonImmutable;
use Livewire\Wireable;

/** Mirrors georisk-platform's PredictionRunResponse (prediction/interface/schemas.py). */
final readonly class PredictionRunDto implements Wireable
{
    /**
     * @param  list<CorrelationPairDto>|null  $correlationPairs
     * @param  list<RegressionVariableDto>|null  $variables
     */
    public function __construct(
        public string $id,
        public string $tenantId,
        public string $assessmentId,
        public string $variableSelectionId,
        public string $samplingCampaignId,
        public PredictionMethod $method,
        public int $version,
        public PredictionRunStatus $status,
        public ?string $error,
        public string $issuedBy,
        public CarbonImmutable $createdAt,
        public ?ModelMetadataDto $modelMetadata,
        public ?array $correlationPairs,
        public ?float $intercept,
        public ?array $variables,
        public ?float $rSquared,
        public ?float $adjustedRSquared,
        public ?float $rmse,
        public ?float $mae,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            assessmentId: $data['assessment_id'],
            variableSelectionId: $data['variable_selection_id'],
            samplingCampaignId: $data['sampling_campaign_id'],
            method: PredictionMethod::from($data['method']),
            version: $data['version'],
            status: PredictionRunStatus::from($data['status']),
            error: $data['error'],
            issuedBy: $data['issued_by'],
            createdAt: CarbonImmutable::parse($data['created_at']),
            modelMetadata: $data['model_metadata'] !== null ? ModelMetadataDto::fromArray($data['model_metadata']) : null,
            correlationPairs: $data['correlation_pairs'] !== null ? array_map(CorrelationPairDto::fromArray(...), $data['correlation_pairs']) : null,
            intercept: $data['intercept'] !== null ? (float) $data['intercept'] : null,
            variables: $data['variables'] !== null ? array_map(RegressionVariableDto::fromArray(...), $data['variables']) : null,
            rSquared: $data['r_squared'] !== null ? (float) $data['r_squared'] : null,
            adjustedRSquared: $data['adjusted_r_squared'] !== null ? (float) $data['adjusted_r_squared'] : null,
            rmse: $data['rmse'] !== null ? (float) $data['rmse'] : null,
            mae: $data['mae'] !== null ? (float) $data['mae'] : null,
        );
    }

    public function toLivewire(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenantId,
            'assessment_id' => $this->assessmentId,
            'variable_selection_id' => $this->variableSelectionId,
            'sampling_campaign_id' => $this->samplingCampaignId,
            'method' => $this->method->value,
            'version' => $this->version,
            'status' => $this->status->value,
            'error' => $this->error,
            'issued_by' => $this->issuedBy,
            'created_at' => $this->createdAt->toISOString(),
            'model_metadata' => $this->modelMetadata?->toLivewire(),
            'correlation_pairs' => $this->correlationPairs !== null ? array_map(fn (CorrelationPairDto $p) => $p->toLivewire(), $this->correlationPairs) : null,
            'intercept' => $this->intercept,
            'variables' => $this->variables !== null ? array_map(fn (RegressionVariableDto $v) => $v->toLivewire(), $this->variables) : null,
            'r_squared' => $this->rSquared,
            'adjusted_r_squared' => $this->adjustedRSquared,
            'rmse' => $this->rmse,
            'mae' => $this->mae,
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }

    public function isCorrelation(): bool
    {
        return $this->method->isCorrelation();
    }

    /**
     * A generic formula string built from this run's own real intercept +
     * variables + dependent_variable_code (Wave 6 spec §4: "Formula") —
     * the API doesn't return a literal formula string, so this composes
     * one from data that's entirely real; never used for non-MLR runs.
     */
    public function formula(): ?string
    {
        if ($this->status !== PredictionRunStatus::Completed || $this->variables === null || $this->intercept === null) {
            return null;
        }

        $dependent = $this->modelMetadata?->dependentVariableCode ?? 'y';
        $terms = array_map(
            fn (RegressionVariableDto $v) => sprintf('%+.4f × %s', $v->coefficient, $v->code),
            $this->variables,
        );

        return sprintf('%s = %.4f %s', $dependent, $this->intercept, implode(' ', $terms));
    }
}
