<?php

namespace App\Livewire\Assessments;

use App\DTOs\AoiDto;
use App\Repositories\GeospatialRepository;
use App\Services\GeoRisk\Exceptions\ApiException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Wave 3 §1 — AOI Version History + Compare panels. Its own nested,
 * lazily-loaded component (WorkflowTimeline's `wire:init="load"` pattern,
 * Wave 2 §3/§5) rather than more properties on AssessmentDetailPage: the
 * parent's existing Wave 0/1/2 tests fake a fixed set of endpoints, and a
 * third eager fetch (versions, on top of the assessment + current AOI)
 * would break them for no reason this tab can't solve on its own.
 */
class AoiVersionHistory extends Component
{
    #[Locked]
    public string $assessmentId;

    public bool $loaded = false;

    public ?string $loadError = null;

    /** @var list<AoiDto> oldest first, as returned by the API. */
    public array $versions = [];

    /** Two version ids selected for the compare overlay — empty/one/two entries. */
    public array $compareSelection = [];

    public function mount(string $assessmentId): void
    {
        $this->assessmentId = $assessmentId;
    }

    /** Triggered by wire:init — the first real fetch happens after the initial paint, not blocking it. */
    public function load(GeospatialRepository $geospatial): void
    {
        $this->loadError = null;

        try {
            $this->versions = $geospatial->listVersions($this->assessmentId);
        } catch (ApiException $e) {
            $this->loadError = $e->getMessage();

            return;
        }

        $this->loaded = true;
    }

    /** A new AOI version was just saved from the Edit/Replace flow — refresh so it shows up here too. */
    #[On('geometry-drawn')]
    public function refresh(GeospatialRepository $geospatial): void
    {
        if ($this->loaded) {
            $this->load($geospatial);
        }
    }

    /** Toggles a version in/out of the two-way compare selection; picking a third drops the oldest pick. */
    public function toggleCompare(string $versionId): void
    {
        if (in_array($versionId, $this->compareSelection, true)) {
            $this->compareSelection = array_values(array_diff($this->compareSelection, [$versionId]));

            return;
        }

        $this->compareSelection[] = $versionId;

        if (count($this->compareSelection) > 2) {
            array_shift($this->compareSelection);
        }
    }

    public function clearCompare(): void
    {
        $this->compareSelection = [];
    }

    public function findVersion(string $versionId): ?AoiDto
    {
        foreach ($this->versions as $version) {
            if ($version->id === $versionId) {
                return $version;
            }
        }

        return null;
    }

    public function compareLeft(): ?AoiDto
    {
        return isset($this->compareSelection[0]) ? $this->findVersion($this->compareSelection[0]) : null;
    }

    public function compareRight(): ?AoiDto
    {
        return isset($this->compareSelection[1]) ? $this->findVersion($this->compareSelection[1]) : null;
    }

    public function render()
    {
        return view('pages.assessments.aoi-version-history');
    }
}
