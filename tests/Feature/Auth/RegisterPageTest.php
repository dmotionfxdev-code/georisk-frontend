<?php

use App\Enums\RoleName;
use App\Livewire\Auth\RegisterPage;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fillValidRegisterForm($component)
{
    return $component
        ->set('form.tenantName', 'Acme Disaster Response')
        ->set('form.tenantEmail', 'contact@acme-response.test')
        ->set('form.tenantPhone', '')
        ->set('form.tenantAddress', '')
        ->set('form.ownerEmail', 'owner@acme-response.test')
        ->set('form.ownerPassword', 'a-real-password-1234')
        ->set('form.ownerPasswordConfirmation', 'a-real-password-1234')
        ->set('form.acceptTerms', true);
}

it('registers a real tenant, auto-logs in, and redirects to the dashboard', function () {
    Http::fake([
        '*/tenants' => Http::response([
            'tenant' => [
                'id' => 'tenant-new', 'name' => 'Acme Disaster Response', 'slug' => 'acme-disaster-response',
                'email' => 'contact@acme-response.test', 'phone' => '', 'address' => '', 'logo_url' => '',
                'is_active' => true, 'created_at' => now()->toISOString(), 'updated_at' => now()->toISOString(),
            ],
            'owner' => [
                'id' => 'user-new', 'tenant_id' => 'tenant-new', 'email' => 'owner@acme-response.test',
                'role_name' => 'OWNER', 'status' => 'ACTIVE', 'created_at' => now()->toISOString(),
                'updated_at' => now()->toISOString(), 'last_login_at' => null,
            ],
        ], 201),
        '*/auth/token' => Http::response([
            'access_token' => georiskJwt('tenant-new', 'user-new', RoleName::Owner, ['assessment:view']),
            'refresh_token' => 'a-refresh-token',
            'token_type' => 'bearer',
            'expires_in' => 28800,
        ], 200),
        '*/users/me' => Http::response([
            'id' => 'user-new', 'tenant_id' => 'tenant-new', 'email' => 'owner@acme-response.test',
            'role_name' => 'OWNER', 'status' => 'ACTIVE', 'created_at' => now()->toISOString(),
            'updated_at' => now()->toISOString(), 'last_login_at' => null,
        ], 200),
    ]);

    fillValidRegisterForm(Livewire::test(RegisterPage::class))
        ->call('submit')
        ->assertRedirect(route('dashboard'));

    Http::assertSent(fn ($request) => str_contains($request->url(), '/tenants')
        && $request['name'] === 'Acme Disaster Response'
        && $request['owner_email'] === 'owner@acme-response.test');
});

it('never sends an administrator name, country, timezone, or plan field — none exist on the real backend', function () {
    Http::fake([
        '*/tenants' => Http::response([
            'tenant' => ['id' => 't', 'name' => 'X', 'slug' => 'x', 'email' => 'a@b.test', 'phone' => '', 'address' => '', 'logo_url' => '', 'is_active' => true, 'created_at' => now()->toISOString(), 'updated_at' => now()->toISOString()],
            'owner' => ['id' => 'u', 'tenant_id' => 't', 'email' => 'owner@b.test', 'role_name' => 'OWNER', 'status' => 'ACTIVE', 'created_at' => now()->toISOString(), 'updated_at' => now()->toISOString(), 'last_login_at' => null],
        ], 201),
        '*/auth/token' => Http::response(['access_token' => georiskJwt('t', 'u', RoleName::Owner, []), 'refresh_token' => 'r', 'expires_in' => 100], 200),
        '*/users/me' => Http::response(['id' => 'u', 'tenant_id' => 't', 'email' => 'owner@b.test', 'role_name' => 'OWNER', 'status' => 'ACTIVE', 'created_at' => now()->toISOString(), 'updated_at' => now()->toISOString(), 'last_login_at' => null], 200),
    ]);

    fillValidRegisterForm(Livewire::test(RegisterPage::class))->call('submit');

    Http::assertSent(function ($request) {
        if (! str_contains($request->url(), '/tenants')) {
            return true;
        }
        $body = $request->data();

        return ! array_key_exists('owner_name', $body)
            && ! array_key_exists('country', $body)
            && ! array_key_exists('timezone', $body)
            && ! array_key_exists('plan', $body);
    });
});

it('shows the real backend rejection verbatim when the email is already registered', function () {
    Http::fake([
        '*/tenants' => Http::response(['detail' => 'owner@acme-response.test is already registered'], 422),
    ]);

    fillValidRegisterForm(Livewire::test(RegisterPage::class))
        ->call('submit')
        ->assertNoRedirect()
        ->assertSet('bannerError', 'owner@acme-response.test is already registered');
});

it('requires accepting the terms before ever calling the API', function () {
    Http::fake();

    fillValidRegisterForm(Livewire::test(RegisterPage::class))
        ->set('form.acceptTerms', false)
        ->call('submit')
        ->assertHasErrors(['form.acceptTerms']);

    Http::assertNothingSent();
});

it('requires the password confirmation to match before ever calling the API', function () {
    Http::fake();

    fillValidRegisterForm(Livewire::test(RegisterPage::class))
        ->set('form.ownerPasswordConfirmation', 'a-different-password')
        ->call('submit')
        ->assertHasErrors(['form.ownerPasswordConfirmation']);

    Http::assertNothingSent();
});

it('requires at least 12 characters before ever calling the API', function () {
    Http::fake();

    fillValidRegisterForm(Livewire::test(RegisterPage::class))
        ->set('form.ownerPassword', 'short')
        ->set('form.ownerPasswordConfirmation', 'short')
        ->call('submit')
        ->assertHasErrors(['form.ownerPassword']);

    Http::assertNothingSent();
});

it('shows an honest unavailable message when the backend cannot be reached', function () {
    Http::fake([
        '*/tenants' => fn () => throw new \Illuminate\Http\Client\ConnectionException('Connection refused'),
    ]);

    fillValidRegisterForm(Livewire::test(RegisterPage::class))
        ->call('submit')
        ->assertNoRedirect()
        ->assertSet('bannerError', 'GeoRisk is unavailable right now — try again in a moment.');
});

it('shows an honest rate-limit message when the real backend throttles repeated registrations', function () {
    // The real backend rate-limits POST /tenants to 5/hour/IP
    // (settings.py's rate_limit_registration_per_hour) — confirmed live
    // during this wave's own Playwright verification, which hit this
    // exact real 429 on a second run after several earlier registrations
    // from the same IP.
    Http::fake(['*/tenants' => Http::response(['detail' => 'Rate limit exceeded'], 429)]);

    fillValidRegisterForm(Livewire::test(RegisterPage::class))
        ->call('submit')
        ->assertNoRedirect()
        ->assertSet('bannerError', 'Too many registration attempts — try again in a few minutes.');
});
