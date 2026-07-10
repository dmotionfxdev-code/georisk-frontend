<?php

namespace App\Repositories;

use App\DTOs\WorkflowTemplateDto;
use App\Enums\HazardType;
use App\Services\GeoRisk\ApiClientContract;

class WorkflowTemplateRepository
{
    public function __construct(private readonly ApiClientContract $client)
    {
    }

    /**
     * GET /workflow-templates — workflow_template:view. Unlike every other
     * list endpoint in this app, this one returns a plain array, not the
     * {data, next_cursor, has_more} cursor envelope — the backend route
     * genuinely declares `response_model=list[WorkflowTemplateResponse]`,
     * confirmed against the real source, not assumed for consistency with
     * everything else.
     *
     * @return list<WorkflowTemplateDto>
     */
    public function list(): array
    {
        $response = $this->client->get('/workflow-templates');

        return array_map(WorkflowTemplateDto::fromArray(...), $response);
    }

    /** GET /workflow-templates/{id} — workflow_template:view. */
    public function find(string $id): WorkflowTemplateDto
    {
        return WorkflowTemplateDto::fromArray($this->client->get("/workflow-templates/{$id}"));
    }

    /**
     * POST /workflow-templates — workflow_template:manage.
     *
     * @param  list<array{stage_type: string, required_predecessors?: list<string>, trigger_mode?: string, max_attempts?: int}>  $stageDefinitions
     */
    public function create(HazardType $hazardType, string $name, array $stageDefinitions): WorkflowTemplateDto
    {
        return WorkflowTemplateDto::fromArray($this->client->post('/workflow-templates', [
            'hazard_type' => $hazardType->value,
            'name' => $name,
            'stage_definitions' => $stageDefinitions,
        ]));
    }

    /** POST /workflow-templates/{id}/actions/publish — workflow_template:manage. */
    public function publish(string $id): WorkflowTemplateDto
    {
        return WorkflowTemplateDto::fromArray($this->client->post("/workflow-templates/{$id}/actions/publish"));
    }
}
