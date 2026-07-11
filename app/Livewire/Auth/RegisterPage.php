<?php

namespace App\Livewire\Auth;

use App\Services\GeoRisk\AuthApi;
use App\Services\GeoRisk\Exceptions\ApiUnavailableException;
use App\Services\GeoRisk\Exceptions\ApiValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Production Readiness wave — self-service Tenant Registration
 * (spec Part 4): Visitor -> Register -> real POST /tenants (creates a
 * real Tenant + real Owner User in one call) -> a real login against
 * those just-created credentials (the flow's own "Login" step, performed
 * automatically rather than asking the visitor to re-type what they just
 * entered) -> Dashboard. FREE plan only: no billing/plan field exists on
 * the real backend at all, so every registration is, by construction, on
 * the platform's only plan — never a fabricated "plan": "FREE" value sent
 * anywhere, since there is nowhere real to send it.
 */
#[Layout('layouts.guest')]
class RegisterPage extends Component
{
    public RegisterForm $form;

    public ?string $bannerError = null;

    public function submit(AuthApi $auth): void
    {
        $this->bannerError = null;
        $this->form->validate();

        try {
            $auth->register(
                tenantName: $this->form->tenantName,
                tenantEmail: $this->form->tenantEmail,
                tenantPhone: $this->form->tenantPhone,
                tenantAddress: $this->form->tenantAddress,
                ownerEmail: $this->form->ownerEmail,
                ownerPassword: $this->form->ownerPassword,
            );
        } catch (ApiValidationException $e) {
            // The real backend's own rejection, verbatim — e.g. "owner@x.com
            // is already registered" or "Could not derive a unique slug
            // from ...". Field-level errors (if any) also come straight
            // from the backend, never re-worded here.
            $this->bannerError = $e->getMessage();
            foreach ($e->errors as $field => $messages) {
                $this->addError("form.{$field}", $messages[0]);
            }

            return;
        } catch (ApiUnavailableException $e) {
            $this->bannerError = $e->getMessage();

            return;
        }

        // Real login against the credentials just registered — the
        // flow's own "Login" step, not skipped, just automated.
        try {
            $auth->login($this->form->ownerEmail, $this->form->ownerPassword);
        } catch (\Throwable) {
            // Registration itself succeeded (a real Tenant/Owner now
            // exist) — if the immediate follow-up login somehow fails,
            // send them to the real login form instead of losing the
            // fact that their account was created.
            $this->redirect(route('login'), navigate: true);

            return;
        }

        $this->redirect(route('dashboard'), navigate: true);
    }

    public function render()
    {
        return view('auth.register');
    }
}
