<?php

use App\Enums\RoleName;
use App\Livewire\Notifications\NotificationCenterPage;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakeNotificationForCenter(array $overrides = []): array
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

it('shows an honest empty state before any notification exists', function () {
    actingAsGeoRisk(RoleName::Analyst, ['notification:view']);
    Http::fake(['*/notifications*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200)]);

    Livewire::test(NotificationCenterPage::class)
        ->call('load')
        ->assertSee('No notifications yet');
});

it('renders real notifications, all unread by default this session', function () {
    actingAsGeoRisk(RoleName::Analyst, ['notification:view']);
    Http::fake(['*/notifications*' => Http::response(['data' => [fakeNotificationForCenter()], 'next_cursor' => null, 'has_more' => false], 200)]);

    Livewire::test(NotificationCenterPage::class)
        ->call('load')
        ->assertSee('flood_risk_index')
        ->assertSet('notifications', fn ($n) => count($n) === 1)
        ->assertSee('1 unread');
});

it('marks a single real notification as read (session-scoped)', function () {
    actingAsGeoRisk(RoleName::Analyst, ['notification:view']);
    Http::fake(['*/notifications*' => Http::response(['data' => [fakeNotificationForCenter()], 'next_cursor' => null, 'has_more' => false], 200)]);

    Livewire::test(NotificationCenterPage::class)
        ->call('load')
        ->call('markRead', 'notification-1')
        ->assertSee('0 unread');
});

it('marks all real notifications as read at once', function () {
    actingAsGeoRisk(RoleName::Analyst, ['notification:view']);
    Http::fake(['*/notifications*' => Http::response(['data' => [
        fakeNotificationForCenter(['id' => 'n-1']),
        fakeNotificationForCenter(['id' => 'n-2']),
    ], 'next_cursor' => null, 'has_more' => false], 200)]);

    Livewire::test(NotificationCenterPage::class)
        ->call('load')
        ->call('markAllRead')
        ->assertSee('0 unread');
});

it('states honestly that deletion is not offered by the backend', function () {
    actingAsGeoRisk(RoleName::Analyst, ['notification:view']);
    Http::fake(['*/notifications*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200)]);

    Livewire::test(NotificationCenterPage::class)
        ->call('load')
        ->assertSee('no delete endpoint');
});

it('switches to the Alert Rules tab and lists real rules and subscriptions', function () {
    actingAsGeoRisk(RoleName::Analyst, ['notification:view', 'alert_rule:view', 'notification_subscription:view', 'assessment:view']);
    Http::fake([
        '*/notifications*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
        '*/alert-rules' => Http::response(['data' => [[
            'id' => 'rule-1', 'tenant_id' => 't-1', 'name' => 'High flood risk', 'subject_type' => 'STAGE_RESULT',
            'hazard_type' => 'FLOOD', 'stage_type' => 'RISK', 'metric_code' => 'flood_risk_index',
            'operator' => 'GREATER_THAN', 'threshold' => 0.6, 'severity' => 'HIGH', 'is_active' => true,
            'created_by' => 'user-1', 'created_at' => now()->toISOString(), 'updated_at' => now()->toISOString(),
        ]]], 200),
        '*/notification-subscriptions' => Http::response(['data' => []], 200),
        '*/assessments*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    Livewire::test(NotificationCenterPage::class)
        ->call('load')
        ->call('switchTab', 'alert-rules')
        ->assertSee('High flood risk')
        ->assertSee('SMS notifications are not yet configured');
});

it('triggers real alert-rule evaluation for a chosen assessment', function () {
    actingAsGeoRisk(RoleName::Analyst, ['notification:view', 'notification:manage']);
    Http::fake([
        // More specific pattern registered FIRST — Http::fake() resolves
        // overlapping URL patterns in registration order, and the broader
        // '*/notifications*' below would otherwise also match this
        // evaluate-alert-rules POST (it contains "/notifications/" too),
        // silently returning the wrong fake response.
        '*/assessments/assessment-1/notifications/actions/evaluate-alert-rules' => Http::response(['data' => [fakeNotificationForCenter()]], 200),
        '*/notifications*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    Livewire::test(NotificationCenterPage::class)
        ->call('load')
        ->set('evaluateAssessmentId', 'assessment-1')
        ->call('evaluateAlertRules')
        ->assertSee('1 real notification(s) triggered.');
});

it('requires choosing an assessment before evaluating', function () {
    actingAsGeoRisk(RoleName::Analyst, ['notification:view', 'notification:manage']);
    Http::fake(['*/notifications*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200)]);

    Livewire::test(NotificationCenterPage::class)
        ->call('load')
        ->call('evaluateAlertRules')
        ->assertSet('actionError', 'Choose an assessment first.');
});
