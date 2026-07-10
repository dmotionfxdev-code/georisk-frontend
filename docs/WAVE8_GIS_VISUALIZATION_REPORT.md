# Wave 8 — GIS Visualization & Interactive Mapping

**Scope:** frontend-only, `georisk-frontend`. Consumes Sprint C's real backend GeoJSON Risk Layer API (`/assessments/{id}/risk-layer`, `/risk-layer.geojson`, `/risk-summary`) exactly as it exists — no backend file was modified, no API contract changed, and FIRAS/WRRAS/Prediction/Validation/Reporting source is untouched.

---

## 0. Important correction to the Sprint 14 Capability Verification Report

Building this wave required actually exercising the RISK stage cascade end-to-end against a genuinely-current backend, and that surfaced a factual error in the previously-delivered `CAPABILITY_VERIFICATION_REPORT.md`. That report stated the Hazard/Prediction pipelines always run on hardcoded stub data (`StubIndicatorInputProvider` / `StubPredictionDataProvider`), citing `api/app.py`. **This is no longer true of the current backend source** (and, on inspection of the wiring code's own comments, may not have been true even at the time — the report appears to have been checked against a stale copy):

```python
# api/app.py — current source
analysis_executor = AnalysisStageExecutor(
    app.state.db,
    strategy_registry,
    CompositionRootIndicatorInputProvider(app.state.db),   # Sprint A — real, not Stub
    CompositionRootRiskLayerService(app.state.db),
)
...
app.state.prediction_data_provider = CompositionRootPredictionDataProvider(app.state.db)  # Sprint A — real, not Stub
```

`CompositionRootIndicatorInputProvider` (`api/analysis_ports.py`) genuinely requires a real, tenant-cataloged Data Acquisition dataset named `f"{hazard_type}:{stage_type}"` (e.g. `FLOOD:HAZARD`) for every leaf stage — confirmed by deliberately running a workflow with no such dataset cataloged, which produced a real `StageResult.FAILED`:

```
"No cataloged Data Acquisition dataset named 'FLOOD:HAZARD' exists for this tenant —
upload and catalog one (e.g. via Local Upload) before running the Hazard stage of a Flood assessment."
```

**Corrected statement for Q1 of the prior report:** the Hazard/Prediction computation pipelines run on real, tenant-uploaded data once that data is cataloged under the exact required dataset-name convention — they are no longer hardcoded to synthetic stub values in the current backend. The Regression-Validation-reads-real-PredictionRun finding from the prior report still holds, and now rests on genuinely real upstream data rather than stub-derived data.

This correction does not change any of Wave 8's own findings below (Shapefile handling, map/chart/report capabilities, etc.), which were all independently re-verified against the current source in this wave.

---

## 1. Implementation Summary

| Requirement | Delivered as |
|---|---|
| Interactive Map (Leaflet, OSM, responsive, fullscreen, zoom, scale) | New `risk` mode added to the existing shared `MapCanvas` Livewire component (`app/Livewire/Shared/MapCanvas.php`, `resources/js/map/map-canvas.js`, `resources/views/components/map-canvas.blade.php`) — additive only, every prior mode (draw/display/sampling/compare) unchanged. Scale control and a native-Fullscreen-API button were added generically (all modes benefit). Zoom control was already on by default. |
| Risk Layer Rendering (Polygon/MultiPolygon/Point/LineString) | `L.geoJSON(riskGeojson, ...)` renders whatever geometry type the backend actually returns — no per-geometry-type branching, no fabricated geometry. |
| Risk Styling by backend `risk_level` | `riskLevelColor()` maps the *actual* `LOW`/`MODERATE`/`HIGH`/`SEVERE` strings the backend's `classify_risk()` produces to colors; an unrecognized future label still gets a stable color via the same first-seen-assignment pattern already used for sampling strata (`stratumColor()`) — never hardcodes or re-implements the backend's classification formula. |
| Feature Popup | `buildRiskPopupHtml()` renders the 8 named fields, then generically renders every other property the backend attached (hazard-specific attributes + nested `source_attributes`) — nothing hardcodes a per-hazard field name. |
| Layer Control (AOI / Imported Dataset / Risk Layer) | Three checkboxes toggle three Leaflet layer groups. "Imported Dataset" and "Risk Layer" intentionally render the *same* real `riskGeojson` features (neutral vs. risk-colored) — there is no separate dataset-footprint endpoint in this platform, and the report says so explicitly in the UI rather than fabricating a second geometry source. |
| Legend | Built only from `risk_level` values actually observed while styling the loaded features — not a fixed five-level scheme (the backend only ever produces LOW/MODERATE/HIGH/SEVERE). |
| Download GeoJSON | New `RiskLayerDownloadController` (`app/Http/Controllers/`) proxies `GET /risk-layer.geojson` through the existing `ApiClient`/`RiskLayerRepository` and re-serves it with `Content-Disposition: attachment` — needed because the backend's bearer token lives server-side and never reaches the browser (Wave 0's architecture), so a plain `<a href>` to the real API can't carry auth. No backend change. |
| Assessment Integration (auto-load on RISK completion) | New `RiskMapTab` Livewire component (`app/Livewire/Assessments/RiskMapTab.php`), same `wire:init="load"` + `#[On('assessment-status-changed')]` pattern already proven by `HazardAnalysisTab` — refreshes automatically when the Workflow tab advances a stage, no manual action. |
| Error Handling (404 / empty / backend-down / auth) | `RiskLayerRepository` normalizes a 404 to `null` (matching the backend's own "benign, not an error" framing for `RiskLayerNotFoundError`) → an honest empty state, not an error banner. Other `ApiException` subclasses surface their real message via the same `loadError` pattern every other tab uses. |
| Testing | 15 new Pest tests (repository, Livewire component, download route) + 1 new Playwright script (`wave8-risk-map-check.mjs`), both described below. |

**New files:** `app/DTOs/RiskLayerDto.php`, `app/DTOs/RasterMetadataDto.php`, `app/Repositories/RiskLayerRepository.php`, `app/Http/Controllers/RiskLayerDownloadController.php`, `app/Livewire/Assessments/RiskMapTab.php`, `resources/views/pages/assessments/risk-map-tab.blade.php`, `scripts/wave8-risk-map-check.mjs`, three new test files.

**Modified files (additive only):** `app/Livewire/Shared/MapCanvas.php` (new optional `riskGeojson` param, default `null`), `resources/js/map/map-canvas.js` (new `risk` mode branch + helpers, universal scale control/fullscreen/invalidateSize additions), `resources/views/components/map-canvas.blade.php` (new risk-mode chrome), `resources/views/pages/assessments/detail.blade.php` (new "Risk Map" tab entry), `routes/web.php` (new download route).

---

## 2. A real bug found and fixed along the way

The first live run rendered the real risk polygons at **2×3 screen pixels** instead of their correct size. Root cause: `MapCanvas`'s risk-mode instance mounts behind a `wire:init`-triggered Livewire morph (the map only enters the DOM once `RiskMapTab`'s own AJAX fetch resolves) — at the exact moment Alpine's `x-init="mount()"` ran, the browser hadn't yet settled layout for the just-inserted subtree, so `L.map()`'s internal size measurement read a 0×0 container and `fitBounds()` computed a real, correct geographic bound but rendered it at zoom 19 into that phantom 0×0 box. Fixed with the standard Leaflet remedy — an `invalidateSize()` + non-animated refit deferred one `requestAnimationFrame` past mount — confirmed via direct inspection of the live `L.Map` instance (`zoom: 19, containerSize: {x:0,y:0}` before → `zoom: 12, containerSize: {x:958,y:384}` after). This fix is generic (benefits every mode, not just risk) and shipped in `map-canvas.js`.

---

## 3. Live Verification (real backend, no mocks)

The dev backend in this environment had been serving a **stale, pre-Sprint-C snapshot** (missing `/risk-layer` entirely, and using the old magic-byte-only Shapefile check). To genuinely exercise Sprint C, it was rebuilt from the current `georisk-platform` source and restarted — this environment's only available Python is 3.10, while `pyproject.toml` targets 3.12, so a 3-line, backend-code-untouched compatibility shim (`datetime.UTC`, `enum.StrEnum`, `typing.Self` — all present in 3.11+, all trivially polyfillable) was loaded ahead of the app; `alembic upgrade head` then applied migrations through `0019_security_hardening` (including `0018_risk_layer`, the new table this wave depends on). No backend source file was edited.

**Seed used:** a real ESRI Shapefile ZIP (`.shp`/`.shx`/`.dbf`/`.prj`, built with `pyshp` — the same library `georisk-platform`'s own `test_risk_layer_api.py` fixture uses) uploaded via `POST /acquisition-jobs` as `FLOOD:RISK`, genuinely parsed by Sprint B's `pyogrio`/`shapely`-backed importer; real `FLOOD:HAZARD`/`FLOOD:EXPOSURE`/`FLOOD:VULNERABILITY` JSON datasets (payloads copied verbatim from the backend's own `tests/integration/_sprint_a_seed_helpers.py`, required now that Sprint A wiring is real — see §0); a real 5-stage AUTOMATIC FIRAS workflow cascade.

**Result:** `risk_level=LOW, feature_count=2, geometry_type=Polygon` — a genuine `RiskLayer` row, generated automatically by `CompositionRootRiskLayerService` the moment the RISK stage completed, with zero manual step.

**Playwright (`scripts/wave8-risk-map-check.mjs`), 21/21 checks passed:**

```
✓ Login works
✓ Risk Map tab auto-loads the real generated layer — no manual refresh/generate action exists
✓ Shows the real risk index computed by the backend
✓ Shows the real risk level string the backend actually returned (not a fabricated 5-level scheme)
✓ Shows the real feature count
✓ Shows the real geometry type
✓ Honestly discloses no raster/pixel-grid layer exists
✓ Layer Control shows AOI Boundary / Imported Dataset / Risk Layer toggles
✓ Legend renders the real risk_level category
✓ Feature Popup shows Assessment / Hazard Type / Risk Index / Risk Level / Dataset / Formula Version / Analysis Date / Geometry Type (8 checks)
✓ Feature Popup shows real hazard-specific/source attributes (name/area_ha from the uploaded Shapefile)
✓ Download GeoJSON produces a real file via the existing backend endpoint
✓ Fullscreen control is present
✓ Logout works

ALL WAVE 8 RISK MAP STEPS PASSED
```

Re-run twice for stability; both runs passed identically.

**Regression check:** `golden-path-check.mjs`, `wave1`–`wave3` all still pass unmodified against the now-real backend. `wave4-hazard-analysis-check.mjs` also passes (it benefits from the real datasets this wave's own seeding left behind in the shared dev database). **`wave6-prediction-check.mjs` and `wave7-validation-check.mjs` now fail** — not because of anything this wave touched (no Prediction/Validation file was modified), but because those scripts were never updated for Sprint A's real `CompositionRootPredictionDataProvider` wiring once the backend stopped being stub-only. This is a pre-existing gap between those two scripts and the current backend, discovered incidentally; fixing it is out of scope for a frontend-only GIS wave that must not touch Prediction/Validation.

**Pest:** 240/240 passing (525 assertions, 47 test files) — 15 new tests added this wave, zero regressions.

## 4. Screenshot

`wave8_risk_map_screenshot.png` (real run, Ikwiriri/Rufiji area, Tanzania): risk facts (Risk Index 0.1100 / LOW / Low Risk / 2 features), geometry/CRS/formula-version/generated-at panel with an honest "vector only" note, Download GeoJSON button, Layer Control (AOI Boundary + Risk Layer checked, Imported Dataset unchecked), a real OSM basemap with two green risk-colored parcels, and an open Feature Popup showing Formula Version, Analysis Date, Geometry Type, stage_type, flood_risk_index, and the real uploaded Shapefile's `source_attributes` (`name: "Parcel North"`, `area_ha: 12.5`).

---

## 5. Updated Frontend Capability Matrix (supersedes the Wave-7-era matrix for these rows)

| Capability | Status | Evidence |
|---|---|---|
| Risk/hazard map visualization on the AOI | **VERIFIED IMPLEMENTED** (new, Wave 8) | Real GeoJSON risk polygons render, styled by real `risk_level`, on a real interactive Leaflet map — `wave8-risk-map-check.mjs`. |
| Feature-level popup with assessment/hazard/risk/dataset/formula/date/geometry + hazard-specific attributes | **VERIFIED IMPLEMENTED** (new, Wave 8) | 9/9 popup-content checks passed against a real clicked feature. |
| Dynamic risk legend | **VERIFIED IMPLEMENTED** (new, Wave 8) | Built from observed `risk_level` values only, never a hardcoded scheme. |
| Layer control (AOI / Dataset / Risk) | **VERIFIED IMPLEMENTED** (new, Wave 8) — with the honest caveat that "Imported Dataset" and "Risk Layer" share one real geometry source, disclosed in-UI. |
| Download GeoJSON | **VERIFIED IMPLEMENTED** (new, Wave 8) | Real file download via a thin authenticated proxy over the existing backend endpoint. |
| Fullscreen / scale control | **VERIFIED IMPLEMENTED** (new, Wave 8) | Native Fullscreen API + `L.control.scale()`, added generically to the shared map component. |
| Automatic load on RISK-stage completion | **VERIFIED IMPLEMENTED** (new, Wave 8) | Same proven `wire:init` + `assessment-status-changed` pattern as Hazard Analysis; verified live, no manual refresh clicked anywhere in the Playwright run. |
| Raster/pixel-grid hazard layers | **NOT IMPLEMENTED** (unchanged) | Backend's own `raster_metadata.available` is `False`; UI states this honestly rather than hiding or faking it. |
| Hazard/Prediction computation using real tenant data | **VERIFIED IMPLEMENTED as of Sprint A** (correction to prior report, §0) | Requires a real cataloged dataset per `{hazard_type}:{stage_type}`; fails honestly (`StageResult.FAILED`) if absent — no silent stub fallback in production wiring. |
| Charts / non-map data visualizations | **NOT IMPLEMENTED** (unchanged — out of scope for Wave 8, which is map-only) | No charting library exists in the project; unrelated to this wave's deliverable. |
| Reports (PDF/DOCX) | **NOT IMPLEMENTED** (unchanged, untouched this wave) | Still the Wave 0 placeholder per the prior report. |
