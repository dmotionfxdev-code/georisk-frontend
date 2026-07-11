<?php

namespace App\DTOs;

use App\Enums\AlertSeverity;
use App\Enums\NotificationChannelType;
use App\Enums\NotificationStatus;
use Carbon\CarbonImmutable;
use Livewire\Wireable;

/**
 * Mirrors georisk-platform's NotificationResponse (notification/interface/
 * schemas.py) field-for-field. A real, immutable delivery record from the
 * Early Warning Engine — created only by POST .../actions/evaluate-alert-
 * rules when a configured AlertRule's threshold is actually crossed.
 * There is no "is_read" field: read/unread tracking below is a frontend-
 * only, session-scoped convenience (App\Support\NotificationReadTracker),
 * never persisted or claimed to be a backend feature.
 */
final readonly class NotificationDto implements Wireable
{
    public function __construct(
        public string $id,
        public string $tenantId,
        public string $assessmentId,
        public string $alertRuleId,
        public string $subscriptionId,
        public NotificationChannelType $channel,
        public string $recipient,
        public AlertSeverity $severity,
        public string $metricCode,
        public float $triggeredValue,
        public float $threshold,
        public string $operator,
        public string $message,
        public NotificationStatus $status,
        public ?string $error,
        public CarbonImmutable $createdAt,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            assessmentId: $data['assessment_id'],
            alertRuleId: $data['alert_rule_id'],
            subscriptionId: $data['subscription_id'],
            channel: NotificationChannelType::from($data['channel']),
            recipient: $data['recipient'],
            severity: AlertSeverity::from($data['severity']),
            metricCode: $data['metric_code'],
            triggeredValue: (float) $data['triggered_value'],
            threshold: (float) $data['threshold'],
            operator: $data['operator'],
            message: $data['message'],
            status: NotificationStatus::from($data['status']),
            error: $data['error'],
            createdAt: CarbonImmutable::parse($data['created_at']),
        );
    }

    public function toLivewire(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenantId,
            'assessment_id' => $this->assessmentId,
            'alert_rule_id' => $this->alertRuleId,
            'subscription_id' => $this->subscriptionId,
            'channel' => $this->channel->value,
            'recipient' => $this->recipient,
            'severity' => $this->severity->value,
            'metric_code' => $this->metricCode,
            'triggered_value' => $this->triggeredValue,
            'threshold' => $this->threshold,
            'operator' => $this->operator,
            'message' => $this->message,
            'status' => $this->status->value,
            'error' => $this->error,
            'created_at' => $this->createdAt->toISOString(),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
