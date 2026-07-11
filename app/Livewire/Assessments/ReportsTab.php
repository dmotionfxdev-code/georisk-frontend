<?php

namespace App\Livewire\Assessments;

use App\Repositories\ReportRepository;
use App\Services\GeoRisk\Exceptions\ApiException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Wave 9 — the Reports tab (spec §1/§8), replacing the Wave 0 placeholder.
 * Read/generate/finalize only through the real, pre-existing Reporting API
 * (georisk-platform's contexts/reporting, unchanged this wave) — this
 * class adds no new backend capability, just a UI for what already exists.
 *
 * No delete action: the real API has no delete endpoint for a Report (a
 * Report is insert-only/versioned, same discipline as AOI/Dataset/
 * PredictionRun) — the view states this honestly rather than showing a
 * button that would 404.
 */
class ReportsTab extends Component
{
    #[Locked]
    public string $assessmentId;

    public bool $loaded = false;

    public ?string $loadError = null;

    public ?string $actionError = null;

    public ?string $flashMessage = null;

    /** @var list<\App\DTOs\ReportDto> */
    public array $reports = [];

    public function mount(string $assessmentId): void
    {
        $this->assessmentId = $assessmentId;
    }

    public function load(ReportRepository $reports): void
    {
        $this->loadError = null;

        try {
            $this->reports = $reports->list($this->assessmentId);
        } catch (ApiException $e) {
            $this->loadError = $e->getMessage();

            return;
        }

        $this->loaded = true;
    }

    /** POST .../reports/actions/generate — assessment:manage, gated in the view. Always creates a brand-new version. */
    public function generate(ReportRepository $reports): void
    {
        $this->actionError = null;
        $this->flashMessage = null;

        try {
            $report = $reports->generate($this->assessmentId);
        } catch (ApiException $e) {
            $this->actionError = $e->getMessage();
            $this->dispatch('toast', message: $e->getMessage(), severity: 'error');

            return;
        }

        $this->flashMessage = "Report v{$report->version} generated.";
        $this->dispatch('toast', message: $this->flashMessage, severity: 'success');
        $this->load($reports);
    }

    /** POST .../reports/{id}/actions/finalize — assessment:manage. One-way DRAFT -> FINALIZED. */
    public function finalize(string $reportId, ReportRepository $reports): void
    {
        $this->actionError = null;
        $this->flashMessage = null;

        try {
            $reports->finalize($this->assessmentId, $reportId);
        } catch (ApiException $e) {
            $this->actionError = $e->getMessage();
            $this->dispatch('toast', message: $e->getMessage(), severity: 'error');

            return;
        }

        $this->flashMessage = 'Report finalized.';
        $this->dispatch('toast', message: $this->flashMessage, severity: 'success');
        $this->load($reports);
    }

    public function render()
    {
        return view('pages.assessments.reports-tab');
    }
}
