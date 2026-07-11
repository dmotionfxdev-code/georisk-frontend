<?php

namespace App\DTOs;

use Carbon\CarbonImmutable;
use Livewire\Wireable;

/** Mirrors georisk-platform's NotificationSummaryCardResponse (dashboard/interface/schemas.py). */
final readonly class NotificationSummaryCardDto implements Wireable
{
    public function __construct(
        public string $notificationId,
        public string $assessmentId,
        public string $severity,
        public string $status,
        public string $metricCode,
        public string $message,
        public CarbonImmutable $createdAt,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            notificationId: $data['notification_id'],
            assessmentId: $data['assessment_id'],
            severity: $data['severity'],
            status: $data['status'],
            metricCode: $data['metric_code'],
            message: $data['message'],
            createdAt: CarbonImmutable::parse($data['created_at']),
        );
    }

    public function toLivewire(): array
    {
        return [
            'notification_id' => $this->notificationId,
            'assessment_id' => $this->assessmentId,
            'severity' => $this->severity,
            'status' => $this->status,
            'metric_code' => $this->metricCode,
            'message' => $this->message,
            'created_at' => $this->createdAt->toISOString(),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
