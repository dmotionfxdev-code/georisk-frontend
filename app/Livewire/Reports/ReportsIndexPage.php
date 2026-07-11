<?php

namespace App\Livewire\Reports;

use App\Repositories\ReportRepository;
use App\Services\GeoRisk\Exceptions\ApiException;
use Livewire\Component;

/**
 * Wave 9 — the dedicated, tenant-wide Reports section (spec §1), reached
 * from the sidebar's "Reporting" nav item (previously an unavailable
 * placeholder every wave since Wave 0). Backed by the real
 * GET /dashboard/reports endpoint (georisk-platform's Dashboard
 * Projection Layer, Sprint 13, unchanged this wave) — every report across
 * every assessment this tenant can see, one real read, no new backend
 * capability.
 */
class ReportsIndexPage extends Component
{
    public bool $loaded = false;

    public ?string $loadError = null;

    /** @var list<\App\DTOs\ReportDto> */
    public array $reports = [];

    public function mount(ReportRepository $reports): void
    {
        $this->loadError = null;

        try {
            $this->reports = $reports->listForTenant();
        } catch (ApiException $e) {
            $this->loadError = $e->getMessage();

            return;
        }

        $this->loaded = true;
    }

    public function render()
    {
        return view('pages.reports.index')->layout('layouts.app', [
            'title' => 'Reports — NOVA GeoRisk',
            'activeSection' => 'reporting',
        ]);
    }
}
