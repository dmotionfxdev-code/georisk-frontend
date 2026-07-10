<?php

namespace App\View\Components;

use App\Enums\PermissionCode;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * The permission primitive (component architecture doc §02) — every
 * "Analyst+"/"Admin+" annotation across the planning docs is, concretely,
 * this component wrapping a control. Checks the current user's
 * `permissions` claim straight off their JWT (App\DTOs\AuthenticatedUserDto
 * ::hasPermission) — no separate client-side ROLE_PERMISSIONS mirror to
 * drift out of sync with the backend.
 *
 * A null/empty permission always renders the slot — lets DataTable pass
 * an unconditional row action through the same component uniformly,
 * rather than branching around this gate at the call site.
 *
 * This is a UI-level convenience only: the FastAPI backend enforces the
 * real boundary on every actual API call regardless of what renders here.
 */
class PermissionGate extends Component
{
    /** @var list<PermissionCode> */
    public array $codes;

    /**
     * @param  string|list<string>|null  $permission  one code, or a list for multi-permission checks
     * @param  'any'|'all'  $mode  when $permission is a list
     */
    public function __construct(
        string|array|null $permission = null,
        public string $mode = 'any',
    ) {
        $values = $permission === null ? [] : (is_array($permission) ? $permission : [$permission]);
        $this->codes = array_map(PermissionCode::from(...), $values);
    }

    public function allowed(): bool
    {
        if (count($this->codes) === 0) {
            return true;
        }

        $user = auth()->user();

        if (! $user) {
            return false;
        }

        $checks = array_map(fn (PermissionCode $code) => $user->hasPermission($code), $this->codes);

        return $this->mode === 'all' ? ! in_array(false, $checks, true) : in_array(true, $checks, true);
    }

    public function render(): View
    {
        return view('components.permission-gate');
    }
}
