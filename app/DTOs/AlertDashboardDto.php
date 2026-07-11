<?php

namespace App\DTOs;

use Carbon\CarbonImmutable;
use Livewire\Wireable;

/** Mirrors georisk-platform's AlertDashboardResponse (dashboard/interface/schemas.py). */
final readonly class AlertDashboardDto implements Wireable
{
    /**
     * @param  array<string, int>  $notificationsBySeverity
     * @param  array<string, int>  $notificationsByStatus
     * @param  list<NotificationSummaryCardDto>  $recentNotifications
     * @param  list<KpiWidgetDto>  $kpis
     */
    public function __construct(
        public int $totalAlertRules,
        public int $activeAlertRules,
        public int $totalNotifications,
        public array $notificationsBySeverity,
        public array $notificationsByStatus,
        public array $recentNotifications,
        public array $kpis,
        public CarbonImmutable $generatedAt,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            totalAlertRules: $data['total_alert_rules'],
            activeAlertRules: $data['active_alert_rules'],
            totalNotifications: $data['total_notifications'],
            notificationsBySeverity: $data['notifications_by_severity'],
            notificationsByStatus: $data['notifications_by_status'],
            recentNotifications: array_map(NotificationSummaryCardDto::fromArray(...), $data['recent_notifications']),
            kpis: array_map(KpiWidgetDto::fromArray(...), $data['kpis']),
            generatedAt: CarbonImmutable::parse($data['generated_at']),
        );
    }

    public function toLivewire(): array
    {
        return [
            'total_alert_rules' => $this->totalAlertRules,
            'active_alert_rules' => $this->activeAlertRules,
            'total_notifications' => $this->totalNotifications,
            'notifications_by_severity' => $this->notificationsBySeverity,
            'notifications_by_status' => $this->notificationsByStatus,
            'recent_notifications' => array_map(fn (NotificationSummaryCardDto $n) => $n->toLivewire(), $this->recentNotifications),
            'kpis' => array_map(fn (KpiWidgetDto $k) => $k->toLivewire(), $this->kpis),
            'generated_at' => $this->generatedAt->toISOString(),
        ];
    }

    public static function fromLivewire($value): self
    {
        return self::fromArray($value);
    }
}
