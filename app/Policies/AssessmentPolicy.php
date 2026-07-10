<?php

namespace App\Policies;

use App\DTOs\AssessmentDto;
use App\DTOs\AuthenticatedUserDto;
use App\Enums\PermissionCode;

/**
 * Every check here is a straight permission-code lookup against the JWT's
 * own permissions claim (App\DTOs\AuthenticatedUserDto::hasPermission) —
 * there is no separate client-side ROLE_PERMISSIONS mirror to drift out
 * of sync with the backend. This is a UI-level convenience only: the
 * FastAPI backend enforces the real boundary on every actual API call
 * regardless of what `$user->can(...)` returns here (component
 * architecture doc §01's permission pattern).
 */
class AssessmentPolicy
{
    public function viewAny(AuthenticatedUserDto $user): bool
    {
        return $user->hasPermission(PermissionCode::AssessmentView);
    }

    public function view(AuthenticatedUserDto $user, AssessmentDto $assessment): bool
    {
        return $user->hasPermission(PermissionCode::AssessmentView);
    }

    public function create(AuthenticatedUserDto $user): bool
    {
        return $user->hasPermission(PermissionCode::AssessmentManage);
    }

    public function markReady(AuthenticatedUserDto $user, AssessmentDto $assessment): bool
    {
        return $user->hasPermission(PermissionCode::AssessmentManage);
    }

    public function archive(AuthenticatedUserDto $user, AssessmentDto $assessment): bool
    {
        return $user->hasPermission(PermissionCode::AssessmentArchive);
    }

    public function cancel(AuthenticatedUserDto $user, AssessmentDto $assessment): bool
    {
        return $user->hasPermission(PermissionCode::AssessmentCancel);
    }
}
