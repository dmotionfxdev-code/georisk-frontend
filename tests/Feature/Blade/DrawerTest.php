<?php

use Illuminate\Support\Facades\Blade;

it('renders with its name wired into the open-drawer listener', function () {
    $html = Blade::render('<x-drawer name="filters" title="Filters">form goes here</x-drawer>');

    expect($html)->toContain("'filters'");
    expect($html)->toContain('open-drawer.window');
    expect($html)->toContain('Filters');
});

it('slides in from the right by default', function () {
    $html = Blade::render('<x-drawer name="d">content</x-drawer>');

    expect($html)->toContain('right-0');
    expect($html)->toContain('border-l');
});

it('slides in from the left when asked', function () {
    $html = Blade::render('<x-drawer name="d" side="left">content</x-drawer>');

    expect($html)->toContain('left-0');
    expect($html)->toContain('border-r');
});
