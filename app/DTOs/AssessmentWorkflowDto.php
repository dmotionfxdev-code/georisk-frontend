<?php

namespace App\DTOs;

use App\Enums\AssessmentStatus;
use Livewire\Wireable;

/** Mirrors georisk-platform's AssessmentWorkflowResponse (assessment/interface/workflow_schemas.py). */
final readonly class AssessmentWorkflowDto implements Wireable
{
    /** @param  list<StageProgressEntryDto>  $entries */
    public function __construct(
        public string $assessmentId,
        public ?string $workflowTemplateId,
        public AssessmentStatus $assessmentStatus,
        public array $entries,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            assessmentId: $data['assessment_id'],
            workflowTemplateId: $data['workflow_template_id'],
            assessmentStatus: AssessmentStatus::from($data['assessment_status']),
            entries: array_map(StageProgressEntryDto::fromArray(...), $data['entries']),
        );
    }

    public function toLivewire(): array
    {
        return [
            'assessment_id' => $this->assessmentId,
            'workflow_template_id' => $this->workflowTemplateId,
            'assessment_status' => $this->assessmentStatus->value,
            'entries' => array_map(fn (StageProgressEntryDto $e) => $e->toLivewire(), $this->entries),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
