<?php

namespace App\Repositories;

use App\DTOs\RiskLayerDto;
use App\Services\GeoRisk\ApiClientContract;
use App\Services\GeoRisk\Exceptions\ApiNotFoundException;

/**
 * Wave 8 — reads Sprint C's real spatial Risk Layer API. Read-only, same
 * as AnalysisRepository: a RiskLayer is produced solely by
 * CompositionRootRiskLayerService when a RISK StageResult completes,
 * never via a POST this class could issue.
 *
 * A 404 here is a benign, expected state per the backend's own
 * RiskLayerNotFoundError docstring — "the RISK stage hasn't completed
 * yet, or no Shapefile-sourced geometry dataset was cataloged for this
 * hazard type" — never surfaced as an error, always as null so the
 * caller renders an honest empty state instead of an error banner.
 */
class RiskLayerRepository
{
    public function __construct(private readonly ApiClientContract $client)
    {
    }

    /** GET /assessments/{id}/risk-layer — metadata only (no geometry). Null if none generated yet. */
    public function latest(string $assessmentId): ?RiskLayerDto
    {
        try {
            return RiskLayerDto::fromArray($this->client->get("/assessments/{$assessmentId}/risk-layer"));
        } catch (ApiNotFoundException) {
            return null;
        }
    }

    /**
     * GET /assessments/{id}/risk-layer.geojson — the real RFC 7946
     * FeatureCollection this hazard's risk layer was generated against.
     * Never fabricated: every feature traces back to a genuinely-uploaded
     * Shapefile feature (georisk-platform's risk_layer_generator.py).
     *
     * @return array{type: string, features: list<array>}|null
     */
    public function geojson(string $assessmentId): ?array
    {
        try {
            return $this->client->get("/assessments/{$assessmentId}/risk-layer.geojson");
        } catch (ApiNotFoundException) {
            return null;
        }
    }
}
