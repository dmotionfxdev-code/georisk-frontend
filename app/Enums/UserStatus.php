<?php

namespace App\Enums;

/** Copied verbatim from georisk-platform's identity.value_objects (UserStatus). */
enum UserStatus: string
{
    case Invited = 'INVITED';
    case Active = 'ACTIVE';
    case Suspended = 'SUSPENDED';
    case Deactivated = 'DEACTIVATED';

    public function label(): string
    {
        return ucfirst(strtolower($this->value));
    }

    /** Its own axis from AssessmentStatus's tone() — a user account state, not a workflow state. */
    public function tone(): string
    {
        return match ($this) {
            self::Invited => 'neutral',
            self::Active => 'green',
            self::Suspended => 'amber',
            self::Deactivated => 'red',
        };
    }
}
