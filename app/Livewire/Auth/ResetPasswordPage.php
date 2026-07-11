<?php

namespace App\Livewire\Auth;

use App\Services\GeoRisk\AuthApi;
use App\Services\GeoRisk\Exceptions\ApiUnavailableException;
use App\Services\GeoRisk\Exceptions\ApiValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * Production Readiness wave — Part 5 (Forgot Password's confirm step:
 * POST /auth/password-reset/confirm). The reset token arrives as a real
 * query-string param on the link the backend's own email would contain
 * (`?token=...`) — this app never generates or validates the token
 * itself, it only relays it to the real backend.
 */
#[Layout('layouts.guest')]
class ResetPasswordPage extends Component
{
    #[Url]
    public string $token = '';

    #[Validate('required|string|min:12')]
    public string $newPassword = '';

    #[Validate('required|same:newPassword')]
    public string $newPasswordConfirmation = '';

    public bool $done = false;

    public ?string $bannerError = null;

    public function submit(AuthApi $auth): void
    {
        $this->bannerError = null;

        if ($this->token === '') {
            $this->bannerError = 'This reset link is missing its token — request a new one.';

            return;
        }

        $this->validate();

        try {
            $auth->confirmPasswordReset($this->token, $this->newPassword);
        } catch (ApiValidationException $e) {
            // Real backend rejection verbatim — e.g. an expired or
            // already-used reset token.
            $this->bannerError = $e->getMessage();

            return;
        } catch (ApiUnavailableException $e) {
            $this->bannerError = $e->getMessage();

            return;
        }

        $this->done = true;
    }

    public function render()
    {
        return view('auth.reset-password');
    }
}
