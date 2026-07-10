<?php

namespace App\Livewire\Assessments;

use App\DTOs\SamplingCampaignDto;
use App\Enums\SamplingCampaignStatus;
use App\Repositories\SamplingRepository;
use App\Services\GeoRisk\Exceptions\ApiException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Wave 3 §3/§4 — campaign metadata plus the sampling visualization
 * (AOI boundary + sample points + metadata, spec §4). Points are only
 * fetched once the campaign is actually GENERATED — DRAFT campaigns have
 * no sample_points yet, so there's nothing real to show on the map for
 * them beyond the AOI itself.
 */
class SamplingCampaignDetails extends Component
{
    #[Locked]
    public string $assessmentId;

    #[Locked]
    public string $campaignId;

    /** The AOI boundary to render underneath the sample points — passed down from the parent, already loaded there. */
    public ?array $aoiGeometry = null;

    public bool $loaded = false;

    public ?string $loadError = null;

    public ?SamplingCampaignDto $campaign = null;

    /** @var list<array{longitude: float, latitude: float, stratum: ?string}> */
    public array $points = [];

    public ?string $actionError = null;

    public function mount(string $assessmentId, string $campaignId, ?array $aoiGeometry = null): void
    {
        $this->assessmentId = $assessmentId;
        $this->campaignId = $campaignId;
        $this->aoiGeometry = $aoiGeometry;
    }

    public function load(SamplingRepository $sampling): void
    {
        $this->loadError = null;

        try {
            $this->campaign = $sampling->find($this->assessmentId, $this->campaignId);

            if ($this->campaign->status === SamplingCampaignStatus::Generated) {
                $this->loadPoints($sampling);
            }
        } catch (ApiException $e) {
            $this->loadError = $e->getMessage();

            return;
        }

        $this->loaded = true;
    }

    private function loadPoints(SamplingRepository $sampling): void
    {
        $points = $sampling->listPoints($this->assessmentId, $this->campaignId);
        $this->points = array_map(fn ($p) => ['longitude' => $p->longitude, 'latitude' => $p->latitude, 'stratum' => $p->stratum], $points);
    }

    /** assessment:manage — DRAFT -> GENERATED, the backend's own action, not a client-side computation of points. */
    public function generatePoints(SamplingRepository $sampling): void
    {
        $this->actionError = null;

        try {
            $this->campaign = $sampling->generatePoints($this->assessmentId, $this->campaignId);
            $this->loadPoints($sampling);
        } catch (ApiException $e) {
            $this->actionError = $e->getMessage();

            return;
        }

        $this->dispatch('toast', message: 'Sample points generated.', severity: 'success');
        $this->dispatch('sampling-campaign-saved');
    }

    public function backToList(): void
    {
        $this->dispatch('sampling-back-to-list');
    }

    public function render()
    {
        return view('pages.assessments.sampling-campaign-details');
    }
}
