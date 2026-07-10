<?php

use App\Enums\PermissionCode;
use App\Enums\RoleName;

it('redirects a guest to login', function () {
    $this->get('/dashboard')->assertRedirect('/login');
});

it('renders the dashboard shell for an authenticated user, inside the real app layout', function () {
    actingAsGeoRisk(RoleName::Owner, [PermissionCode::DashboardView->value]);

    $this->get('/dashboard')
        ->assertOk()
        ->assertSee('NOVA GeoRisk')
        ->assertSee('Executive overview')
        ->assertSee('Assessments'); // sidebar nav item
});

it('hides the Admin section from the sidebar entirely for an Analyst', function () {
    actingAsGeoRisk(RoleName::Analyst, [PermissionCode::AssessmentView->value]);

    $this->get('/dashboard')
        ->assertOk()
        ->assertDontSee('Admin / Owner only');
});

it('shows the Admin section marker for an Owner', function () {
    actingAsGeoRisk(RoleName::Owner, []);

    $this->get('/dashboard')
        ->assertOk()
        ->assertSee('Admin / Owner only');
});

it('shows the signed-in user\'s email and role badge in the top bar', function () {
    actingAsGeoRisk(RoleName::Analyst, [], email: 'j.otieno@novarex.test');

    $this->get('/dashboard')
        ->assertOk()
        ->assertSee('j.otieno@novarex.test')
        ->assertSee('Analyst');
});
