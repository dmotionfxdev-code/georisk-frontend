<?php

use App\Enums\RoleName;
use App\Livewire\Assessments\ReportsTab;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakeReportForReportsTab(array $overrides = []): array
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
        'assessment_summary' => null,
        'risk_summary' => null,
        'predictor_summary' => [],
        'dataset_provenance' => [],
        'validation_summary' => null,
    ], $overrides);
}

it('shows a loading skeleton before wire:init fires', function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view']);

    Livewire::test(ReportsTab::class, ['assessmentId' => 'assessment-1'])
        ->assertSet('loaded', false);
});

it('shows an honest empty state with no reports yet', function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view']);
    Http::fake(['*/assessments/assessment-1/reports' => Http::response(['data' => []], 200)]);

    Livewire::test(ReportsTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSee('No reports yet');
});

it('renders real report history rows', function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view']);
    Http::fake(['*/assessments/assessment-1/reports' => Http::response(['data' => [fakeReportForReportsTab()]], 200)]);

    Livewire::test(ReportsTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSee('v1')
        ->assertSee('user-1');
});

it('hides Generate for a Viewer without assessment:manage', function () {
    actingAsGeoRisk(RoleName::Viewer, ['assessment:view']);
    Http::fake(['*/assessments/assessment-1/reports' => Http::response(['data' => []], 200)]);

    Livewire::test(ReportsTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertDontSee('Generate new report');
});

it('generates a new report via the real backend action and refreshes the list', function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'assessment:manage']);
    Http::fake([
        '*/assessments/assessment-1/reports/actions/generate' => Http::response(fakeReportForReportsTab(['version' => 1]), 201),
        '*/assessments/assessment-1/reports' => Http::response(['data' => [fakeReportForReportsTab(['version' => 1])]], 200),
    ]);

    Livewire::test(ReportsTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->call('generate')
        ->assertSet('reports', fn ($reports) => count($reports) === 1)
        ->assertSee('generated')
        ->assertDispatched('toast', message: 'Report v1 generated.', severity: 'success');
});

it('dispatches a real error toast (spec §6) when report generation fails', function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'assessment:manage']);
    Http::fake([
        '*/assessments/assessment-1/reports' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/reports/actions/generate' => Http::response(['detail' => 'Assessment not found'], 404),
    ]);

    Livewire::test(ReportsTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->call('generate')
        ->assertDispatched('toast', message: 'Assessment not found', severity: 'error');
});

it('surfaces the real backend error message when generation fails', function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'assessment:manage']);
    Http::fake([
        '*/assessments/assessment-1/reports' => Http::response(['data' => []], 200),
        '*/assessments/assessment-1/reports/actions/generate' => Http::response(['detail' => 'Assessment not found'], 404),
    ]);

    Livewire::test(ReportsTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->call('generate')
        ->assertSet('actionError', 'Assessment not found');
});

it('finalizes a DRAFT report via the real backend action', function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'assessment:manage']);
    Http::fake([
        '*/assessments/assessment-1/reports/report-1/actions/finalize' => Http::response(fakeReportForReportsTab(['status' => 'FINALIZED']), 200),
        '*/assessments/assessment-1/reports' => Http::response(['data' => [fakeReportForReportsTab(['status' => 'FINALIZED'])]], 200),
    ]);

    Livewire::test(ReportsTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->call('finalize', 'report-1')
        ->assertSee('finalized')
        ->assertDispatched('toast', message: 'Report finalized.', severity: 'success');
});

it('states honestly that reports cannot be deleted', function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view']);
    Http::fake(['*/assessments/assessment-1/reports' => Http::response(['data' => []], 200)]);

    Livewire::test(ReportsTab::class, ['assessmentId' => 'assessment-1'])
        ->call('load')
        ->assertSee('cannot be deleted');
});
