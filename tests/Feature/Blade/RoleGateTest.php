<?php

use App\Enums\RoleName;
use Illuminate\Support\Facades\Blade;

function renderRoleGate(): string
{
    return Blade::render('<x-role-gate minimum="ADMIN">secret content</x-role-gate>');
}

it('hides content from a role below the minimum', function () {
    actingAsGeoRisk(RoleName::Analyst, []);

    expect(renderRoleGate())->not->toContain('secret content');
});

it('shows content to a role exactly at the minimum', function () {
    actingAsGeoRisk(RoleName::Admin, []);

    expect(renderRoleGate())->toContain('secret content');
});

it('shows content to a role above the minimum', function () {
    actingAsGeoRisk(RoleName::Owner, []);

    expect(renderRoleGate())->toContain('secret content');
});

it('hides content from a Viewer entirely', function () {
    actingAsGeoRisk(RoleName::Viewer, []);

    expect(renderRoleGate())->not->toContain('secret content');
});

it('renders the fallback slot when the role is too low, if one is given', function () {
    actingAsGeoRisk(RoleName::Viewer, []);

    $html = Blade::render(
        '<x-role-gate minimum="ADMIN">secret<x-slot:fallback>not allowed</x-slot></x-role-gate>'
    );

    expect($html)->toContain('not allowed');
    expect($html)->not->toContain('secret');
});

it('hides content from a guest with no session at all', function () {
    expect(renderRoleGate())->not->toContain('secret content');
});
