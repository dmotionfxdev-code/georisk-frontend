<?php

use App\Enums\AssessmentStatus;
use App\Enums\HazardType;
use App\Enums\RoleName;
use App\Repositories\AssessmentRepository;
use App\Services\GeoRisk\Exceptions\ApiNotFoundException;
use App\Services\GeoRisk\Exceptions\ApiPermissionDeniedException;
use App\Services\GeoRisk\Exceptions\ApiUnavailableException;
use App\Services\GeoRisk\Exceptions\ApiValidationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, ['assessment:view', 'assessment:manage']);
});

function fakeAssessment(array $overrides = []): array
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

it('maps GET /assessments into real, typed DTOs', function () {
    Http::fake([
        '*/assessments*' => Http::response([
            'data' => [fakeAssessment()],
            'next_cursor' => null,
            'has_more' => false,
        ], 200),
    ]);

    $page = app(AssessmentRepository::class)->list();

    expect($page->data)->toHaveCount(1);
    expect($page->data[0]->name)->toBe('Rufiji Basin — Q3 Flood Watch');
    expect($page->data[0]->hazardType)->toBe(HazardType::Flood);
    expect($page->data[0]->status)->toBe(AssessmentStatus::Draft);
    expect($page->hasMore)->toBeFalse();
});

it('creates an assessment via POST /assessments, never PUT/PATCH', function () {
    Http::fake([
        '*/assessments' => Http::response(fakeAssessment(['name' => 'New One']), 201),
    ]);

    $assessment = app(AssessmentRepository::class)->create('New One', HazardType::Wildfire);

    expect($assessment->name)->toBe('New One');
    Http::assertSent(fn ($request) => $request->method() === 'POST');
});

it('maps a 403 to ApiPermissionDeniedException with the backend\'s own message', function () {
    Http::fake(['*/assessments/assessment-1' => Http::response(['detail' => 'Forbidden'], 403)]);

    expect(fn () => app(AssessmentRepository::class)->find('assessment-1'))
        ->toThrow(ApiPermissionDeniedException::class, 'Forbidden');
});

it('maps a 404 to ApiNotFoundException', function () {
    Http::fake(['*/assessments/missing' => Http::response(['detail' => 'Not found'], 404)]);

    expect(fn () => app(AssessmentRepository::class)->find('missing'))
        ->toThrow(ApiNotFoundException::class);
});

it('maps a 422 to ApiValidationException carrying field errors', function () {
    Http::fake(['*/assessments' => Http::response([
        'detail' => [
            ['loc' => ['body', 'name'], 'msg' => 'Field required'],
        ],
    ], 422)]);

    try {
        app(AssessmentRepository::class)->create('', HazardType::Flood);
        expect(false)->toBeTrue('expected an exception');
    } catch (ApiValidationException $e) {
        expect($e->errors)->toHaveKey('name');
        expect($e->errors['name'][0])->toBe('Field required');
    }
});

it('surfaces a real domain-level 422 string detail verbatim, not a generic message (Production Readiness fix)', function () {
    // This backend's own error_handling.py maps a GuardRejectedError (a
    // domain rejection, distinct from Pydantic's own list-shaped request
    // validation) to a 422 whose `detail` is a plain STRING — e.g. a real
    // "AreaOfInterest ... not found"-style guard failure. Confirmed via a
    // direct PHP reproduction that the old code's `foreach` over that
    // string emitted a PHP warning and silently discarded the message.
    Http::fake(['*/assessments' => Http::response([
        'detail' => 'A specific real backend guard rejected this request.',
    ], 422)]);

    try {
        app(AssessmentRepository::class)->create('X', HazardType::Flood);
        expect(false)->toBeTrue('expected an exception');
    } catch (ApiValidationException $e) {
        expect($e->getMessage())->toBe('A specific real backend guard rejected this request.');
        expect($e->errors)->toBe([]);
    }
});

it('maps a connection timeout to ApiUnavailableException after one retry, for a GET', function () {
    // Http::fake's own request log doesn't count attempts that threw
    // (confirmed empirically — Http::recorded() stays empty on a
    // throwing fake), so attempts are counted directly here instead.
    $attempts = 0;
    Http::fake(['*/assessments*' => function () use (&$attempts) {
        $attempts++;
        throw new ConnectionException('timed out');
    }]);

    expect(fn () => app(AssessmentRepository::class)->list())
        ->toThrow(ApiUnavailableException::class);

    // Wave 0 spec §5: GETs may retry once — exactly two attempts, not one, not endless.
    expect($attempts)->toBe(2);
});

it('never retries a POST on connection failure — writes are not idempotent', function () {
    $attempts = 0;
    Http::fake(['*/assessments' => function () use (&$attempts) {
        $attempts++;
        throw new ConnectionException('timed out');
    }]);

    expect(fn () => app(AssessmentRepository::class)->create('X', HazardType::Flood))
        ->toThrow(ApiUnavailableException::class);

    expect($attempts)->toBe(1);
});
