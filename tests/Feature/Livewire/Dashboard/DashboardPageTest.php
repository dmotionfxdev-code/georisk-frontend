<?php

use App\Enums\RoleName;
use App\Livewire\Dashboard\DashboardPage;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, ['dashboard:view', 'assessment:view', 'dataset:view', 'notification:view']);
});

function fakeExecutiveDashboard(array $overrides = []): array
{
    return array_merge([
        'tenant_id' => 't-1',
        'total_assessments' => 5,
        'assessments_by_status' => ['RUNNING' => 2, 'VALIDATED' => 3],
        'assessments_by_hazard_type' => ['FLOOD' => 5],
        'kpis' => [],
        'summary_cards' => [],
        'recent_reports' => [[
            'assessment_id' => 'assessment-1', 'assessment_name' => 'Rufiji Basin', 'report_version' => 1,
            'status' => 'DRAFT', 'generated_at' => now()->toISOString(),
        ]],
        'generated_at' => now()->toISOString(),
    ], $overrides);
}

it('renders real Running Analyses count from the executive dashboard', function () {
    Http::fake([
        '*/dashboards/executive' => Http::response(fakeExecutiveDashboard(), 200),
        '*/acquisition-jobs' => Http::response(['data' => []], 200),
        '*/notifications*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
        '*/assessments*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
        '*/dashboard/reports' => Http::response(['data' => []], 200),
    ]);

    Livewire::test(DashboardPage::class)
        ->assertSet('runningAnalyses', 2)
        ->assertSee('Running Analyses');
});

it('renders real Failed Jobs count from the real acquisition job list, never simulated', function () {
    Http::fake([
        '*/dashboards/executive' => Http::response(fakeExecutiveDashboard(), 200),
        '*/acquisition-jobs' => Http::response(['data' => [
            ['id' => 'job-1', 'tenant_id' => 't-1', 'provider' => 'LOCAL_UPLOAD', 'source_reference' => 'FLOOD:HAZARD', 'format' => 'JSON', 'dataset_source_id' => 'src-1', 'declared_crs' => 'EPSG:4326', 'status' => 'FAILED', 'dataset_id' => null, 'error' => 'boom', 'requested_by' => 'user-1', 'provenance' => [], 'scheduled_at' => now()->toISOString(), 'started_at' => now()->toISOString(), 'completed_at' => now()->toISOString(), 'remote_sensing_source' => null, 'aoi_id' => null, 'temporal_start' => null, 'temporal_end' => null, 'comparison_temporal_start' => null, 'comparison_temporal_end' => null, 'requested_preprocessing' => [], 'requested_indices' => [], 'applied_preprocessing' => [], 'extracted_features' => null, 'skipped_features' => null],
        ]], 200),
        '*/notifications*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
        '*/assessments*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
        '*/dashboard/reports' => Http::response(['data' => []], 200),
    ]);

    Livewire::test(DashboardPage::class)
        ->assertSet('failedJobs', 1);
});

it('renders the real recent reports list, directly from the executive dashboard', function () {
    Http::fake([
        '*/dashboards/executive' => Http::response(fakeExecutiveDashboard(), 200),
        '*/acquisition-jobs' => Http::response(['data' => []], 200),
        '*/notifications*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
        '*/assessments*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
        '*/dashboard/reports' => Http::response(['data' => []], 200),
    ]);

    Livewire::test(DashboardPage::class)
        ->assertSee('Rufiji Basin');
});

it('surfaces the real backend error message when the executive dashboard fails', function () {
    Http::fake(['*/dashboards/executive' => Http::response(['detail' => 'boom'], 500)]);

    Livewire::test(DashboardPage::class)
        ->assertSet('loadError', 'boom');
});
