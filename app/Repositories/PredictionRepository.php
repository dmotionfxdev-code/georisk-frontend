<?php

namespace App\Repositories;

use App\DTOs\PredictionRunDto;
use App\Enums\PredictionMethod;
use App\Services\GeoRisk\ApiClientContract;

/**
 * Wave 6 — Prediction & Model Analysis. Nested under
 * `/assessments/{id}/predictions` (the real route), same "URL-path
 * convenience, not a real ownership relationship" reasoning as
 * Analysis's stage-results and Geospatial's aoi/sampling-campaigns.
 * assessment:view/assessment:manage — Prediction reuses Assessment's own
 * permission codes, no new ones (confirmed against the real route file).
 */
class PredictionRepository
{
    public function __construct(private readonly ApiClientContract $client)
    {
    }

    /** GET /assessments/{id}/predictions — assessment:view. Every PredictionRun ever recorded, every version, both methods mixed together. */
    public function list(string $assessmentId): array
    {
        $response = $this->client->get("/assessments/{$assessmentId}/predictions");

        return array_map(PredictionRunDto::fromArray(...), $response['data']);
    }

    /** GET /assessments/{id}/predictions/{id} — assessment:view. */
    public function get(string $assessmentId, string $predictionRunId): PredictionRunDto
    {
        return PredictionRunDto::fromArray($this->client->get("/assessments/{$assessmentId}/predictions/{$predictionRunId}"));
    }

    /**
     * POST /assessments/{id}/predictions/actions/run — assessment:manage.
     * Correlation (Pearson/Spearman/Kendall) or Multiple Linear Regression,
     * selected by `$method`. Note: the real handler catches its own domain
     * guard failures (unconfirmed VariableSelection, ungenerated sample
     * points, missing DEPENDENT variable for MLR, ...) internally and
     * returns a normal 201 with a FAILED PredictionRun carrying a real
     * `error` string — this almost never throws an ApiException the way
     * other actions do; check `$run->status` instead.
     */
    public function run(string $assessmentId, string $variableSelectionId, string $samplingCampaignId, PredictionMethod $method): PredictionRunDto
    {
        return PredictionRunDto::fromArray($this->client->post("/assessments/{$assessmentId}/predictions/actions/run", [
            'variable_selection_id' => $variableSelectionId,
            'sampling_campaign_id' => $samplingCampaignId,
            'method' => $method->value,
        ]));
    }
}
