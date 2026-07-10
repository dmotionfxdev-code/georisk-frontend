<?php

namespace App\View\Components;

use App\Enums\RoleName;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Gates by role hierarchy — Owner ⊃ Admin ⊃ Analyst ⊃ Viewer (component
 * architecture doc §01). Prefer <x-permission-gate> wherever a specific
 * permission code exists; reach for this only for the handful of things
 * that are genuinely role-shaped rather than permission-shaped (e.g. "the
 * Admin nav section," which isn't gated by any single permission code).
 *
 * This is a UI-level convenience only — the FastAPI backend enforces the
 * real boundary on every actual API call regardless of what this renders.
 */
class RoleGate extends Component
{
    private const HIERARCHY = [
        RoleName::Viewer->value => 0,
        RoleName::Analyst->value => 1,
        RoleName::Admin->value => 2,
        RoleName::Owner->value => 3,
    ];

    public RoleName $minimum;

    /** Accepts either `:minimum="RoleName::Admin"` or the plain string attribute `minimum="ADMIN"`. */
    public function __construct(RoleName|string $minimum)
    {
        $this->minimum = is_string($minimum) ? RoleName::from($minimum) : $minimum;
    }

    public function allowed(): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        return self::HIERARCHY[$user->role->value] >= self::HIERARCHY[$this->minimum->value];
    }

    public function render(): View
    {
        return view('components.role-gate');
    }
}
