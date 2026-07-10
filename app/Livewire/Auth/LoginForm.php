<?php

namespace App\Livewire\Auth;

use Livewire\Attributes\Validate;
use Livewire\Form;

/**
 * One Form object per wizard/form step (Wave 0 spec §3) — keeps
 * LoginPage's own validation boundary limited to exactly these two
 * fields.
 */
class LoginForm extends Form
{
    #[Validate('required|email')]
    public string $email = '';

    #[Validate('required|string')]
    public string $password = '';
}
