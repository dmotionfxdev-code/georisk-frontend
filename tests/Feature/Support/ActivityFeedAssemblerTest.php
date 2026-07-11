<?php

use App\Enums\RoleName;
use App\Repositories\AssessmentRepository;
use App\Repositories\DataAcquisitionRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\ReportRepository;
use App\Support\ActivityFeedAssembler;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'dataset:view', 'notification:view']);
});

function assembler(): ActivityFeedAssembler
{
    return new ActivityFeedAssembler(
        app(AssessmentRepository::class),
        app(DataAcquisitionRepository::class),
        app(ReportRepository::class),
        app(NotificationRepository::class),
    );
}

it('assembles real events from assessments/jobs/reports/notifications, newest first', function () {
    Http::fake([
        '*/assessments*' => Http::response(['data' => [[
            'id' => 'assessment-1', 'tenant_id' => 't-1', 'name' => 'Rufiji Basin', 'hazard_type' => 'FLOOD',
            'status' => 'VALIDATED', 'created_by' => 'analyst-1', 'created_at' => now()->subDays(2)->toISOString(),
            'updated_at' => now()->toISOString(), 'cancellation_reason' => '',
        ]], 'next_cursor' => null, 'has_more' => false], 200),
        '*/acquisition-jobs' => Http::response(['data' => []], 200),
        '*/dashboard/reports' => Http::response(['data' => []], 200),
        '*/notifications*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    $entries = assembler()->assemble();

    expect($entries)->toHaveCount(1)
        ->and($entries[0]->action)->toBe('Assessment created')
        ->and($entries[0]->assessmentName)->toBe('Rufiji Basin')
        ->and($entries[0]->sourceType)->toBe('ASSESSMENT');
});

it('sorts entries from every real source newest-first', function () {
    Http::fake([
        '*/assessments*' => Http::response(['data' => [[
            'id' => 'assessment-1', 'tenant_id' => 't-1', 'name' => 'Older Assessment', 'hazard_type' => 'FLOOD',
            'status' => 'VALIDATED', 'created_by' => 'analyst-1', 'created_at' => now()->subDays(5)->toISOString(),
            'updated_at' => now()->toISOString(), 'cancellation_reason' => '',
        ]], 'next_cursor' => null, 'has_more' => false], 200),
        '*/acquisition-jobs' => Http::response(['data' => []], 200),
        '*/dashboard/reports' => Http::response(['data' => [[
            'id' => 'report-1', 'tenant_id' => 't-1', 'assessment_id' => 'assessment-1', 'version' => 1,
            'status' => 'DRAFT', 'generated_at' => now()->subHour()->toISOString(), 'issued_by' => 'analyst-1',
            'error' => null, 'finalized_by' => null, 'finalized_at' => null, 'strategy_version' => null,
            'formula_versions' => [], 'assessment_summary' => null, 'risk_summary' => null,
            'predictor_summary' => [], 'dataset_provenance' => [], 'validation_summary' => null,
        ]]], 200),
        '*/notifications*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    $entries = assembler()->assemble();

    expect($entries)->toHaveCount(2)
        ->and($entries[0]->sourceType)->toBe('REPORT') // newer (subHour) comes first
        ->and($entries[1]->sourceType)->toBe('ASSESSMENT'); // older (subDays(5))
});

it('never fails the whole feed when one source errors — an honest partial feed instead', function () {
    Http::fake([
        '*/assessments*' => Http::response(['detail' => 'boom'], 500),
        '*/acquisition-jobs' => Http::response(['data' => []], 200),
        '*/dashboard/reports' => Http::response(['data' => []], 200),
        '*/notifications*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    expect(assembler()->assemble())->toBe([]);
});
