<?php

use App\Enums\RoleName;
use App\Livewire\Reports\ReportsIndexPage;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakeReportForIndexPage(array $overrides = []): array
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

it('renders the real tenant-wide report list from /dashboard/reports', function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view']);
    Http::fake(['*/dashboard/reports' => Http::response(['data' => [fakeReportForIndexPage()]], 200)]);

    Livewire::test(ReportsIndexPage::class)
        ->assertSee('Rufiji Basin — Q3 Flood Watch')
        ->assertSee('v1');
});

it('shows an honest empty state when the tenant has no reports at all', function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view']);
    Http::fake(['*/dashboard/reports' => Http::response(['data' => []], 200)]);

    Livewire::test(ReportsIndexPage::class)
        ->assertSee('No reports yet');
});

it('surfaces the real backend error message when the tenant-wide list fails', function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view']);
    Http::fake(['*/dashboard/reports' => Http::response(['detail' => 'Something went wrong'], 500)]);

    Livewire::test(ReportsIndexPage::class)
        ->assertSet('loadError', 'Something went wrong');
});
