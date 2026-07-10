<?php

namespace App\Enums;

/** Copied verbatim from georisk-platform's assessment.workflow_value_objects.WorkflowTemplateStatus. */
enum WorkflowTemplateStatus: string
{
    case Draft = 'DRAFT';
    case Published = 'PUBLISHED';
    case Deprecated = 'DEPRECATED';

    public function label(): string
    {
        return ucfirst(strtolower($this->value));
    }

    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Published => 'green',
            self::Deprecated => 'dim',
        };
    }
}
