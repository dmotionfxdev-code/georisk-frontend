<?php

namespace App\Repositories;

use App\DTOs\AlertRuleDto;
use App\DTOs\CursorPageDto;
use App\DTOs\NotificationDto;
use App\DTOs\NotificationSubscriptionDto;
use App\Enums\AlertOperator;
use App\Enums\AlertSeverity;
use App\Enums\AlertSubjectType;
use App\Services\GeoRisk\ApiClientContract;

/**
 * Wave 10 — the real backend Notification & Early Warning API
 * (georisk-platform's contexts/notification, present since Sprint 11/12,
 * untouched this wave). Every method is a thin pass-through to an
 * already-existing endpoint.
 *
 * Important, verified directly from the real schema: a Notification has
 * no read/unread field and no delete action — it is an immutable delivery
 * record. Real notifications only ever come from evaluateAlertRules()
 * actually crossing a configured threshold; there is no "assessment
 * failed"/"report generated" event hook anywhere in this backend (see
 * AlertSubjectType's docblock).
 */
class NotificationRepository
{
    public function __construct(private readonly ApiClientContract $client)
    {
    }

    // --- Notifications ------------------------------------------------

    /** GET /assessments/{id}/notifications — every real notification ever sent for this assessment. */
    public function listForAssessment(string $assessmentId): array
    {
        $response = $this->client->get("/assessments/{$assessmentId}/notifications");

        return array_map(NotificationDto::fromArray(...), $response['data']);
    }

    /** GET /notifications — tenant-wide, cursor-paginated (the real Notification History surface). */
    public function listForTenant(?string $cursor = null, int $limit = 25): CursorPageDto
    {
        $query = array_filter(['cursor' => $cursor, 'limit' => $limit], fn ($v) => $v !== null);
        $response = $this->client->get('/notifications', $query);

        return CursorPageDto::fromArray($response, NotificationDto::fromArray(...));
    }

    /**
     * POST /assessments/{id}/notifications/actions/evaluate-alert-rules —
     * the ONLY way a real Notification is ever created. Evaluates every
     * active AlertRule against this assessment's current real metric
     * values (real StageResult/PredictionRun/ValidationRun data) and
     * dispatches through each matching subscription's real channels.
     *
     * @return list<NotificationDto>
     */
    public function evaluateAlertRules(string $assessmentId): array
    {
        $response = $this->client->post("/assessments/{$assessmentId}/notifications/actions/evaluate-alert-rules");

        return array_map(NotificationDto::fromArray(...), $response['data']);
    }

    // --- AlertRule ------------------------------------------------------

    public function listAlertRules(): array
    {
        $response = $this->client->get('/alert-rules');

        return array_map(AlertRuleDto::fromArray(...), $response['data']);
    }

    public function createAlertRule(
        string $name,
        AlertSubjectType $subjectType,
        ?string $hazardType,
        ?string $stageType,
        string $metricCode,
        AlertOperator $operator,
        float $threshold,
        AlertSeverity $severity,
    ): AlertRuleDto {
        return AlertRuleDto::fromArray($this->client->post('/alert-rules', [
            'name' => $name,
            'subject_type' => $subjectType->value,
            'hazard_type' => $hazardType,
            'stage_type' => $stageType,
            'metric_code' => $metricCode,
            'operator' => $operator->value,
            'threshold' => $threshold,
            'severity' => $severity->value,
        ]));
    }

    public function activateAlertRule(string $id): AlertRuleDto
    {
        return AlertRuleDto::fromArray($this->client->post("/alert-rules/{$id}/actions/activate"));
    }

    public function deactivateAlertRule(string $id): AlertRuleDto
    {
        return AlertRuleDto::fromArray($this->client->post("/alert-rules/{$id}/actions/deactivate"));
    }

    // --- NotificationSubscription ----------------------------------------

    public function listSubscriptions(): array
    {
        $response = $this->client->get('/notification-subscriptions');

        return array_map(NotificationSubscriptionDto::fromArray(...), $response['data']);
    }

    /** @param  list<string>  $channels  e.g. ['EMAIL', 'IN_APP'] */
    public function createSubscription(?string $hazardType, array $channels, ?string $emailAddress, ?string $phoneNumber): NotificationSubscriptionDto
    {
        return NotificationSubscriptionDto::fromArray($this->client->post('/notification-subscriptions', [
            'hazard_type' => $hazardType,
            'channels' => $channels,
            'email_address' => $emailAddress,
            'phone_number' => $phoneNumber,
        ]));
    }

    public function activateSubscription(string $id): NotificationSubscriptionDto
    {
        return NotificationSubscriptionDto::fromArray($this->client->post("/notification-subscriptions/{$id}/actions/activate"));
    }

    public function deactivateSubscription(string $id): NotificationSubscriptionDto
    {
        return NotificationSubscriptionDto::fromArray($this->client->post("/notification-subscriptions/{$id}/actions/deactivate"));
    }
}
