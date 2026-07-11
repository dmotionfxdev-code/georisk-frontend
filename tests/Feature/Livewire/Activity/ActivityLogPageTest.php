<?php

use App\Enums\RoleName;
use App\Livewire\Activity\ActivityLogPage;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'dataset:view', 'notification:view']);
});

function fakeAssessmentForActivity(array $overrides = []): array
{
    return array_merge([
        'id' => 'assessment-1', 'tenant_id' => 't-1', 'name' => 'Rufiji Basin', 'hazard_type' => 'FLOOD',
        'status' => 'VALIDATED', 'created_by' => 'analyst-1', 'created_at' => now()->toISOString(),
        'updated_at' => now()->toISOString(), 'cancellation_reason' => '',
    ], $overrides);
}

it('renders the real assembled activity feed', function () {
    Http::fake([
        '*/assessments*' => Http::response(['data' => [fakeAssessmentForActivity()], 'next_cursor' => null, 'has_more' => false], 200),
        '*/acquisition-jobs' => Http::response(['data' => []], 200),
        '*/dashboard/reports' => Http::response(['data' => []], 200),
        '*/notifications*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    Livewire::test(ActivityLogPage::class)
        ->assertSee('Rufiji Basin')
        ->assertSee('Assessment created');
});

it('filters by real search text across user/action/assessment/status', function () {
    Http::fake([
        '*/assessments*' => Http::response(['data' => [
            fakeAssessmentForActivity(['id' => 'a-1', 'name' => 'Rufiji Basin']),
            fakeAssessmentForActivity(['id' => 'a-2', 'name' => 'Zanzibar Coastal']),
        ], 'next_cursor' => null, 'has_more' => false], 200),
        '*/acquisition-jobs' => Http::response(['data' => []], 200),
        '*/dashboard/reports' => Http::response(['data' => []], 200),
        '*/notifications*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    Livewire::test(ActivityLogPage::class)
        ->set('search', 'zanzibar')
        ->assertSee('Zanzibar Coastal')
        ->assertDontSee('Rufiji Basin');
});

it('filters by real source type', function () {
    Http::fake([
        '*/assessments*' => Http::response(['data' => [fakeAssessmentForActivity()], 'next_cursor' => null, 'has_more' => false], 200),
        '*/acquisition-jobs' => Http::response(['data' => []], 200),
        '*/dashboard/reports' => Http::response(['data' => []], 200),
        '*/notifications*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    Livewire::test(ActivityLogPage::class)
        ->set('sourceType', 'REPORT')
        ->assertDontSee('Rufiji Basin');
});

it('discloses honestly that Prediction/Validation are not in this feed', function () {
    Http::fake([
        '*/assessments*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
        '*/acquisition-jobs' => Http::response(['data' => []], 200),
        '*/dashboard/reports' => Http::response(['data' => []], 200),
        '*/notifications*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    Livewire::test(ActivityLogPage::class)
        ->assertSee('Prediction and Validation runs are not');
});
