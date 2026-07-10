<?php

use App\Enums\RoleName;
use App\Livewire\Assessments\AssessmentDetailPage;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakeAoiResponse(array $overrides = []): array
{
    return array_merge([
        'id' => 'aoi-1',
        'tenant_id' => 'tenant-1',
        'assessment_id' => 'assessment-1',
        'version' => 1,
        'status' => 'ACTIVE',
        'geometry' => ['type' => 'Polygon', 'coordinates' => [[[1, 1], [2, 1], [2, 2], [1, 1]]]],
        'name' => 'Rufiji Basin — Q3 Flood Watch — AOI',
        'source' => 'DRAWN',
        'notes' => '',
        'area_m2' => 2_000_000.0,
        'perimeter_m' => 6_000.0,
        'centroid_longitude' => 1.5,
        'centroid_latitude' => 1.5,
        'bbox' => ['min_lon' => 1, 'min_lat' => 1, 'max_lon' => 2, 'max_lat' => 2],
        'created_by' => 'user-1',
        'created_at' => now()->toISOString(),
    ], $overrides);
}

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'assessment:manage']);
});

it('replaces an existing AOI with a new version rather than mutating it in place — Edit/Replace is just drawing again', function () {
    Http::fake([
        '*/assessments/assessment-1' => Http::response([
            'id' => 'assessment-1', 'tenant_id' => 't', 'name' => 'X', 'hazard_type' => 'FLOOD',
            'status' => 'DRAFT', 'created_by' => 'u', 'created_at' => now()->toISOString(),
            'updated_at' => now()->toISOString(), 'cancellation_reason' => '',
        ], 200),
        '*/assessments/assessment-1/aoi' => Http::sequence()
            ->push(fakeAoiResponse(['version' => 1]), 200) // initial load
            ->push(fakeAoiResponse(['version' => 2, 'id' => 'aoi-2']), 201), // the redraw's POST
    ]);

    Livewire::test(AssessmentDetailPage::class, ['assessmentId' => 'assessment-1'])
        ->assertSee('Defined — v1')
        ->call('handleAoiDrawn', ['type' => 'Polygon', 'coordinates' => [[[3, 3], [4, 3], [4, 4], [3, 3]]]])
        ->assertSee('AOI saved — version 2.')
        ->assertSee('Defined — v2');
});

it('shows geometry statistics on the AOI Details/Metadata panel using the already-loaded AOI', function () {
    Http::fake([
        '*/assessments/assessment-1' => Http::response([
            'id' => 'assessment-1', 'tenant_id' => 't', 'name' => 'X', 'hazard_type' => 'FLOOD',
            'status' => 'DRAFT', 'created_by' => 'u', 'created_at' => now()->toISOString(),
            'updated_at' => now()->toISOString(), 'cancellation_reason' => '',
        ], 200),
        '*/assessments/assessment-1/aoi' => Http::response(fakeAoiResponse(['area_m2' => 4_000_000.0, 'perimeter_m' => 8_000.0]), 200),
        '*/assessments/assessment-1/aoi/versions' => Http::response(['data' => [fakeAoiResponse()]], 200),
    ]);

    Livewire::test(AssessmentDetailPage::class, ['assessmentId' => 'assessment-1'])
        ->assertSee('4.00 km²')
        ->assertSee('8.00 km');
});

// The "Draw polygon" button itself lives inside an Alpine <template x-if>,
// which server-rendered HTML always contains regardless of $mode (Alpine
// decides visibility client-side) — so what's actually testable at the
// Pest level is which mode MapCanvas was mounted with, via the literal
// mode argument Blade's @js() bakes into the x-data attribute. Each role
// gets its own test — actingAsGeoRisk's session write doesn't propagate
// to a guard already resolved earlier in the same test (WorkflowTimelineTest
// follows this same one-role-per-test convention).
it('mounts MapCanvas in draw mode for a user with assessment:manage', function () {
    Http::fake([
        '*/assessments/assessment-1' => Http::response([
            'id' => 'assessment-1', 'tenant_id' => 't', 'name' => 'X', 'hazard_type' => 'FLOOD',
            'status' => 'DRAFT', 'created_by' => 'u', 'created_at' => now()->toISOString(),
            'updated_at' => now()->toISOString(), 'cancellation_reason' => '',
        ], 200),
        '*/assessments/assessment-1/aoi' => Http::response(['detail' => 'Not found'], 404),
    ]);

    Livewire::test(AssessmentDetailPage::class, ['assessmentId' => 'assessment-1'])
        ->assertSee("'draw',", false);
});

it('mounts MapCanvas in read-only display mode for a user without assessment:manage', function () {
    actingAsGeoRisk(RoleName::Viewer, ['assessment:view']);

    Http::fake([
        '*/assessments/assessment-1' => Http::response([
            'id' => 'assessment-1', 'tenant_id' => 't', 'name' => 'X', 'hazard_type' => 'FLOOD',
            'status' => 'DRAFT', 'created_by' => 'u', 'created_at' => now()->toISOString(),
            'updated_at' => now()->toISOString(), 'cancellation_reason' => '',
        ], 200),
        '*/assessments/assessment-1/aoi' => Http::response(['detail' => 'Not found'], 404),
    ]);

    Livewire::test(AssessmentDetailPage::class, ['assessmentId' => 'assessment-1'])
        ->assertSee("'display',", false)
        ->assertDontSee("'draw',", false);
});
