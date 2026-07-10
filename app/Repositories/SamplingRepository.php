<?php

namespace App\Repositories;

use App\DTOs\SamplingCampaignDto;
use App\DTOs\SamplePointDto;
use App\Enums\AllocationMethod;
use App\Enums\OutputFormat;
use App\Enums\SamplingMethod;
use App\Services\GeoRisk\ApiClientContract;

/**
 * New this wave — sampling campaigns didn't exist before Wave 3. Same
 * shape as every other Repository: one method per API-contract row, no
 * business logic, no Livewire dependency (component architecture doc
 * §06). All routes are assessment-scoped and reuse assessment:view/manage
 * — Geospatial has never had its own permission codes.
 */
class SamplingRepository
{
    public function __construct(private readonly ApiClientContract $client)
    {
    }

    /**
     * GET /assessments/{id}/sampling-campaigns — assessment:view. A plain
     * {data: [...]} envelope, not the cursor-paginated shape — confirmed
     * against the real route, which has no cursor/limit params at all.
     *
     * @return list<SamplingCampaignDto>
     */
    public function list(string $assessmentId): array
    {
        $response = $this->client->get("/assessments/{$assessmentId}/sampling-campaigns");

        return array_map(SamplingCampaignDto::fromArray(...), $response['data']);
    }

    /** GET /assessments/{id}/sampling-campaigns/{id} — assessment:view. */
    public function find(string $assessmentId, string $campaignId): SamplingCampaignDto
    {
        return SamplingCampaignDto::fromArray(
            $this->client->get("/assessments/{$assessmentId}/sampling-campaigns/{$campaignId}")
        );
    }

    /**
     * POST /assessments/{id}/sampling-campaigns — assessment:manage.
     * Starts in DRAFT — `generatePoints()` is the separate action that
     * actually produces sample_points (SamplingCampaignStatus DRAFT ->
     * GENERATED).
     *
     * @param  list<array{label: string, proportion: float}>  $strata  empty for SIMPLE_RANDOM
     * @param  list<OutputFormat>  $outputFormats
     */
    public function create(
        string $assessmentId,
        string $aoiId,
        string $name,
        SamplingMethod $method,
        int $sampleSize,
        array $strata,
        AllocationMethod $allocationMethod,
        array $outputFormats,
        int $randomSeed = 12345,
    ): SamplingCampaignDto {
        return SamplingCampaignDto::fromArray($this->client->post("/assessments/{$assessmentId}/sampling-campaigns", [
            'aoi_id' => $aoiId,
            'name' => $name,
            'method' => $method->value,
            'sample_size' => $sampleSize,
            'strata' => $strata,
            'allocation_method' => $allocationMethod->value,
            'output_formats' => array_map(fn (OutputFormat $f) => $f->value, $outputFormats),
            'random_seed' => $randomSeed,
        ]));
    }

    /** POST .../sampling-campaigns/{id}/actions/generate-points — assessment:manage. */
    public function generatePoints(string $assessmentId, string $campaignId): SamplingCampaignDto
    {
        return SamplingCampaignDto::fromArray(
            $this->client->post("/assessments/{$assessmentId}/sampling-campaigns/{$campaignId}/actions/generate-points")
        );
    }

    /**
     * GET .../sampling-campaigns/{id}/points — assessment:view.
     *
     * @return list<SamplePointDto>
     */
    public function listPoints(string $assessmentId, string $campaignId): array
    {
        $response = $this->client->get("/assessments/{$assessmentId}/sampling-campaigns/{$campaignId}/points");

        return array_map(SamplePointDto::fromArray(...), $response['data']);
    }
}
