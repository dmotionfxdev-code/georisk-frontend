<?php

namespace App\Repositories;

use App\DTOs\ReportDto;
use App\Services\GeoRisk\ApiClientContract;
use App\Services\GeoRisk\Exceptions\ApiNotFoundException;

/**
 * Wave 9 — the real backend Reporting API (georisk-platform's
 * contexts/reporting, present since Sprint 9, untouched by Sprints A-D).
 * Every method here is a thin pass-through to an already-existing
 * endpoint; this class adds no new backend capability.
 *
 * "No report yet" is a benign, expected 404 (matches RiskLayerRepository's
 * convention from Wave 8) — GET .../reports/latest 404s the same way
 * before a first report is ever generated.
 */
class ReportRepository
{
    public function __construct(private readonly ApiClientContract $client)
    {
    }

    /** GET /assessments/{id}/reports — every version ever generated, oldest first (report History). */
    public function list(string $assessmentId): array
    {
        $response = $this->client->get("/assessments/{$assessmentId}/reports");

        return array_map(ReportDto::fromArray(...), $response['data']);
    }

    /** GET /assessments/{id}/reports/latest — null if none generated yet. */
    public function latest(string $assessmentId): ?ReportDto
    {
        try {
            return ReportDto::fromArray($this->client->get("/assessments/{$assessmentId}/reports/latest"));
        } catch (ApiNotFoundException) {
            return null;
        }
    }

    /** GET /assessments/{id}/reports/{reportId} — a specific version (used by the report document view/PDF). */
    public function get(string $assessmentId, string $reportId): ?ReportDto
    {
        try {
            return ReportDto::fromArray($this->client->get("/assessments/{$assessmentId}/reports/{$reportId}"));
        } catch (ApiNotFoundException) {
            return null;
        }
    }

    /**
     * POST /assessments/{id}/reports/actions/generate — assessment:manage.
     * Always creates a brand-new DRAFT version (never overwrites); only
     * the Assessment itself is required, every other section (risk
     * summary/prediction/validation/dataset provenance) is best-effort on
     * the backend's own side (GenerateReportHandler's docstring).
     */
    public function generate(string $assessmentId): ReportDto
    {
        return ReportDto::fromArray($this->client->post("/assessments/{$assessmentId}/reports/actions/generate"));
    }

    /** POST /assessments/{id}/reports/{reportId}/actions/finalize — assessment:manage. DRAFT -> FINALIZED, one-way. */
    public function finalize(string $assessmentId, string $reportId): ReportDto
    {
        return ReportDto::fromArray($this->client->post("/assessments/{$assessmentId}/reports/{$reportId}/actions/finalize"));
    }

    /** GET /dashboard/reports — every report across every assessment this tenant can see (the global Reports section). */
    public function listForTenant(): array
    {
        $response = $this->client->get('/dashboard/reports');

        return array_map(ReportDto::fromArray(...), $response['data']);
    }
}
