<?php

namespace App\Livewire\Auth;

use Livewire\Attributes\Validate;
use Livewire\Form;

/**
 * Production Readiness wave — Tenant Registration (FREE plan only, no
 * billing). Fields collected are exactly what the real backend's
 * `RegisterTenantRequest` accepts (identity/interface/schemas.py) — no
 * Administrator Name / Country / Timezone / Plan field exists anywhere on
 * that request or on `TenantResponse`/`UserResponse`, so none of those are
 * collected here; inventing form fields with nowhere real to persist them
 * would be its own kind of fabrication. `acceptTerms` has no backend field
 * either — it is a real, required client-side gate on submission, not
 * data sent to or stored by the backend.
 */
class RegisterForm extends Form
{
    #[Validate('required|string|min:1|max:200')]
    public string $tenantName = '';

    #[Validate('required|email')]
    public string $tenantEmail = '';

    #[Validate('nullable|string|max:50')]
    public string $tenantPhone = '';

    #[Validate('nullable|string|max:255')]
    public string $tenantAddress = '';

    #[Validate('required|email')]
    public string $ownerEmail = '';

    #[Validate('required|string|min:12')]
    public string $ownerPassword = '';

    #[Validate('required|same:ownerPassword')]
    public string $ownerPasswordConfirmation = '';

    #[Validate('accepted')]
    public bool $acceptTerms = false;
}
