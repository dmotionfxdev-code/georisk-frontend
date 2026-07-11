<?php

namespace App\Livewire\Shared;

use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The MapCanvas spike (Wave 0 spec §7). Generic and repository-agnostic
 * on purpose — it only ever knows "draw a polygon, tell someone about
 * it" or "show me this geometry." AssessmentDetailPage (today) or
 * AoiMapEditor (Wave 3) decide what a drawn polygon actually *means* and
 * persist it; MapCanvas itself never calls a Repository.
 *
 * The wire:ignore boundary lives in the Blade view, not here — this
 * class only needs one thing from JS: the browser-side draw event
 * calling back into `handleGeometryDrawn()` via `$wire.call(...)`.
 */
class MapCanvas extends Component
{
    #[Locked]
    public string $uuid;

    /**
     * draw: polygon tool + save (also how Wave 3 Edit/Replace AOI works —
     * defineAoi() always creates a new version, so "editing" is just
     * drawing again over the existing shape shown via $initialGeojson);
     * display: read-only render of $initialGeojson; sampling (Wave 3):
     * $initialGeojson as the AOI boundary plus $points rendered as
     * stratum-colored markers; compare (Wave 3): $initialGeojson vs
     * $compareGeojson as a ghosted overlay; risk (Wave 8): $initialGeojson
     * as the AOI Boundary layer plus $riskGeojson rendered twice — once as
     * a neutral "Imported Dataset" layer, once styled by risk_level as the
     * "Risk Layer" — both independently toggleable (spec §5).
     */
    public string $mode = 'draw';

    public ?array $initialGeojson = null;

    /** Wave 3 (sampling mode). @var list<array{longitude: float, latitude: float, stratum: ?string}>|null */
    public ?array $points = null;

    /** Wave 3 (compare mode) — the "other" version's geometry, rendered as a ghost overlay. */
    public ?array $compareGeojson = null;

    /**
     * Wave 8 (risk mode) — the real RFC 7946 FeatureCollection from
     * GET /risk-layer.geojson, or null if no risk layer has been
     * generated for this assessment yet (never fabricated in its place).
     */
    public ?array $riskGeojson = null;

    /**
     * Wave 12 — the real Risk Layer's own declared CRS (RiskLayerDto::$crs).
     * Leaflet renders GeoJSON coordinates as WGS84 (EPSG:4326) lng/lat
     * directly, with no reprojection step anywhere in this app — a Risk
     * Layer declared in any other CRS would silently render in the wrong
     * place rather than fail loudly, so the JS side uses this to show an
     * honest "Unsupported CRS" notice instead of attempting to render.
     */
    public ?string $riskCrs = null;

    public function mount(
        ?array $initialGeojson = null,
        string $mode = 'draw',
        ?array $points = null,
        ?array $compareGeojson = null,
        ?array $riskGeojson = null,
        ?string $riskCrs = null,
    ): void {
        $this->uuid = (string) \Illuminate\Support\Str::uuid();
        $this->initialGeojson = $initialGeojson;
        $this->mode = $mode;
        $this->points = $points;
        $this->compareGeojson = $compareGeojson;
        $this->riskGeojson = $riskGeojson;
        $this->riskCrs = $riskCrs;
    }

    /**
     * Called from JS via `$wire.call('handleGeometryDrawn', geojson)` —
     * the one place in the app where "props down, events up" crosses
     * from raw JavaScript into Livewire's own event system (Wave 0 spec
     * §7). Bubbles up as a real Livewire event so whichever parent
     * composed this MapCanvas decides what to do with it.
     */
    public function handleGeometryDrawn(array $geojson): void
    {
        $this->dispatch('geometry-drawn', geojson: $geojson);
    }

    public function render()
    {
        return view('components.map-canvas');
    }
}
