<?php

namespace App\Enums;

/**
 * Copied verbatim from georisk-platform's identity.value_objects.RoleName.
 * Fixed hierarchy, additive grants: Owner ⊃ Admin ⊃ Analyst ⊃ Viewer.
 */
enum RoleName: string
{
    case Owner = 'OWNER';
    case Admin = 'ADMIN';
    case Analyst = 'ANALYST';
    case Viewer = 'VIEWER';

    public function label(): string
    {
        return ucfirst(strtolower($this->value));
    }
}
