<?php

use App\Enums\RoleName;
use Illuminate\Support\Facades\Http;

function fakeReportForViewTest(array $overrides = []): array
{
    return array_merge([
        'id' => 'report-1',
        'tenant_id' => 'tenant-1',
        'assessment_id' => 'assessment-1',
        'version' => 1,
        'status' => 'DRAFT',
        'generated_at' => now()->toISOString(),
        'issued_by' => 'user-1',
        'error' => null,
        'finalized_by' => null,
        'finalized_at' => null,
        'strategy_version' => null,
        'formula_versions' => [],
        'assessment_summary' => [
            'assessment_id' => 'assessment-1',
            'name' => 'Rufiji Basin — Q3 Flood Watch',
            'hazard_type' => 'FLOOD',
            'status' => 'VALIDATED',
            'created_at' => now()->toISOString(),
            'aoi_name' => null,
            'aoi_version' => null,
            'aoi_area_m2' => null,
            'sampling_campaign_name' => null,
            'sample_count' => null,
        ],
        'risk_summary' => null,
        'predictor_summary' => [],
        'dataset_provenance' => [],
        'validation_summary' => null,
    ], $overrides);
}

function fakeNoRiskLayer(): void
{
    Http::fake([
        '*/assessments/assessment-1/risk-layer' => Http::response(['detail' => 'Not found'], 404),
        '*/assessments/assessment-1/aoi' => Http::response(['detail' => 'Not found'], 404),
    ]);
}

it('renders the on-screen report document with real data', function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view']);
    Http::fake([
        '*/assessments/assessment-1/reports/report-1' => Http::response(fakeReportForViewTest(), 200),
        '*/assessments/assessment-1/risk-layer' => Http::response(['detail' => 'Not found'], 404),
        '*/assessments/assessment-1/aoi' => Http::response(['detail' => 'Not found'], 404),
    ]);

    $response = $this->get('/assessments/assessment-1/reports/report-1');

    $response->assertOk();
    $response->assertSee('Rufiji Basin — Q3 Flood Watch');
    $response->assertSee('No Risk Layer GeoJSON is available', false);
});

it('returns 404 for a report id the backend does not recognize', function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view']);
    Http::fake([
        '*/assessments/assessment-1/reports/missing' => Http::response(['detail' => 'Not found'], 404),
    ]);

    $response = $this->get('/assessments/assessment-1/reports/missing');

    $response->assertNotFound();
});

it('requires assessment:view permission to view a report', function () {
    actingAsGeoRisk(RoleName::Viewer, []);

    $response = $this->get('/assessments/assessment-1/reports/report-1');

    $response->assertForbidden();
});

it('streams a real PDF for the same report', function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view']);
    Http::fake([
        '*/assessments/assessment-1/reports/report-1' => Http::response(fakeReportForViewTest(), 200),
        '*/assessments/assessment-1/risk-layer' => Http::response(['detail' => 'Not found'], 404),
        '*/assessments/assessment-1/aoi' => Http::response(['detail' => 'Not found'], 404),
    ]);

    $response = $this->get('/assessments/assessment-1/reports/report-1/pdf');

    $response->assertOk();
    $response->assertHeader('content-type', 'application/pdf');
    expect($response->getContent())->toStartWith('%PDF-');
});

it('sets an attachment Content-Disposition only when ?download=1 is present', function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view']);
    Http::fake([
        '*/assessments/assessment-1/reports/report-1' => Http::response(fakeReportForViewTest(), 200),
        '*/assessments/assessment-1/risk-layer' => Http::response(['detail' => 'Not found'], 404),
        '*/assessments/assessment-1/aoi' => Http::response(['detail' => 'Not found'], 404),
    ]);

    $inline = $this->get('/assessments/assessment-1/reports/report-1/pdf');
    $inline->assertHeader('content-disposition');
    expect($inline->headers->get('content-disposition'))->toContain('inline');

    $download = $this->get('/assessments/assessment-1/reports/report-1/pdf?download=1');
    expect($download->headers->get('content-disposition'))->toContain('attachment');
});

it('requires assessment:view permission to download the PDF', function () {
    actingAsGeoRisk(RoleName::Viewer, []);

    $response = $this->get('/assessments/assessment-1/reports/report-1/pdf');

    $response->assertForbidden();
});
