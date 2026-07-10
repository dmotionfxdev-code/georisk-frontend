# NOVA GeoRisk — Capability Verification Report

> **⚠ CORRECTION (Wave 8):** Q1/Q4/Q5/Q6 below state that Hazard/Prediction computation always runs on hardcoded stub data (`StubIndicatorInputProvider`/`StubPredictionDataProvider`). Building Wave 8 required actually running the RISK stage cascade against the current backend source, which showed this is **no longer accurate** — `api/app.py` wires `CompositionRootIndicatorInputProvider`/`CompositionRootPredictionDataProvider` (Sprint A), real code that requires (and fails honestly without) a real tenant-cataloged dataset. See `docs/WAVE8_GIS_VISUALIZATION_REPORT.md` §0 for the full correction, evidence, and what to tell the client instead. Every other finding in this report (Shapefile handling, maps/charts/tables/reports, frontend exposure) was independently re-checked in Wave 8 and still holds as of this writing.

**Scope:** `georisk-platform` (FastAPI backend, through Sprint 14) + `georisk-frontend` (Laravel/Livewire, through Wave 7)
**Method:** every claim below is traced to a specific file/class/route/test in the current codebase. Nothing here is drawn from architecture docs or design intent — only from what the code actually does when run.
**Classification legend:** VERIFIED IMPLEMENTED (real code path, exercised by a passing automated test against the live backend) · PARTIALLY IMPLEMENTED (real code exists but with a material gap, a hardcoded stub in place of real data, or no test coverage) · NOT IMPLEMENTED (no code path exists).

---

## 1. Can the system perform a complete end-to-end analysis from uploaded/input data?

**PARTIALLY IMPLEMENTED.**

The workflow *mechanically* runs end-to-end — an assessment's AOI → Sampling Campaign → Workflow (Hazard→Exposure→Vulnerability→Risk→Resilience) → Prediction → Validation chain all execute for real, produce real database rows, and are all reachable from the real UI. This part is genuine.

**But the numbers that chain computes from are not the user's uploaded/acquired data.** Two hardcoded facts prove this:

- **Hazard indicator computation** (`AnalysisStageExecutor`, the class that runs every FIRAS/WRRAS stage) is constructed with no real input provider:
  ```python
  # api/app.py:156
  analysis_executor = AnalysisStageExecutor(app.state.db, strategy_registry)
  ```
  Its constructor signature (`api/workflow_stage_executors.py:166-175`) defaults `input_provider` to `StubIndicatorInputProvider()` whenever the third argument is omitted — and it always is omitted here. `StubIndicatorInputProvider` (`contexts/analysis/application/ports.py`) returns the *same fixed dictionary of numbers* for every single assessment of a given hazard type, regardless of any AOI, dataset, or acquisition job that assessment has.

- **Prediction observations** (`PredictionDataProvider`) are wired the same way, with no alternative even offered:
  ```python
  # api/app.py:190
  app.state.prediction_data_provider = StubPredictionDataProvider()
  ```
  `StubPredictionDataProvider.generate_observations()` synthesizes random observations per variable's declared `(value_min, value_max)` range — it never reads a real per-observation dataset (the code's own docstring: *"no context anywhere in this platform has real per-observation predictor values yet"*).

- **Data Acquisition's real datasets are never read by Analysis or Prediction.** The only place a catalogued `Dataset` is ever read cross-context is Reporting (`api/reporting_ports.py:226`, `CompositionRootDatasetCatalogReader` — used only to list dataset provenance inside a Report snapshot). No composition-root class bridges Data Acquisition → Analysis or Data Acquisition → Prediction.

**One real exception:** Google Earth Engine acquisition (`GoogleEarthEngineProvider`, `contexts/data_acquisition/infrastructure/gee_connector.py`) genuinely calls the real `earthengine-api` (`ee.Geometry(...)`, `image.reduceRegion(...).getInfo()`) against the assessment's real AOI geometry — this is real I/O, not a stub. It fails today only because no real GEE service-account credentials are configured in this environment (confirmed live: `"Google Earth Engine is not configured (no service account credentials set)"`). If configured, this one acquisition path would fetch real satellite band statistics — but even then, those fetched values still don't feed into the Hazard/Prediction computation above (no wiring exists for that either).

**Regression Validation is a genuinely real integration** — `CompositionRootRegressionValidationSubjectResolver` (`api/validation_ports.py`) reads a real `PredictionRun` row from the database and reuses its already-computed RMSE/MAE/MSE/R²/Adjusted R² verbatim. This is real *software* integration between two contexts — it is not, however, real-world ground truth, since the `PredictionRun` it reads was itself computed from `StubPredictionDataProvider`'s synthetic observations.

**Bottom line to tell the client:** the pipeline's plumbing is real and fully wired; the hazard and prediction *math* runs against built-in synthetic reference data, not the client's uploaded files, today.

---

## 2. Does the system generate analysis outputs?

| Output | Status | Evidence |
|---|---|---|
| **Risk/flood/analysis maps for the AOI** | **NOT IMPLEMENTED** | `resources/js/map/map-canvas.js` only ever renders: an OSM basemap tile layer, AOI polygons (`L.polygon`/`L.geoJSON`), sample points (`L.circleMarker`), and a ghost-overlay AOI for version comparison. There is no raster layer, no WMS layer, no choropleth-on-map anywhere in the code (`grep` for `L.imageOverlay`/WMS returns nothing). The app states this honestly in two places: `hazard-analysis-tab.blade.php:147-148` — *"Risk visualization overlays and raster/vector hazard layers are not available yet — no endpoint exposes rasterized or vectorized risk output today"* — and `datasets-tab.blade.php:205` — *"Dataset footprint/coverage overlays are not available yet."* |
| **Charts** | **NOT IMPLEMENTED** (as charts) | No charting library exists anywhere in the project (`package.json` dependencies: only `leaflet`; no Chart.js/D3/ApexCharts/Highcharts in `resources/` at all). The one thing that *looks* chart-like — the correlation "heatmap" in `prediction-tab.blade.php` — is a plain HTML `<table>` with inline `style="background-color: rgba(...)"` per cell (`prediction-tab.blade.php:208-213`), not a rendered chart/graph. |
| **Tables** | **VERIFIED IMPLEMENTED** | Real, working data tables throughout: Dataset Catalog, Acquisition Jobs, Prediction History, Validation History, confusion matrix, coefficient table, correlation matrix table, AOI version history — all populated from live API responses and covered by passing Pest tests. |
| **Reports** | **NOT IMPLEMENTED (frontend); backend produces a data snapshot, not a document** | Backend `contexts/reporting` exists and can generate/finalize a `Report` aggregate — but its own schema docstring says plainly: *"'PDF-ready report structure' (Sprint 9 requirement #8) is satisfied by this shape itself: an ordered set of self-contained sections a future PDF/DOCX renderer can walk one at a time, **without that renderer existing yet (explicitly out of scope this sprint)**"* (`contexts/reporting/interface/schemas.py:1-6`). No PDF/DOCX/export ever gets produced. On the frontend, the Reports tab has never been built — it is still the exact Wave 0 placeholder: `<x-empty-state icon="▣" title="Reports" message="Coming in a later wave — draft generation and finalized report archive." />` (`resources/views/pages/assessments/detail.blade.php:216-219`). |
| **Prediction outputs** | **VERIFIED IMPLEMENTED** (as statistics, not maps) | Correlation (Pearson/Spearman/Kendall) and Multiple Linear Regression genuinely compute and display real coefficients/R²/RMSE/MAE/formula, verified live end-to-end by `scripts/wave6-prediction-check.mjs`. There is no spatial/raster prediction surface — only tabular regression statistics (see caveat in Q1 about the underlying data being synthetic). |

---

## 3. Can a user import ESRI Shapefiles (.shp)?

**PARTIALLY IMPLEMENTED — and the import is a single-file structural check, not real shapefile parsing.**

**Does it need the full .shp/.shx/.dbf/.prj set?** No — and it *cannot* accept the set even if offered one. The upload UI is a single-file `<input type="file">` (no `multiple` attribute) bound to one Livewire property:
```blade
<!-- schedule-acquisition-wizard.blade.php:85 -->
<input type="file" wire:model="uploadedFile" class="block w-full text-sm text-ink-dim" />
```
```php
// ScheduleAcquisitionWizard.php:56, 185
public $uploadedFile = null;
$rawContentBase64 = base64_encode($this->uploadedFile->get());
```
Exactly one file's raw bytes are base64-encoded and sent as `raw_content_base64` in one API call. There is no field, no second/third file input, and no request schema slot for `.shx`, `.dbf`, or `.prj` anywhere in the codebase (`grep -rn "\.shx\|\.dbf\|\.prj"` across the entire backend source returns nothing).

**Exactly how a "shapefile" is handled server-side:**
```python
# contexts/data_acquisition/domain/validation.py
_SHAPEFILE_MAGIC = b"\x00\x00\x27\x0a"

def validate_shapefile(content: bytes) -> tuple[list[str], dict[str, object]]:
    if len(content) < 100 or content[:4] != _SHAPEFILE_MAGIC:
        return ["Content does not start with a valid Shapefile (.shp) header"], {}
    return [], {"byte_size": len(content)}
```
This is the **entire** shapefile-handling logic in the platform: check the file is ≥100 bytes and its first 4 bytes match the ESRI `.shp` file-code magic number (9994, big-endian). No shapefile library is a dependency anywhere (`geopandas`/`shapely`/`fiona`/`pyshp` all absent from `requirements.lock`) — confirmed by the backend's own `pyproject.toml` comment: *"Hazard-specific dependencies (geopandas, rasterio, shapely, ...) are deliberately NOT added ... they land with the sprint that first needs them"* — as of Sprint 14, that sprint has not arrived. The uploaded bytes are stored as an opaque blob and catalogued as a `Dataset` with `dataset_type=VECTOR` and `spatial_coverage` explicitly marked `"Not derived"` (`handlers.py:359-361`). **No geometry, attribute table, or projection is ever read from a shapefile — a file that merely starts with the right 4 magic bytes is accepted; a real, complete, valid shapefile's actual contents are never parsed or verified.**

**Test coverage:** the backend has one unit test for the magic-byte check (`tests/unit/test_data_acquisition_validation.py`), using a synthetic 100-byte blob, not a real `.shp` file. Neither the frontend Pest suite nor any of the 8 Playwright scripts exercise the `SHAPEFILE` format at all — every acquisition test/script uses `GEOJSON`.

---

## 4. Fully implemented and verified (real backend + passing automated test against the live backend)

- Authentication (JWT guard, encrypted session token storage) — `scripts/golden-path-check.mjs`.
- Assessment CRUD, list filters, 4-step Create Wizard, Workspace tab shell — `scripts/wave2-workspace-check.mjs`.
- Admin: user roster, invite/suspend, workflow template publish — `scripts/wave1-admin-check.mjs`.
- AOI define/edit/replace (versioned, immutable), version history + compare, Sampling Campaigns (Stratified/Simple Random) with real generated sample points — `scripts/wave3-geospatial-check.mjs`.
- Hazard Analysis stage cascade and display (both FIRAS and WRRAS, one generic screen) — real computed indicators, workflow progress, risk summary — `scripts/wave4-hazard-analysis-check.mjs` (caveat: computed from stub inputs, see Q1).
- Dataset Catalog, Acquisition Jobs (schedule/launch), real file upload for Local Upload provider, linked-dataset Assessment integration — `scripts/wave5-datasets-check.mjs`.
- Prediction: variable selection/confirmation, Correlation, Multiple Linear Regression, history, result drawer — `scripts/wave6-prediction-check.mjs` (caveat: computed from stub observations, see Q1).
- Validation: Classification and Regression validation, PASS/FAIL verdicts, cursor-paginated history, result drawer — `scripts/wave7-validation-check.mjs`.

All of the above: 225/225 Pest tests passing, 8/8 Playwright scripts passing (83/83 individual checks), re-verified today (see `docs/QA_REPORT.md`).

## 5. Implemented but not yet fully tested

- **Shapefile acquisition end-to-end** (schedule → execute → catalog with `format=SHAPEFILE`): the code path exists (same generic pipeline as GeoJSON/CSV) but is never exercised by any automated test — only its isolated magic-byte validator function has a unit test.
- **Google Earth Engine acquisition with real credentials**: the connector code is real, but every automated run in this environment hits the "not configured" branch — the actual `ee.Geometry`/`reduceRegion` code path has never run against real GEE service-account credentials in any test.
- **USGS / NASA / Copernicus HTTP acquisition providers**: same situation — real `HttpAcquisitionProvider` code exists (`contexts/data_acquisition/infrastructure/providers.py`) but every automated run hits the "not configured (no base_url set)" branch; a real successful fetch from any of these three has never been observed.
- **Firefox/Safari rendering**: all Playwright verification is Chromium-only (`import { chromium } from 'playwright'` in every script); no automated or manual cross-browser pass has been recorded for Waves 3–7's newer UI.

## 6. Requested capabilities currently NOT implemented

- Rasterized or vectorized risk/hazard/flood map layers on the map (only AOI + sample points render).
- Any charting library / rendered chart, graph, or plot (only tables and one CSS-colored table).
- PDF/DOCX/exportable report generation and the entire Reports tab UI.
- Alerts / Notifications UI (backend context exists; no frontend was built, matching every wave's explicit exclusion).
- Multi-file Shapefile import (.shp+.shx+.dbf+.prj as a set) or any real shapefile geometry/attribute parsing.
- Any wiring from an acquired/catalogued Dataset into the Hazard indicator computation or Prediction observation generation (both remain hardcoded to synthetic stub data).
- A distinct Variable Importance metric for MLR (standardized coefficients are shown instead, honestly labeled as the closest available substitute).

## 7. Are map visualizations actually generated, or only underlying analysis results?

**Only underlying analysis results are produced; the map shows real geospatial inputs (AOI, sample points), never analysis outputs.** Confirmed by direct inspection of `map-canvas.js`'s complete set of render calls (listed in Q2's table) and the two explicit in-app admissions quoted there. The Hazard Analysis, Prediction, and Validation tabs all compute and display real numeric/tabular results — none of those results are ever rendered spatially on the map.

## 8. Can the user visualize the uploaded AOI and analysis layers on an interactive map?

**AOI: VERIFIED IMPLEMENTED.** Draw, display, edit/replace (new version), version compare (ghost overlay), and sampling-point overlay all render on a real interactive Leaflet map with pan/zoom/basemap — verified in `scripts/wave3-geospatial-check.mjs`.

**Analysis layers: NOT IMPLEMENTED.** As established in Q7, no hazard/risk/prediction/validation result has any spatial representation to visualize — there is no layer to turn on.

## 9. Does the current frontend already expose all of these capabilities?

The frontend exposes **everything the backend actually computes**, honestly, including saying "not available" wherever the backend has a real gap (Inputs snapshot, Variable Importance, threshold/reason/version on Validation, dataset footprint, risk overlays). It does **not** expose: Reports (never built), Alerts (never built), any map layer beyond AOI/points, or any chart. It also does not expose the fact that Hazard/Prediction computations run on stub data anywhere in the end-user-facing copy — this is a backend implementation detail invisible from the UI, which is the single most important thing to disclose to the client verbally/in writing before delivery (see Q10).

## 10. What to tell the client today, without overstating

**Say:**
- "The full assessment workflow — AOI definition, sampling design, hazard-strategy computation (FIRAS/WRRAS), correlation and regression analysis, and validation with PASS/FAIL verdicts — is built, wired end-to-end, and verified against the real backend with automated tests today."
- "Dataset cataloguing and acquisition (including real Google Earth Engine, USGS, NASA, Copernicus, and local file upload) is implemented and enforces real format/CRS validation."
- "Every screen is honest about backend gaps — nothing in the UI fabricates data the API doesn't provide."

**Do not say / must caveat:**
- "The system analyzes your uploaded data" — **not accurate yet.** The hazard and prediction math currently runs against a fixed, built-in synthetic reference dataset, not the client's own uploaded files or acquired imagery — regardless of what's cataloged in Data Acquisition. This is a backend wiring gap (`StubIndicatorInputProvider`, `StubPredictionDataProvider`), not a frontend limitation, and closing it is real backend work, not a config flag.
- "The system produces risk maps / flood maps" — **not accurate.** No raster or vector analysis-result layer is ever rendered on the map; only the AOI boundary and sample points are.
- "The system produces charts" — **not accurate** in the conventional sense; only one CSS-colored table stands in for a heatmap.
- "The system generates reports" — **not accurate.** The backend can freeze a JSON snapshot of an assessment, but there is no PDF/document output and no frontend screen for it at all.
- "Shapefile import" — accurate only as "a single `.shp` file whose header is structurally checked and catalogued as an opaque blob"; it is **not** real GIS shapefile import (no multi-file set, no geometry/attribute/projection parsing, no map rendering of the uploaded shape).
