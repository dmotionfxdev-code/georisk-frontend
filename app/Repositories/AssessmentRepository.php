<?php

namespace App\Repositories;

use App\DTOs\AssessmentDto;
use App\DTOs\AssessmentWorkflowDto;
use App\DTOs\CursorPageDto;
use App\Enums\HazardType;
use App\Services\GeoRisk\ApiClientContract;

/**
 * A thin, typed wrapper over the real GeoRisk API — one method per
 * API-contract row in the Frontend Component Architecture doc, nothing
 * else. No business logic, no Livewire dependency, fully mockable in a
 * component test by binding a fake ApiClientContract.
 */
class AssessmentRepository
{
    public function __construct(private readonly ApiClientContract $client)
    {
    }

    /**
     * GET /assessments — assessment:view, cursor-paginated. `$hazardType`
     * is Wave 2's addition — purely additive, existing callers that never
     * pass it are unaffected (Wave 0/1 behavior unchanged).
     */
    public function list(?string $cursor = null, ?string $status = null, ?HazardType $hazardType = null): CursorPageDto
    {
        $query = array_filter([
            'cursor' => $cursor,
            'status' => $status,
            'hazard_type' => $hazardType?->value,
        ]);

        $response = $this->client->get('/assessments', $query);

        return CursorPageDto::fromArray($response, AssessmentDto::fromArray(...));
    }

    /** GET /assessments/{id} — assessment:view. */
    public function find(string $id): AssessmentDto
    {
        return AssessmentDto::fromArray($this->client->get("/assessments/{$id}"));
    }

    /** POST /assessments — assessment:manage. */
    public function create(string $name, HazardType $hazardType): AssessmentDto
    {
        return AssessmentDto::fromArray($this->client->post('/assessments', [
            'name' => $name,
            'hazard_type' => $hazardType->value,
        ]));
    }

    /** POST /assessments/{id}/actions/mark-ready — assessment:manage. */
    public function markReady(string $id): AssessmentDto
    {
        return AssessmentDto::fromArray($this->client->post("/assessments/{$id}/actions/mark-ready"));
    }

    /** POST /assessments/{id}/actions/archive — assessment:archive. */
    public function archive(string $id): AssessmentDto
    {
        return AssessmentDto::fromArray($this->client->post("/assessments/{$id}/actions/archive"));
    }

    /** POST /assessments/{id}/actions/cancel — assessment:cancel. */
    public function cancel(string $id, string $reason): AssessmentDto
    {
        return AssessmentDto::fromArray($this->client->post("/assessments/{$id}/actions/cancel", [
            'reason' => $reason,
        ]));
    }

    /**
     * POST /assessments/{id}/actions/start-workflow — assessment:manage.
     * READY -> RUNNING only; the backend rejects this from any other
     * status (LEGAL_TRANSITIONS), and rejects a template that isn't
     * PUBLISHED or doesn't match this assessment's hazard type.
     */
    public function startWorkflow(string $id, string $workflowTemplateId): AssessmentDto
    {
        return AssessmentDto::fromArray($this->client->post("/assessments/{$id}/actions/start-workflow", [
            'workflow_template_id' => $workflowTemplateId,
        ]));
    }

    /** GET /assessments/{id}/workflow — assessment:view. The DAG + per-stage progress (Wave 2 §Workflow tab). */
    public function getWorkflow(string $id): AssessmentWorkflowDto
    {
        return AssessmentWorkflowDto::fromArray($this->client->get("/assessments/{$id}/workflow"));
    }
}
