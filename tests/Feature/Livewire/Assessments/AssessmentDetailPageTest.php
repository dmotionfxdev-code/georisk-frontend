<?php

use App\Enums\RoleName;
use App\Livewire\Assessments\AssessmentDetailPage;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'assessment:manage']);
});

function fakeAssessmentResponse(): array
{
    return [
        'id' => 'assessment-1',
        'tenant_id' => 'tenant-1',
        'name' => 'Rufiji Basin — Q3 Flood Watch',
        'hazard_type' => 'FLOOD',
        'status' => 'DRAFT',
        'created_by' => 'user-1',
        'created_at' => now()->toISOString(),
        'updated_at' => now()->toISOString(),
        'cancellation_reason' => '',
    ];
}

it('loads the real assessment and shows "not defined yet" with no AOI', function () {
    Http::fake([
        '*/assessments/assessment-1' => Http::response(fakeAssessmentResponse(), 200),
        '*/assessments/assessment-1/aoi' => Http::response(['detail' => 'Not found'], 404),
    ]);

    Livewire::test(AssessmentDetailPage::class, ['assessmentId' => 'assessment-1'])
        ->assertSee('Rufiji Basin')
        ->assertSee('Not defined yet');
});

it('persists a drawn polygon against this assessment when MapCanvas bubbles the event up', function () {
    Http::fake([
        '*/assessments/assessment-1' => Http::response(fakeAssessmentResponse(), 200),
        '*/assessments/assessment-1/aoi' => Http::sequence()
            ->push(['detail' => 'Not found'], 404) // initial load: no AOI yet
            ->push([ // the POST that follows handleAoiDrawn
                'id' => 'aoi-1',
                'tenant_id' => 'tenant-1',
                'assessment_id' => 'assessment-1',
                'version' => 1,
                'status' => 'ACTIVE',
                'geometry' => ['type' => 'Polygon', 'coordinates' => [[[1, 1], [2, 1], [2, 2], [1, 1]]]],
                'name' => 'Rufiji Basin — Q3 Flood Watch — AOI',
                'source' => 'DRAWN',
                'notes' => '',
                'area_m2' => 100.0,
                'perimeter_m' => 40.0,
                'centroid_longitude' => 1.5,
                'centroid_latitude' => 1.5,
                'bbox' => ['min_lon' => 1, 'min_lat' => 1, 'max_lon' => 2, 'max_lat' => 2],
                'created_by' => 'user-1',
                'created_at' => now()->toISOString(),
            ], 201),
    ]);

    Livewire::test(AssessmentDetailPage::class, ['assessmentId' => 'assessment-1'])
        ->call('handleAoiDrawn', ['type' => 'Polygon', 'coordinates' => [[[1, 1], [2, 1], [2, 2], [1, 1]]]])
        ->assertSee('AOI saved — version 1.');
});
