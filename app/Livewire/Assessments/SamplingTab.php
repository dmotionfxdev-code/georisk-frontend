<?php

namespace App\Livewire\Assessments;

use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Reactive;
use Livewire\Component;

/**
 * Wave 3 §3/§5 — the Sampling tab's thin orchestrator. Switches between
 * three fully separate Livewire children (List/Wizard/Details) the same
 * way AssessmentDetailPage itself switches Workspace tabs — a plain
 * Blade @if per view, not Alpine x-show, because each view needs its own
 * fresh fetch when it becomes current rather than staying mounted
 * underneath a hidden sibling.
 */
class SamplingTab extends Component
{
    #[Locked]
    public string $assessmentId;

    /**
     * Null until an AOI is defined — sampling campaigns require one
     * (aoi_id is a required field on create). #[Reactive] because this
     * component stays mounted (stable wire:key) across the parent's own
     * re-renders — without it, a user who opens the Sampling tab before
     * ever defining an AOI would stay stuck seeing "no AOI" even after
     * drawing one on the AOI tab, since Livewire doesn't re-run a nested
     * component's mount() on every parent render.
     */
    #[Locked]
    #[Reactive]
    public ?string $aoiId = null;

    /** Passed straight through to SamplingCampaignDetails for the sampling-mode map — already loaded by the parent. */
    #[Locked]
    #[Reactive]
    public ?array $aoiGeometry = null;

    public string $view = 'list';

    public ?string $selectedCampaignId = null;

    public ?string $blockedMessage = null;

    public function mount(string $assessmentId, ?string $aoiId = null, ?array $aoiGeometry = null): void
    {
        $this->assessmentId = $assessmentId;
        $this->aoiId = $aoiId;
        $this->aoiGeometry = $aoiGeometry;
    }

    #[On('sampling-open-wizard')]
    public function openWizard(): void
    {
        if ($this->aoiId === null) {
            $this->blockedMessage = 'Define an AOI first, on the AOI tab, before creating a sampling campaign.';

            return;
        }

        $this->blockedMessage = null;
        $this->view = 'wizard';
    }

    #[On('sampling-campaign-selected')]
    public function openDetails(string $campaignId): void
    {
        $this->selectedCampaignId = $campaignId;
        $this->view = 'details';
    }

    #[On('sampling-back-to-list')]
    public function backToList(): void
    {
        $this->view = 'list';
        $this->selectedCampaignId = null;
    }

    public function render()
    {
        return view('pages.assessments.sampling-tab');
    }
}
