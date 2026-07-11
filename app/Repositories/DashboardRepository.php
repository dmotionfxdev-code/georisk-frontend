<?php

namespace App\Repositories;

use App\DTOs\AlertDashboardDto;
use App\DTOs\ExecutiveDashboardDto;
use App\Services\GeoRisk\ApiClientContract;

/**
 * Wave 10 — the real backend Dashboard & Visualization API
 * (georisk-platform's contexts/dashboard, present since Sprint 13,
 * untouched this wave). Read-only projections; every field a Dashboard
 * widget shows traces to one of these two real endpoints.
 */
class DashboardRepository
{
    public function __construct(private readonly ApiClientContract $client)
    {
    }

    /** GET /dashboards/executive — real assessment counts/status breakdown/recent reports. */
    public function executive(): ExecutiveDashboardDto
    {
        return ExecutiveDashboardDto::fromArray($this->client->get('/dashboards/executive'));
    }

    /** GET /dashboards/alerts — real alert-rule/notification counts and recent notifications. */
    public function alerts(): AlertDashboardDto
    {
        return AlertDashboardDto::fromArray($this->client->get('/dashboards/alerts'));
    }
}
