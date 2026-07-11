<?php

namespace App\Livewire\Notifications;

use App\DTOs\AlertRuleDto;
use App\DTOs\NotificationSubscriptionDto;
use App\Enums\AlertOperator;
use App\Enums\AlertSeverity;
use App\Enums\AlertSubjectType;
use App\Repositories\AssessmentRepository;
use App\Repositories\NotificationRepository;
use App\Services\GeoRisk\Exceptions\ApiException;
use App\Support\NotificationReadTracker;
use Livewire\Component;

/**
 * Wave 10 — the dedicated Notification Center (spec §1), reached from the
 * sidebar's "Alerts" nav item (previously an unavailable placeholder every
 * wave since Wave 0, same pattern as Wave 8's Risk Map / Wave 9's Reports).
 *
 * Two tabs: "Notifications" (the real delivery history) and "Alert Rules"
 * (how a real notification actually gets created in this backend — a
 * threshold-based Early Warning Engine, not an event-based "job finished"
 * notifier; see the honest disclosure rendered in that tab).
 */
class NotificationCenterPage extends Component
{
    public string $tab = 'notifications';

    public bool $loaded = false;

    public ?string $loadError = null;

    public ?string $actionError = null;

    public ?string $flashMessage = null;

    /** @var list<\App\DTOs\NotificationDto> */
    public array $notifications = [];

    public ?string $notificationsCursor = null;

    public bool $notificationsHasMore = false;

    /** @var list<string> every notification id ever seen this session, for the real unread count */
    public array $allSeenNotificationIds = [];

    /** @var list<AlertRuleDto> */
    public array $alertRules = [];

    /** @var list<NotificationSubscriptionDto> */
    public array $subscriptions = [];

    /** @var list<\App\DTOs\AssessmentDto> */
    public array $assessmentOptions = [];

    // New Alert Rule form
    public string $newRuleName = '';

    public string $newRuleSubjectType = 'STAGE_RESULT';

    public string $newRuleHazardType = '';

    public string $newRuleStageType = '';

    public string $newRuleMetricCode = '';

    public string $newRuleOperator = 'GREATER_THAN';

    public float $newRuleThreshold = 0.5;

    public string $newRuleSeverity = 'MEDIUM';

    // New Subscription form
    public array $newSubChannels = ['IN_APP'];

    public string $newSubHazardType = '';

    public string $newSubEmail = '';

    public string $newSubPhone = '';

    // Evaluate Alert Rules for an assessment
    public string $evaluateAssessmentId = '';

    public function mount(NotificationReadTracker $reads): void
    {
        $this->allSeenNotificationIds = $reads->readIds();
    }

    public function load(NotificationRepository $notifications): void
    {
        $this->loadError = null;

        try {
            $page = $notifications->listForTenant();
        } catch (ApiException $e) {
            $this->loadError = $e->getMessage();

            return;
        }

        $this->notifications = $page->data;
        $this->notificationsCursor = $page->nextCursor;
        $this->notificationsHasMore = $page->hasMore;
        $this->loaded = true;
    }

    public function loadMore(NotificationRepository $notifications): void
    {
        if (! $this->notificationsHasMore) {
            return;
        }

        try {
            $page = $notifications->listForTenant($this->notificationsCursor);
        } catch (ApiException $e) {
            $this->loadError = $e->getMessage();

            return;
        }

        $this->notifications = [...$this->notifications, ...$page->data];
        $this->notificationsCursor = $page->nextCursor;
        $this->notificationsHasMore = $page->hasMore;
    }

    public function markRead(string $notificationId, NotificationReadTracker $reads): void
    {
        $reads->markRead($notificationId);
        $this->allSeenNotificationIds = $reads->readIds();
    }

    public function markAllRead(NotificationReadTracker $reads): void
    {
        $reads->markAllRead(array_map(fn ($n) => $n->id, $this->notifications));
        $this->allSeenNotificationIds = $reads->readIds();
        $this->dispatch('toast', message: 'All notifications marked read (this session).', severity: 'success');
    }

    public function isRead(string $notificationId): bool
    {
        return in_array($notificationId, $this->allSeenNotificationIds, true);
    }

    public function unreadCount(): int
    {
        return count(array_filter($this->notifications, fn ($n) => ! $this->isRead($n->id)));
    }

    public function switchTab(string $tab, NotificationRepository $notifications, AssessmentRepository $assessments): void
    {
        $this->tab = $tab;
        $this->actionError = null;
        $this->flashMessage = null;

        if ($tab === 'alert-rules' && $this->alertRules === [] && $this->subscriptions === []) {
            $this->loadAlertRulesTab($notifications, $assessments);
        }
    }

    private function loadAlertRulesTab(NotificationRepository $notifications, AssessmentRepository $assessments): void
    {
        try {
            $this->alertRules = $notifications->listAlertRules();
            $this->subscriptions = $notifications->listSubscriptions();
            $this->assessmentOptions = $assessments->list()->data;
        } catch (ApiException $e) {
            $this->loadError = $e->getMessage();
        }
    }

    public function createAlertRule(NotificationRepository $notifications): void
    {
        $this->actionError = null;

        try {
            $notifications->createAlertRule(
                $this->newRuleName,
                AlertSubjectType::from($this->newRuleSubjectType),
                $this->newRuleHazardType !== '' ? $this->newRuleHazardType : null,
                $this->newRuleStageType !== '' ? $this->newRuleStageType : null,
                $this->newRuleMetricCode,
                AlertOperator::from($this->newRuleOperator),
                $this->newRuleThreshold,
                AlertSeverity::from($this->newRuleSeverity),
            );
        } catch (ApiException $e) {
            $this->actionError = $e->getMessage();

            return;
        }

        $this->flashMessage = "Alert rule \"{$this->newRuleName}\" created.";
        $this->dispatch('toast', message: $this->flashMessage, severity: 'success');
        $this->newRuleName = '';
        $this->newRuleMetricCode = '';
        $this->alertRules = $notifications->listAlertRules();
    }

    public function toggleAlertRule(string $id, bool $currentlyActive, NotificationRepository $notifications): void
    {
        try {
            $currentlyActive ? $notifications->deactivateAlertRule($id) : $notifications->activateAlertRule($id);
        } catch (ApiException $e) {
            $this->actionError = $e->getMessage();

            return;
        }

        $this->alertRules = $notifications->listAlertRules();
    }

    public function createSubscription(NotificationRepository $notifications): void
    {
        $this->actionError = null;

        try {
            $notifications->createSubscription(
                $this->newSubHazardType !== '' ? $this->newSubHazardType : null,
                $this->newSubChannels,
                $this->newSubEmail !== '' ? $this->newSubEmail : null,
                $this->newSubPhone !== '' ? $this->newSubPhone : null,
            );
        } catch (ApiException $e) {
            $this->actionError = $e->getMessage();

            return;
        }

        $this->flashMessage = 'Subscription created.';
        $this->dispatch('toast', message: $this->flashMessage, severity: 'success');
        $this->subscriptions = $notifications->listSubscriptions();
    }

    public function toggleSubscription(string $id, bool $currentlyActive, NotificationRepository $notifications): void
    {
        try {
            $currentlyActive ? $notifications->deactivateSubscription($id) : $notifications->activateSubscription($id);
        } catch (ApiException $e) {
            $this->actionError = $e->getMessage();

            return;
        }

        $this->subscriptions = $notifications->listSubscriptions();
    }

    /** The one real action that can create a genuine Notification (spec's live-verification path). */
    public function evaluateAlertRules(NotificationRepository $notifications): void
    {
        $this->actionError = null;

        if ($this->evaluateAssessmentId === '') {
            $this->actionError = 'Choose an assessment first.';

            return;
        }

        try {
            $created = $notifications->evaluateAlertRules($this->evaluateAssessmentId);
        } catch (ApiException $e) {
            $this->actionError = $e->getMessage();

            return;
        }

        $count = count($created);
        $this->flashMessage = $count > 0
            ? "{$count} real notification(s) triggered."
            : 'Evaluated — no active rule\'s threshold was crossed for this assessment right now.';
        $this->dispatch('toast', message: $this->flashMessage, severity: $count > 0 ? 'success' : 'info');
        $this->load($notifications);
    }

    public function render()
    {
        return view('pages.notifications.index')->layout('layouts.app', [
            'activeSection' => 'alerts',
            'title' => 'Notification Center — NOVA GeoRisk',
        ]);
    }
}
