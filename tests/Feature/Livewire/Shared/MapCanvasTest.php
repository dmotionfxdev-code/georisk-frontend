<?php

use App\Livewire\Shared\MapCanvas;
use Livewire\Livewire;

it('mounts in draw mode with no initial geometry', function () {
    Livewire::test(MapCanvas::class)
        ->assertSet('mode', 'draw')
        ->assertSet('initialGeojson', null);
});

it('mounts in display mode carrying the existing AOI geometry', function () {
    $geometry = ['type' => 'Polygon', 'coordinates' => [[[38.85, -7.95], [38.95, -7.95], [38.95, -8.05], [38.85, -7.95]]]];

    Livewire::test(MapCanvas::class, ['initialGeojson' => $geometry, 'mode' => 'display'])
        ->assertSet('mode', 'display')
        ->assertSet('initialGeojson', $geometry);
});

it('bridges a browser-drawn polygon into a real Livewire event once JS calls back', function () {
    // This is the PHP-side half of the wire:ignore bridge (Wave 0 spec
    // §7) — it proves handleGeometryDrawn() dispatches correctly once
    // called. The JS-side half (Leaflet draw → $wire.call) needs an
    // actual browser and is covered by the Playwright spike test, not
    // this Pest suite.
    $geometry = ['type' => 'Polygon', 'coordinates' => [[[1, 1], [2, 1], [2, 2], [1, 1]]]];

    Livewire::test(MapCanvas::class)
        ->call('handleGeometryDrawn', $geometry)
        ->assertDispatched('geometry-drawn', geojson: $geometry);
});

it('gives every instance its own uuid so multiple maps on one page never collide', function () {
    $a = Livewire::test(MapCanvas::class);
    $b = Livewire::test(MapCanvas::class);

    expect($a->get('uuid'))->not->toBe($b->get('uuid'));
});

it('mounts in risk mode carrying the real risk GeoJSON and its declared CRS (Wave 12)', function () {
    $riskGeojson = ['type' => 'FeatureCollection', 'features' => []];

    Livewire::test(MapCanvas::class, ['mode' => 'risk', 'riskGeojson' => $riskGeojson, 'riskCrs' => 'EPSG:4326'])
        ->assertSet('mode', 'risk')
        ->assertSet('riskGeojson', $riskGeojson)
        ->assertSet('riskCrs', 'EPSG:4326');
});

it('defaults riskCrs to null when not passed, matching every pre-Wave-12 caller', function () {
    Livewire::test(MapCanvas::class, ['mode' => 'risk'])
        ->assertSet('riskCrs', null);
});
