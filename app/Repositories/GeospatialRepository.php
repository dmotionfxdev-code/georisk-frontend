<?php

namespace App\Repositories;

use App\DTOs\AoiDto;
use App\Services\GeoRisk\ApiClientContract;
use App\Services\GeoRisk\Exceptions\ApiNotFoundException;

/**
 * Backs the MapCanvas spike's "display existing polygon" requirement and
 * AoiMapEditor's draw/save flow. assessment:view / manage — Geospatial
 * reuses Assessment's own permission codes (component architecture doc
 * §06), no dataset:* codes involved here.
 *
 * Wave 3 note: this class already *is* the AOI repository — it existed
 * before Wave 3 asked for one under that name. Renaming it (or standing
 * up a second, parallel `AoiRepository` that hits the identical `/aoi`
 * endpoints) would either break every Wave 0-2 caller or leave two
 * classes doing the same job, so `listVersions()` below is added here
 * instead. `SamplingRepository` (new this wave) is the actual new class,
 * since sampling campaigns genuinely didn't exist before.
 */
class GeospatialRepository
{
    public function __construct(private readonly ApiClientContract $client)
    {
    }

    /** GET /assessments/{id}/aoi — assessment:view. Null if none defined yet. */
    public function currentAoi(string $assessmentId): ?AoiDto
    {
        try {
            return AoiDto::fromArray($this->client->get("/assessments/{$assessmentId}/aoi"));
        } catch (ApiNotFoundException) {
            return null;
        }
    }

    /** POST /assessments/{id}/aoi — assessment:manage. Define or revise; body is a real GeoJSON Feature/geometry. */
    public function defineAoi(string $assessmentId, string $name, array $geometry, string $source = 'DRAWN'): AoiDto
    {
        return AoiDto::fromArray($this->client->post("/assessments/{$assessmentId}/aoi", [
            'source' => $source,
            'name' => $name,
            'geometry' => $geometry,
        ]));
    }

    /**
     * GET /assessments/{id}/aoi/versions — assessment:view (Wave 3). Every
     * version ever defined for this assessment, oldest first — exactly
     * one is ACTIVE (the current one), the rest are SUPERSEDED. There is
     * no delete endpoint anywhere in this API — an AOI version is
     * immutable evidence once created (component architecture doc §06's
     * "append-only/versioned" convention), not a row a user can remove.
     *
     * @return list<AoiDto>
     */
    public function listVersions(string $assessmentId): array
    {
        $response = $this->client->get("/assessments/{$assessmentId}/aoi/versions");

        return array_map(AoiDto::fromArray(...), $response['data']);
    }
}
