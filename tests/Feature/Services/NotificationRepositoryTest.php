<?php

use App\Enums\AlertOperator;
use App\Enums\AlertSeverity;
use App\Enums\AlertSubjectType;
use App\Enums\RoleName;
use App\Repositories\NotificationRepository;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    actingAsGeoRisk(RoleName::Analyst, ['notification:view', 'notification:manage', 'alert_rule:view', 'alert_rule:manage', 'notification_subscription:view', 'notification_subscription:manage']);
});

function fakeNotification(array $overrides = []): array
{
    return array_merge([
        'id' => 'notification-1',
        'tenant_id' => 'tenant-1',
        'assessment_id' => 'assessment-1',
        'alert_rule_id' => 'rule-1',
        'subscription_id' => 'sub-1',
        'channel' => 'IN_APP',
        'recipient' => 'user-1',
        'severity' => 'HIGH',
        'metric_code' => 'flood_risk_index',
        'triggered_value' => 0.72,
        'threshold' => 0.6,
        'operator' => 'GREATER_THAN',
        'message' => 'flood_risk_index (0.72) GREATER_THAN 0.6',
        'status' => 'SENT',
        'error' => null,
        'created_at' => now()->toISOString(),
    ], $overrides);
}

function fakeAlertRule(array $overrides = []): array
{
    return array_merge([
        'id' => 'rule-1',
        'tenant_id' => 'tenant-1',
        'name' => 'High flood risk',
        'subject_type' => 'STAGE_RESULT',
        'hazard_type' => 'FLOOD',
        'stage_type' => 'RISK',
        'metric_code' => 'flood_risk_index',
        'operator' => 'GREATER_THAN',
        'threshold' => 0.6,
        'severity' => 'HIGH',
        'is_active' => true,
        'created_by' => 'user-1',
        'created_at' => now()->toISOString(),
        'updated_at' => now()->toISOString(),
    ], $overrides);
}

function fakeSubscription(array $overrides = []): array
{
    return array_merge([
        'id' => 'sub-1',
        'tenant_id' => 'tenant-1',
        'user_id' => 'user-1',
        'hazard_type' => 'FLOOD',
        'channels' => ['IN_APP', 'EMAIL'],
        'email_address' => 'owner@novarex.test',
        'phone_number' => null,
        'is_active' => true,
        'created_at' => now()->toISOString(),
    ], $overrides);
}

it('lists real notifications for an assessment', function () {
    Http::fake(['*/assessments/assessment-1/notifications' => Http::response(['data' => [fakeNotification()]], 200)]);

    $notifications = app(NotificationRepository::class)->listForAssessment('assessment-1');

    expect($notifications)->toHaveCount(1)
        ->and($notifications[0]->severity->value)->toBe('HIGH')
        ->and($notifications[0]->status->value)->toBe('SENT');
});

it('lists tenant-wide notification history, cursor-paginated', function () {
    Http::fake(['*/notifications*' => Http::response(['data' => [fakeNotification()], 'next_cursor' => 'abc', 'has_more' => true], 200)]);

    $page = app(NotificationRepository::class)->listForTenant();

    expect($page->data)->toHaveCount(1)
        ->and($page->hasMore)->toBeTrue()
        ->and($page->nextCursor)->toBe('abc');
});

it('evaluates alert rules for an assessment, returning only real created notifications', function () {
    Http::fake(['*/assessments/assessment-1/notifications/actions/evaluate-alert-rules' => Http::response(['data' => [fakeNotification()]], 200)]);

    $created = app(NotificationRepository::class)->evaluateAlertRules('assessment-1');

    expect($created)->toHaveCount(1);
    Http::assertSent(fn ($r) => $r->method() === 'POST' && str_contains($r->url(), 'evaluate-alert-rules'));
});

it('returns an empty list when no rule crossed its threshold — never fabricates a notification', function () {
    Http::fake(['*/assessments/assessment-1/notifications/actions/evaluate-alert-rules' => Http::response(['data' => []], 200)]);

    expect(app(NotificationRepository::class)->evaluateAlertRules('assessment-1'))->toBe([]);
});

it('creates a real alert rule via POST /alert-rules', function () {
    Http::fake(['*/alert-rules' => Http::response(fakeAlertRule(), 201)]);

    $rule = app(NotificationRepository::class)->createAlertRule(
        'High flood risk',
        AlertSubjectType::StageResult,
        'FLOOD',
        'RISK',
        'flood_risk_index',
        AlertOperator::GreaterThan,
        0.6,
        AlertSeverity::High,
    );

    expect($rule->name)->toBe('High flood risk')
        ->and($rule->isActive)->toBeTrue();
});

it('activates and deactivates a real alert rule', function () {
    Http::fake([
        '*/alert-rules/rule-1/actions/deactivate' => Http::response(fakeAlertRule(['is_active' => false]), 200),
        '*/alert-rules/rule-1/actions/activate' => Http::response(fakeAlertRule(['is_active' => true]), 200),
    ]);

    expect(app(NotificationRepository::class)->deactivateAlertRule('rule-1')->isActive)->toBeFalse()
        ->and(app(NotificationRepository::class)->activateAlertRule('rule-1')->isActive)->toBeTrue();
});

it('creates a real notification subscription', function () {
    Http::fake(['*/notification-subscriptions' => Http::response(fakeSubscription(), 201)]);

    $sub = app(NotificationRepository::class)->createSubscription('FLOOD', ['IN_APP', 'EMAIL'], 'owner@novarex.test', null);

    expect($sub->emailAddress)->toBe('owner@novarex.test')
        ->and($sub->channels)->toHaveCount(2);
});

it('lists real alert rules and subscriptions', function () {
    Http::fake([
        '*/alert-rules' => Http::response(['data' => [fakeAlertRule()]], 200),
        '*/notification-subscriptions' => Http::response(['data' => [fakeSubscription()]], 200),
    ]);

    $repo = app(NotificationRepository::class);

    expect($repo->listAlertRules())->toHaveCount(1)
        ->and($repo->listSubscriptions())->toHaveCount(1);
});
