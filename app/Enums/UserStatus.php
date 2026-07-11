<?php

namespace App\Enums;

use App\Contracts\HasStatusTone;

/**
 * Copied verbatim from georisk-platform's identity.value_objects (UserStatus).
 * Production Readiness wave: implements HasStatusTone so the new Profile
 * page can render it with the same shared <x-status-chip> every other
 * lifecycle-status enum already uses — it already had matching label()/
 * tone() methods, just never a second consumer requiring the interface.
 */
enum UserStatus: string implements HasStatusTone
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
