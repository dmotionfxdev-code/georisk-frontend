<?php

use App\Enums\RoleName;
use Illuminate\Support\Facades\Blade;

it('shows content when the user holds the exact permission', function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:manage']);

    $html = Blade::render('<x-permission-gate permission="assessment:manage">create</x-permission-gate>');

    expect($html)->toContain('create');
});

it('hides content when the user does not hold the permission', function () {
    actingAsGeoRisk(RoleName::Viewer, ['assessment:view']);

    $html = Blade::render('<x-permission-gate permission="assessment:manage">create</x-permission-gate>');

    expect($html)->not->toContain('create');
});

it('always shows content when no permission is given — used for DataTable\'s unconditional row actions', function () {
    actingAsGeoRisk(RoleName::Viewer, []);

    $html = Blade::render('<x-permission-gate>always visible</x-permission-gate>');

    expect($html)->toContain('always visible');
});

it('supports "any" mode across a list of permissions, matching if at least one is held', function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view']);

    $html = Blade::render(
        '<x-permission-gate :permission="[\'assessment:manage\', \'assessment:view\']" mode="any">visible</x-permission-gate>'
    );

    expect($html)->toContain('visible');
});

it('supports "all" mode, requiring every permission to be held', function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view']);

    $html = Blade::render(
        '<x-permission-gate :permission="[\'assessment:manage\', \'assessment:view\']" mode="all">visible</x-permission-gate>'
    );

    expect($html)->not->toContain('visible');
});

it('hides content from a guest with no session at all', function () {
    $html = Blade::render('<x-permission-gate permission="assessment:view">secret</x-permission-gate>');

    expect($html)->not->toContain('secret');
});
