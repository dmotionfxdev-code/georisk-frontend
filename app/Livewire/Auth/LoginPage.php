<?php

namespace App\Livewire\Auth;

use App\Services\GeoRisk\AuthApi;
use App\Services\GeoRisk\Exceptions\ApiAuthenticationException;
use App\Services\GeoRisk\Exceptions\ApiUnavailableException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest')]
class LoginPage extends Component
{
    public LoginForm $form;

    public ?string $bannerError = null;

    public function submit(AuthApi $auth): void
    {
        $this->bannerError = null;
        $this->form->validate();

        try {
            $auth->login($this->form->email, $this->form->password);
        } catch (ApiAuthenticationException $e) {
            $this->bannerError = $e->getMessage();

            return;
        } catch (ApiUnavailableException $e) {
            $this->bannerError = $e->getMessage();

            return;
        }

        $this->redirect(route('dashboard'), navigate: true);
    }

    public function render()
    {
        return view('auth.login');
    }
}
