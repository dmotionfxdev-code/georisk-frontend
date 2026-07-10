<?php

use App\View\Components\TrendCard;
use Illuminate\Support\Facades\Blade;

it('shows a "no data yet" message for an empty series', function () {
    $html = Blade::render('<x-trend-card label="Risk trend" :series="[]" />');

    expect($html)->toContain('No data yet');
});

it('scales bar heights relative to the series maximum', function () {
    $card = new TrendCard('Risk trend', [10.0, 20.0, 40.0]);

    $heights = $card->heights();

    expect($heights)->toHaveCount(3);
    expect($heights[2])->toBe(100); // the max value scales to 100%
    expect($heights[0])->toBeLessThan($heights[1]);
    expect($heights[1])->toBeLessThan($heights[2]);
});

it('never divides by zero for an all-zero series', function () {
    $card = new TrendCard('Risk trend', [0.0, 0.0, 0.0]);

    expect($card->heights())->toBe([8, 8, 8]);
});

it('renders the current value alongside the sparkline when given', function () {
    $html = Blade::render('<x-trend-card label="Risk trend" :series="[1,2,3]" current-value="0.11" />');

    expect($html)->toContain('0.11');
});

it('marks the last bar as the emphasized/current one', function () {
    $html = Blade::render('<x-trend-card label="Risk trend" :series="[1,2,3]" />');

    expect($html)->toContain('bg-brand');
});
