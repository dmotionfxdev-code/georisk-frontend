<?php

use App\Livewire\Auth\ForgotPasswordPage;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

it('shows the same generic success message whether or not the email is registered (real backend anti-enumeration)', function () {
    Http::fake([
        '*/auth/password-reset/request' => Http::response(['detail' => 'If that email is registered, a password reset link has been sent.'], 202),
    ]);

    Livewire::test(ForgotPasswordPage::class)
        ->set('email', 'someone@acme-response.test')
        ->call('submit')
        ->assertSet('submitted', true)
        ->assertSee('If that email is registered');
});

it('validates the email before ever calling the API', function () {
    Http::fake();

    Livewire::test(ForgotPasswordPage::class)
        ->set('email', 'not-an-email')
        ->call('submit')
        ->assertHasErrors(['email']);

    Http::assertNothingSent();
});

it('shows an honest unavailable message when the backend cannot be reached', function () {
    Http::fake([
        '*/auth/password-reset/request' => fn () => throw new \Illuminate\Http\Client\ConnectionException('Connection refused'),
    ]);

    Livewire::test(ForgotPasswordPage::class)
        ->set('email', 'someone@acme-response.test')
        ->call('submit')
        ->assertSet('submitted', false)
        ->assertSet('bannerError', 'GeoRisk is unavailable right now — try again in a moment.');
});
