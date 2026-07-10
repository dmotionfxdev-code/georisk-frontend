<?php

namespace App\Livewire\Assessments;

use App\DTOs\RiskLayerDto;
use App\Repositories\RiskLayerRepository;
use App\Services\GeoRisk\Exceptions\ApiException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Wave 8 — GIS Visualization & Interactive Mapping. Consumes Sprint C's
 * real backend GeoJSON Risk Layer API only (no backend change, no new API
 * contract). Same lazy `wire:init="load"` + `#[On('assessment-status-
 * changed')]` refresh pattern HazardAnalysisTab already established —
 * this is exactly what satisfies spec §8's "when an Assessment reaches a
 * completed Risk stage, automatically load and display its Risk Layer,
 * no manual refresh": the Workflow tab dispatches that event on every
 * stage advance, and this tab already re-fetches when it does.
 *
 * A missing RiskLayer (404) is a benign, expected state per the backend's
 * own RiskLayerNotFoundError docstring, never treated as an error —
 * RiskLayerRepository already normalizes it to null.
 */
class RiskMapTab extends Component
{
    #[Locked]
    public string $assessmentId;

    /** Passed straight through to MapCanvas's 'risk' mode as the AOI Boundary layer — already loaded by the parent. */
    public ?array $aoiGeometry = null;

    public bool $loaded = false;

    public ?string $loadError = null;

    public ?RiskLayerDto $riskLayer = null;

    /** @var array{type: string, features: list<array>}|null */
    public ?array $riskGeojson = null;

    public function mount(string $assessmentId, ?array $aoiGeometry = null): void
    {
        $this->assessmentId = $assessmentId;
        $this->aoiGeometry = $aoiGeometry;
    }

    /** Triggered by wire:init — the first real fetch happens after the initial paint, not blocking it. */
    public function load(RiskLayerRepository $riskLayers): void
    {
        $this->loadError = null;

        try {
            $this->riskLayer = $riskLayers->latest($this->assessmentId);
            $this->riskGeojson = $this->riskLayer !== null ? $riskLayers->geojson($this->assessmentId) : null;
        } catch (ApiException $e) {
            $this->loadError = $e->getMessage();

            return;
        }

        $this->loaded = true;
    }

    /**
     * Re-fetch whenever the Workflow tab starts a workflow or advances a
     * stage (spec §8) — the same event HazardAnalysisTab already listens
     * to for the identical reason. If the RISK stage just completed and
     * CompositionRootRiskLayerService found a genuine Shapefile-sourced
     * geometry dataset, the freshly-generated layer appears here with no
     * manual reload.
     */
    #[On('assessment-status-changed')]
    public function refresh(RiskLayerRepository $riskLayers): void
    {
        if ($this->loaded) {
            $this->load($riskLayers);
        }
    }

    public function render()
    {
        return view('pages.assessments.risk-map-tab');
    }
}
