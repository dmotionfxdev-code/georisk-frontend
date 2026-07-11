<?php

use App\Livewire\Auth\ResetPasswordPage;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

it('confirms a real password reset given a valid token from the URL', function () {
    Http::fake(['*/auth/password-reset/confirm' => Http::response(null, 204)]);

    Livewire::test(ResetPasswordPage::class, ['token' => 'a-real-reset-token'])
        ->set('newPassword', 'a-new-real-password-123')
        ->set('newPasswordConfirmation', 'a-new-real-password-123')
        ->call('submit')
        ->assertSet('done', true);

    Http::assertSent(fn ($request) => str_contains($request->url(), '/auth/password-reset/confirm')
        && $request['reset_token'] === 'a-real-reset-token'
        && $request['new_password'] === 'a-new-real-password-123');
});

it('requires a token before ever calling the API', function () {
    Http::fake();

    Livewire::test(ResetPasswordPage::class, ['token' => ''])
        ->set('newPassword', 'a-new-real-password-123')
        ->set('newPasswordConfirmation', 'a-new-real-password-123')
        ->call('submit')
        ->assertSet('bannerError', 'This reset link is missing its token — request a new one.');

    Http::assertNothingSent();
});

it('shows the real backend rejection verbatim for an expired or already-used token', function () {
    Http::fake(['*/auth/password-reset/confirm' => Http::response(['detail' => 'This reset token is invalid or has expired.'], 422)]);

    Livewire::test(ResetPasswordPage::class, ['token' => 'an-expired-token'])
        ->set('newPassword', 'a-new-real-password-123')
        ->set('newPasswordConfirmation', 'a-new-real-password-123')
        ->call('submit')
        ->assertSet('done', false)
        ->assertSet('bannerError', 'This reset token is invalid or has expired.');
});

it('requires the confirmation to match before ever calling the API', function () {
    Http::fake();

    Livewire::test(ResetPasswordPage::class, ['token' => 'a-real-reset-token'])
        ->set('newPassword', 'a-new-real-password-123')
        ->set('newPasswordConfirmation', 'does-not-match')
        ->call('submit')
        ->assertHasErrors(['newPasswordConfirmation']);

    Http::assertNothingSent();
});
