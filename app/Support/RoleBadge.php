<?php

namespace App\Support;

use App\Enums\RoleName;

/**
 * The one place that maps a role to a display tone — used by TopBar's
 * role chip and, later, the User Roster. Deliberately its own tiny
 * lookup rather than folded into RoleName itself, so the enum stays a
 * pure value type.
 */
final class RoleBadge
{
    /** One of the four --color-status-* tokens app.css already defines — no separate role palette for Wave 0. */
    public static function tone(RoleName $role): string
    {
        return match ($role) {
            RoleName::Owner => 'red',
            RoleName::Admin => 'amber',
            RoleName::Analyst => 'green',
            RoleName::Viewer => 'neutral',
        };
    }
}
