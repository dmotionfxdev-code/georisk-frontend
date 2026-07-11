<?php

use App\Enums\RoleName;
use App\Livewire\Profile\ProfilePage;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, []);
});

function fakeMeResponse(array $overrides = []): array
{
    return array_merge([
        'id' => 'user-1', 'tenant_id' => 'tenant-1', 'email' => 'analyst@acme-response.test',
        'role_name' => 'ANALYST', 'status' => 'ACTIVE', 'created_at' => now()->subMonths(3)->toISOString(),
        'updated_at' => now()->toISOString(), 'last_login_at' => now()->subHour()->toISOString(),
    ], $overrides);
}

it('renders the real profile from GET /users/me, never a hardcoded value', function () {
    Http::fake(['*/users/me' => Http::response(fakeMeResponse(['email' => 'real.person@acme-response.test']), 200)]);

    Livewire::test(ProfilePage::class)
        ->assertSet('loaded', true)
        ->assertSee('real.person@acme-response.test')
        ->assertSee('Analyst');
});

it('surfaces the real backend error message when the profile fails to load', function () {
    Http::fake(['*/users/me' => Http::response(['detail' => 'Session is no longer valid.'], 401)]);

    Livewire::test(ProfilePage::class)
        ->assertSet('loaded', false)
        ->assertSet('loadError', 'Session is no longer valid.');
});

it('changes the real password via POST /users/me/password', function () {
    Http::fake([
        '*/users/me/password' => Http::response(null, 204),
        '*/users/me' => Http::response(fakeMeResponse(), 200),
    ]);

    Livewire::test(ProfilePage::class)
        ->set('currentPassword', 'the-current-password')
        ->set('newPassword', 'a-brand-new-password-123')
        ->set('newPasswordConfirmation', 'a-brand-new-password-123')
        ->call('changePassword')
        ->assertSet('passwordError', null)
        ->assertSet('currentPassword', '');

    Http::assertSent(fn ($request) => str_contains($request->url(), '/users/me/password')
        && $request['current_password'] === 'the-current-password'
        && $request['new_password'] === 'a-brand-new-password-123');
});

it('shows the real backend rejection verbatim when the current password is wrong', function () {
    Http::fake([
        '*/users/me/password' => Http::response(['detail' => 'Current password is incorrect.'], 422),
        '*/users/me' => Http::response(fakeMeResponse(), 200),
    ]);

    Livewire::test(ProfilePage::class)
        ->set('currentPassword', 'the-wrong-password')
        ->set('newPassword', 'a-brand-new-password-123')
        ->set('newPasswordConfirmation', 'a-brand-new-password-123')
        ->call('changePassword')
        ->assertSet('passwordError', 'Current password is incorrect.');
});

it('requires the new password confirmation to match before ever calling the API', function () {
    Http::fake(['*/users/me' => Http::response(fakeMeResponse(), 200)]);

    Livewire::test(ProfilePage::class)
        ->set('currentPassword', 'the-current-password')
        ->set('newPassword', 'a-brand-new-password-123')
        ->set('newPasswordConfirmation', 'does-not-match')
        ->call('changePassword')
        ->assertHasErrors(['newPasswordConfirmation']);

    Http::assertNotSent(fn ($request) => str_contains($request->url(), '/users/me/password'));
});
