<?php

use App\Enums\RoleName;
use App\Livewire\Assessments\AssessmentListPage;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakeAssessmentRow(array $overrides = []): array
{
    return array_merge([
        'id' => 'assessment-1',
        'tenant_id' => 'tenant-1',
        'name' => 'Rufiji Basin — Q3 Flood Watch',
        'hazard_type' => 'FLOOD',
        'status' => 'DRAFT',
        'created_by' => 'user-1',
        'created_at' => now()->toISOString(),
        'updated_at' => now()->toISOString(),
        'cancellation_reason' => '',
    ], $overrides);
}

beforeEach(function () {
    // Deliberately no default `*/users*` fake here — Http::fake() stubs
    // accumulate and match first-registered-wins (confirmed empirically,
    // not assumed), so a beforeEach default would silently shadow any
    // test-specific `*/users*` stub below it. Tests that don't care about
    // the owner dropdown simply get Laravel's own default empty-200 for
    // any unmatched request, which UserRepository::list() already
    // tolerates (CursorPageDto::fromArray defaults a missing "data" key
    // to []) — no per-test noise needed for the common case.
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'assessment:manage', 'user:view']);
});

it('re-queries the real API with the status query param when the status filter changes', function () {
    Http::fake(['*/assessments*' => Http::response(['data' => [fakeAssessmentRow()], 'next_cursor' => null, 'has_more' => false], 200)]);

    Livewire::test(AssessmentListPage::class)->set('statusFilter', 'READY');

    Http::assertSent(fn ($request) => str_contains($request->url(), 'status=READY'));
});

it('re-queries the real API with the hazard_type query param when the hazard filter changes', function () {
    Http::fake(['*/assessments*' => Http::response(['data' => [fakeAssessmentRow()], 'next_cursor' => null, 'has_more' => false], 200)]);

    Livewire::test(AssessmentListPage::class)->set('hazardFilter', 'WILDFIRE');

    Http::assertSent(fn ($request) => str_contains($request->url(), 'hazard_type=WILDFIRE'));
});

it('filters already-loaded rows by name locally, without a second API call', function () {
    Http::fake(['*/assessments*' => Http::response(['data' => [
        fakeAssessmentRow(['id' => 'a1', 'name' => 'Rufiji Basin Flood Watch']),
        fakeAssessmentRow(['id' => 'a2', 'name' => 'Morogoro Corridor Burn Risk']),
    ], 'next_cursor' => null, 'has_more' => false], 200)]);

    $test = Livewire::test(AssessmentListPage::class);
    $requestCountBeforeFilter = count(Http::recorded());

    $test->set('searchTerm', 'Rufiji');

    expect(count(Http::recorded()))->toBe($requestCountBeforeFilter); // no new HTTP call
    expect($test->get('assessments'))->toHaveCount(2); // the raw loaded set is untouched
    $rows = $test->instance()->rows();
    expect($rows)->toHaveCount(1);
    expect($rows[0]['name'])->toContain('Rufiji');
});

it('filters already-loaded rows by owner locally', function () {
    Http::fake(['*/assessments*' => Http::response(['data' => [
        fakeAssessmentRow(['id' => 'a1', 'created_by' => 'user-a']),
        fakeAssessmentRow(['id' => 'a2', 'created_by' => 'user-b']),
    ], 'next_cursor' => null, 'has_more' => false], 200)]);

    $test = Livewire::test(AssessmentListPage::class)->set('ownerFilter', 'user-b');

    expect($test->instance()->rows())->toHaveCount(1);
});

it('filters already-loaded rows by a created-date range locally', function () {
    Http::fake(['*/assessments*' => Http::response(['data' => [
        fakeAssessmentRow(['id' => 'old', 'created_at' => now()->subYear()->toISOString()]),
        fakeAssessmentRow(['id' => 'recent', 'created_at' => now()->toISOString()]),
    ], 'next_cursor' => null, 'has_more' => false], 200)]);

    $test = Livewire::test(AssessmentListPage::class)->set('dateFrom', now()->subDay()->toDateString());

    expect($test->instance()->rows())->toHaveCount(1);
});

it('reports whether any local-only filter is active, to show the "loaded rows only" disclosure', function () {
    Http::fake(['*/assessments*' => Http::response(['data' => [fakeAssessmentRow()], 'next_cursor' => null, 'has_more' => false], 200)]);

    $test = Livewire::test(AssessmentListPage::class);

    expect($test->instance()->hasLocalFilters())->toBeFalse();

    $test->set('searchTerm', 'x');
    expect($test->instance()->hasLocalFilters())->toBeTrue();
});

it('clears every filter and reloads from the API', function () {
    Http::fake(['*/assessments*' => Http::response(['data' => [fakeAssessmentRow()], 'next_cursor' => null, 'has_more' => false], 200)]);

    Livewire::test(AssessmentListPage::class)
        ->set('searchTerm', 'x')
        ->set('statusFilter', 'READY')
        ->set('ownerFilter', 'user-a')
        ->call('clearFilters')
        ->assertSet('searchTerm', '')
        ->assertSet('statusFilter', null)
        ->assertSet('ownerFilter', '');
});

it('loads the owner filter dropdown from the real user list', function () {
    Http::fake([
        '*/users*' => Http::response(['data' => [
            ['id' => 'user-1', 'tenant_id' => 't', 'email' => 'owner@novarex.test', 'role_name' => 'OWNER', 'status' => 'ACTIVE', 'created_at' => now()->toISOString(), 'updated_at' => now()->toISOString(), 'last_login_at' => null],
        ], 'next_cursor' => null, 'has_more' => false], 200),
        '*/assessments*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    Livewire::test(AssessmentListPage::class)->assertSee('owner@novarex.test');
});

it('degrades gracefully if the user list fails to load — the owner filter is just empty, not fatal', function () {
    Http::fake([
        '*/users*' => fn () => throw new \Illuminate\Http\Client\ConnectionException('refused'),
        '*/assessments*' => Http::response(['data' => [fakeAssessmentRow()], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    Livewire::test(AssessmentListPage::class)
        ->assertOk()
        ->assertSee('Rufiji Basin'); // the assessment list itself still works
});
