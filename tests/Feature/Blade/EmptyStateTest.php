<?php

use Illuminate\Support\Facades\Blade;

it('renders the title and message', function () {
    $html = Blade::render('<x-empty-state title="No assessments yet" message="Create your first one." />');

    expect($html)->toContain('No assessments yet');
    expect($html)->toContain('Create your first one.');
});

it('omits the message paragraph when none is given', function () {
    $html = Blade::render('<x-empty-state title="Nothing here yet" />');

    expect($html)->toContain('Nothing here yet');
});

it('renders a default title when none is given', function () {
    $html = Blade::render('<x-empty-state />');

    expect($html)->toContain('Nothing here yet');
});
