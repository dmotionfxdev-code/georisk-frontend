<?php

namespace App\Enums;

use App\Contracts\HasStatusTone;

/**
 * Wave 10 — a generic Active/Inactive status for <x-status-chip>, used by
 * AlertRule.is_active and NotificationSubscription.is_active (both plain
 * booleans on the real backend responses, not a named enum there — this
 * exists purely so the chip shows the correct real label instead of
 * misusing an unrelated enum's DRAFT/FINALIZED wording).
 */
enum ActiveStatus: string implements HasStatusTone
{
    case Active = 'ACTIVE';
    case Inactive = 'INACTIVE';

    public static function fromBool(bool $isActive): self
    {
        return $isActive ? self::Active : self::Inactive;
    }

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Inactive => 'Inactive',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Active => 'green',
            self::Inactive => 'dim',
        };
    }
}
