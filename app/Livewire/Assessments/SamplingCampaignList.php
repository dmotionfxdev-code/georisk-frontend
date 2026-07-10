<?php

namespace App\Livewire\Assessments;

use App\DTOs\SamplingCampaignDto;
use App\Repositories\SamplingRepository;
use App\Services\GeoRisk\Exceptions\ApiException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Wave 3 §3 — the Sampling tab's list view, one of the three views
 * SamplingTab switches between. Real GET /assessments/{id}/sampling-campaigns,
 * a plain {data: [...]} envelope (no cursor fields — confirmed against the
 * real route), so this uses the same lazy `wire:init="load"` pattern as
 * WorkflowTimeline/AoiVersionHistory rather than DataTable's cursor
 * pagination props, which don't apply here.
 */
class SamplingCampaignList extends Component
{
    #[Locked]
    public string $assessmentId;

    public bool $loaded = false;

    public ?string $loadError = null;

    /** @var list<SamplingCampaignDto> */
    public array $campaigns = [];

    public function mount(string $assessmentId): void
    {
        $this->assessmentId = $assessmentId;
    }

    public function load(SamplingRepository $sampling): void
    {
        $this->loadError = null;

        try {
            $this->campaigns = $sampling->list($this->assessmentId);
        } catch (ApiException $e) {
            $this->loadError = $e->getMessage();

            return;
        }

        $this->loaded = true;
    }

    /** A campaign was just created or generated elsewhere — refresh so the list stays current. */
    #[On('sampling-campaign-saved')]
    public function refresh(SamplingRepository $sampling): void
    {
        if ($this->loaded) {
            $this->load($sampling);
        }
    }

    public function openWizard(): void
    {
        $this->dispatch('sampling-open-wizard');
    }

    public function openCampaign(string $campaignId): void
    {
        $this->dispatch('sampling-campaign-selected', campaignId: $campaignId);
    }

    public function render()
    {
        return view('pages.assessments.sampling-campaign-list');
    }
}
