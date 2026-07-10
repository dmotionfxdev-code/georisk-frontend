<?php

namespace App\Repositories;

use App\DTOs\StageResultDto;
use App\Services\GeoRisk\ApiClientContract;

/**
 * Wave 4 — the Hazard Analysis tab's only new repository. Read-only, same
 * as the real API itself: a StageResult is produced solely by the
 * Workflow-Engine-triggered compute pipeline, never via a POST this class
 * could issue. assessment:view — a StageResult is read-only evidence
 * about an assessment the caller can already see (component architecture
 * doc §06, same reasoning as Geospatial's reuse of assessment:view/manage).
 */
class AnalysisRepository
{
    public function __construct(private readonly ApiClientContract $client)
    {
    }

    /**
     * GET /assessments/{id}/stage-results — every StageResult ever
     * recorded for this assessment, every stage, every version, oldest
     * version first per stage (confirmed against the real route — no
     * cursor/limit params, a plain {data: [...]} envelope). The Hazard
     * Analysis tab groups this by stage_type and keeps the latest version
     * per stage itself; this method doesn't pre-filter, so nothing here
     * has to guess what "latest" means on the caller's behalf.
     *
     * @return list<StageResultDto>
     */
    public function list(string $assessmentId): array
    {
        $response = $this->client->get("/assessments/{$assessmentId}/stage-results");

        return array_map(StageResultDto::fromArray(...), $response['data']);
    }
}
