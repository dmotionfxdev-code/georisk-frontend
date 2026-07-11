<?php

namespace App\Livewire\Auth;

use App\Services\GeoRisk\AuthApi;
use App\Services\GeoRisk\Exceptions\ApiUnavailableException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * Production Readiness wave — Part 5 (Forgot Password, backend-supported:
 * POST /auth/password-reset/request). The real backend always returns the
 * same generic 202 whether or not the email is registered (its own
 * anti-enumeration hardening) — this page shows that identical message
 * regardless, never revealing which is true.
 */
#[Layout('layouts.guest')]
class ForgotPasswordPage extends Component
{
    #[Validate('required|email')]
    public string $email = '';

    public bool $submitted = false;

    public ?string $bannerError = null;

    public function submit(AuthApi $auth): void
    {
        $this->bannerError = null;
        $this->validate();

        try {
            $auth->requestPasswordReset($this->email);
        } catch (ApiUnavailableException $e) {
            $this->bannerError = $e->getMessage();

            return;
        }

        $this->submitted = true;
    }

    public function render()
    {
        return view('auth.forgot-password');
    }
}
