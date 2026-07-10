<?php

use Illuminate\Support\Facades\Blade;

it('renders the label and value', function () {
    $html = Blade::render('<x-stat-card label="Assessments" :value="24" />');

    expect($html)->toContain('Assessments');
    expect($html)->toContain('24');
});

it('shows an upward delta in the green/up tone', function () {
    $html = Blade::render('<x-stat-card label="Assessments" :value="24" delta="12%" delta-direction="up" />');

    expect($html)->toContain('12%');
    expect($html)->toContain('text-status-green');
    expect($html)->toContain('▲');
});

it('shows a downward delta in the red/down tone', function () {
    $html = Blade::render('<x-stat-card label="Assessments" :value="24" delta="3%" delta-direction="down" />');

    expect($html)->toContain('text-status-red');
    expect($html)->toContain('▼');
});

it('omits the delta line entirely when none is given', function () {
    $html = Blade::render('<x-stat-card label="Assessments" :value="24" />');

    expect($html)->not->toContain('▲')->not->toContain('▼');
});
