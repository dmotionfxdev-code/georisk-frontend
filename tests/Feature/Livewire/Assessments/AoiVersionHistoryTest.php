<?php

use App\Enums\RoleName;
use App\Livewire\Assessments\AoiVersionHistory;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakeAoiVersionResponse(array $overrides = []): array
{
    return array_merge([
        'id' => 'aoi-v1',
        'tenant_id' => 'tenant-1',
        'assessment_id' => 'assessment-1',
        'version' => 1,
        'status' => 'SUPERSEDED',
        'geometry' => ['type' => 'Polygon', 'coordinates' => [[[35.0, -6.8], [35.1, -6.8], [35.1, -6.9], [35.0, -6.9], [35.0, -6.8]]]],
        'name' => 'Assessment 1 — AOI',
        'source' => 'DRAWN',
        'notes' => '',
        'area_m2' => 123_456.0,
        'perimeter_m' => 4_321.0,
        'centroid_longitude' => 35.05,
        'centroid_latitude' => -6.85,
        'bbox' => [35.0, -6.9, 35.1, -6.8],
        'created_by' => 'owner-1',
        'created_at' => now()->subDay()->toISOString(),
    ], $overrides);
}

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'assessment:manage']);
});

it('shows a loading skeleton before wire:init fires', function () {
    Livewire::test(AoiVersionHistory::class, ['assessmentId' => 'assessment-1'])
        ->assertSet('loaded', false);
});

it('loads real AOI versions and marks exactly one as active', function () {
    Http::fake(['*/assessments/assessment-1/aoi/versions' => Http::response([
        'data' => [
            fakeAoiVersionResponse(['id' => 'aoi-v1', 'version' => 1, 'status' => 'SUPERSEDED']),
            fakeAoiVersionResponse(['id' => 'aoi-v2', 'version' => 2, 'status' => 'ACTIVE']),
        ],
    ], 200)]);

    $component = Livewire::test(AoiVersionHistory::class, ['assessmentId' => 'assessment-1'])
        ->call('load');

    $component
        ->assertSet('loaded', true)
        ->assertSee('v1')
        ->assertSee('v2')
        ->assertSee('Active')
        ->assertSee('Superseded');

    expect($component->get('versions'))->toHaveCount(2);
});

it('surfaces the real backend error message when loading versions fails', function () {
    Http::fake(['*/assessments/assessment-1/aoi/versions' => Http::response(['detail' => 'Assessment not found'], 404)]);

    Livewire::test(AoiVersionHistory::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSet('loadError', 'Assessment not found');
});

it('shows geometry statistics computed from the real area/perimeter fields', function () {
    Http::fake(['*/assessments/assessment-1/aoi/versions' => Http::response([
        'data' => [fakeAoiVersionResponse(['area_m2' => 2_000_000.0, 'perimeter_m' => 6_000.0])],
    ], 200)]);

    Livewire::test(AoiVersionHistory::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSee('2.00 km²')
        ->assertSee('6.00 km');
});

it('selects two versions for compare and renders the compare-mode map, then clears the selection', function () {
    Http::fake(['*/assessments/assessment-1/aoi/versions' => Http::response([
        'data' => [
            fakeAoiVersionResponse(['id' => 'aoi-v1', 'version' => 1, 'status' => 'SUPERSEDED']),
            fakeAoiVersionResponse(['id' => 'aoi-v2', 'version' => 2, 'status' => 'ACTIVE']),
        ],
    ], 200)]);

    $component = Livewire::test(AoiVersionHistory::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->call('toggleCompare', 'aoi-v1')
        ->call('toggleCompare', 'aoi-v2');

    $component
        ->assertSet('compareSelection', ['aoi-v1', 'aoi-v2'])
        ->assertSee('Comparing v1')
        ->assertSee('v2');

    $component->call('clearCompare')->assertSet('compareSelection', []);
});

it('refreshes the version list when a new AOI version is saved elsewhere on the page', function () {
    Http::fake(['*/assessments/assessment-1/aoi/versions' => Http::sequence()
        ->push(['data' => [fakeAoiVersionResponse(['id' => 'aoi-v1', 'version' => 1])]], 200)
        ->push(['data' => [
            fakeAoiVersionResponse(['id' => 'aoi-v1', 'version' => 1, 'status' => 'SUPERSEDED']),
            fakeAoiVersionResponse(['id' => 'aoi-v2', 'version' => 2, 'status' => 'ACTIVE']),
        ]], 200),
    ]);

    Livewire::test(AoiVersionHistory::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSet('versions', fn ($versions) => count($versions) === 1)
        ->dispatch('geometry-drawn', geojson: ['type' => 'Polygon', 'coordinates' => []])
        ->assertSet('versions', fn ($versions) => count($versions) === 2);
});
