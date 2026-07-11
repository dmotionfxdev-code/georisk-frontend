<?php

namespace App\Livewire\Profile;

use App\DTOs\UserDto;
use App\Repositories\UserRepository;
use App\Services\GeoRisk\Exceptions\ApiException;
use App\Services\GeoRisk\Exceptions\ApiValidationException;
use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * Production Readiness wave — User Profile (the "Additional Verification"
 * checklist names this page explicitly). Real GET /users/me data only —
 * id/tenant_id/email/role/status/created_at/updated_at/last_login_at is
 * everything the real UserResponse carries; there is no display name,
 * avatar, phone, or bio field anywhere on this backend's User entity, so
 * none is shown or collected here.
 */
class ProfilePage extends Component
{
    public bool $loaded = false;

    public ?string $loadError = null;

    public ?UserDto $profile = null;

    #[Validate('required|string')]
    public string $currentPassword = '';

    #[Validate('required|string|min:12')]
    public string $newPassword = '';

    #[Validate('required|same:newPassword')]
    public string $newPasswordConfirmation = '';

    public ?string $passwordError = null;

    public function mount(UserRepository $users): void
    {
        try {
            $this->profile = $users->me();
        } catch (ApiException $e) {
            $this->loadError = $e->getMessage();

            return;
        }

        $this->loaded = true;
    }

    public function changePassword(UserRepository $users): void
    {
        $this->passwordError = null;
        $this->validate();

        try {
            $users->changeOwnPassword($this->currentPassword, $this->newPassword);
        } catch (ApiValidationException $e) {
            // Real backend rejection verbatim — e.g. the current password
            // being wrong, or the new one failing the real length policy.
            $this->passwordError = $e->getMessage();

            return;
        } catch (ApiException $e) {
            $this->passwordError = $e->getMessage();

            return;
        }

        $this->reset(['currentPassword', 'newPassword', 'newPasswordConfirmation']);
        $this->dispatch('toast', message: 'Password changed.', severity: 'success');
    }

    public function render()
    {
        return view('pages.profile.index')->layout('layouts.app', [
            'activeSection' => 'profile',
            'title' => 'Profile — NOVA GeoRisk',
        ]);
    }
}
