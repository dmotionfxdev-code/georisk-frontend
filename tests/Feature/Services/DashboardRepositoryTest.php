<?php

use App\Enums\RoleName;
use App\Repositories\DashboardRepository;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, ['dashboard:view']);
});

it('maps GET /dashboards/executive into a real, typed DTO', function () {
    Http::fake([
        '*/dashboards/executive' => Http::response([
            'tenant_id' => 'tenant-1',
            'total_assessments' => 12,
            'assessments_by_status' => ['RUNNING' => 3, 'VALIDATED' => 9],
            'assessments_by_hazard_type' => ['FLOOD' => 10, 'WILDFIRE' => 2],
            'kpis' => [['label' => 'Avg risk index', 'value' => 0.21, 'unit' => 'index']],
            'summary_cards' => [['label' => 'Datasets', 'count' => 5, 'breakdown' => []]],
            'recent_reports' => [[
                'assessment_id' => 'assessment-1',
                'assessment_name' => 'Rufiji Basin',
                'report_version' => 2,
                'status' => 'DRAFT',
                'generated_at' => now()->toISOString(),
            ]],
            'generated_at' => now()->toISOString(),
        ], 200),
    ]);

    $dashboard = app(DashboardRepository::class)->executive();

    expect($dashboard->totalAssessments)->toBe(12)
        ->and($dashboard->countByStatus('RUNNING'))->toBe(3)
        ->and($dashboard->countByStatus('READY'))->toBe(0)
        ->and($dashboard->recentReports)->toHaveCount(1)
        ->and($dashboard->recentReports[0]->assessmentName)->toBe('Rufiji Basin');
});

it('maps GET /dashboards/alerts into a real, typed DTO', function () {
    Http::fake([
        '*/dashboards/alerts' => Http::response([
            'total_alert_rules' => 2,
            'active_alert_rules' => 1,
            'total_notifications' => 5,
            'notifications_by_severity' => ['HIGH' => 3, 'LOW' => 2],
            'notifications_by_status' => ['SENT' => 4, 'FAILED' => 1],
            'recent_notifications' => [[
                'notification_id' => 'n-1',
                'assessment_id' => 'assessment-1',
                'severity' => 'HIGH',
                'status' => 'SENT',
                'metric_code' => 'flood_risk_index',
                'message' => 'flood_risk_index (0.72) GREATER_THAN 0.6',
                'created_at' => now()->toISOString(),
            ]],
            'kpis' => [],
            'generated_at' => now()->toISOString(),
        ], 200),
    ]);

    $dashboard = app(DashboardRepository::class)->alerts();

    expect($dashboard->totalNotifications)->toBe(5)
        ->and($dashboard->recentNotifications)->toHaveCount(1);
});
