<?php

use Illuminate\Support\Facades\Blade;

it('renders the requested number of skeleton rows for the table variant', function () {
    $html = Blade::render('<x-loading-state variant="table" :rows="3" />');

    expect(substr_count($html, 'skeleton-bar'))->toBeGreaterThanOrEqual(3 * 3); // 3 bars per row, at least
});

it('renders the cards variant with a grid', function () {
    $html = Blade::render('<x-loading-state variant="cards" :rows="4" />');

    expect($html)->toContain('grid-cols-2');
});

it('renders a plain text variant by default for any other value', function () {
    $html = Blade::render('<x-loading-state variant="text" :rows="2" />');

    expect(substr_count($html, 'skeleton-bar'))->toBe(2);
});

it('carries an aria-label so a screen reader announces the loading state', function () {
    $html = Blade::render('<x-loading-state />');

    expect($html)->toContain('aria-label="Loading"');
});
