<?php

use App\Support\RiskMapSvgRenderer;

function sampleRiskGeojson(string $level = 'LOW'): array
{
    return [
        'type' => 'FeatureCollection',
        'features' => [
            [
                'type' => 'Feature',
                'geometry' => ['type' => 'Polygon', 'coordinates' => [[[38.85, -7.95], [38.85, -8.00], [38.90, -8.00], [38.90, -7.95], [38.85, -7.95]]]],
                'properties' => ['risk_level' => $level],
            ],
        ],
    ];
}

it('renders an SVG containing the real polygon geometry as a path', function () {
    $svg = RiskMapSvgRenderer::render(sampleRiskGeojson(), [38.85, -8.00, 38.90, -7.95]);

    expect($svg)->toContain('<svg')
        ->toContain('<path')
        ->toContain('fill="#16a34a"'); // LOW
});

it('colors each known risk level distinctly, matching the interactive map JS palette', function () {
    expect(RiskMapSvgRenderer::render(sampleRiskGeojson('MODERATE'), [38.85, -8.00, 38.90, -7.95]))->toContain('#d97706')
        ->and(RiskMapSvgRenderer::render(sampleRiskGeojson('HIGH'), [38.85, -8.00, 38.90, -7.95]))->toContain('#ea580c')
        ->and(RiskMapSvgRenderer::render(sampleRiskGeojson('SEVERE'), [38.85, -8.00, 38.90, -7.95]))->toContain('#b91c1c');
});

it('includes a legend, a north arrow, and a scale bar', function () {
    $svg = RiskMapSvgRenderer::render(sampleRiskGeojson(), [38.85, -8.00, 38.90, -7.95]);

    expect($svg)->toContain('RISK LEVEL')
        ->toContain('>N<') // north arrow label
        ->toMatch('/\d+(\.\d+)? (m|km)/'); // scale bar label
});

it('never fabricates a legend entry for a risk_level that is not actually present', function () {
    $svg = RiskMapSvgRenderer::render(sampleRiskGeojson('LOW'), [38.85, -8.00, 38.90, -7.95]);

    expect($svg)->toContain('LOW')
        ->not->toContain('MODERATE')
        ->not->toContain('SEVERE');
});

it('renders Point geometry as a circle without error', function () {
    $geojson = [
        'type' => 'FeatureCollection',
        'features' => [[
            'type' => 'Feature',
            'geometry' => ['type' => 'Point', 'coordinates' => [38.87, -7.97]],
            'properties' => ['risk_level' => 'HIGH'],
        ]],
    ];

    $svg = RiskMapSvgRenderer::render($geojson, [38.85, -8.00, 38.90, -7.95]);

    expect($svg)->toContain('<circle');
});

it('handles an empty FeatureCollection without error, rendering no legend', function () {
    $svg = RiskMapSvgRenderer::render(['type' => 'FeatureCollection', 'features' => []], [38.85, -8.00, 38.90, -7.95]);

    expect($svg)->toContain('<svg')
        ->not->toContain('RISK LEVEL');
});
