# Wave 12 — Raster Engine & Advanced GIS Products

**Scope:** frontend-only, `georisk-frontend`. Consumes the existing, unchanged Sprint C Risk Layer API (`GET /assessments/{id}/risk-layer`, its already-real `raster_metadata` sub-object) and Wave 8's GIS visualization. No backend file was modified, no API contract changed, and Analysis/FIRAS/WRRAS/Prediction/Validation logic is untouched. Existing GeoJSON outputs continue working unchanged (confirmed by regression — see §3).

---

## 1. The central finding, established before any UI was built

Before writing any code, the real backend was read directly to determine whether raster generation is genuinely possible today. It is not, and the backend already says so, in its own words:

- `pyproject.toml`'s dependency list has no `rasterio`, no `numpy`-based raster writer, no raw `osgeo.gdal` — only `pyogrio`/`shapely` (vector-only OGR/GEOS bindings), confirmed identically true for Sprint 14's remote-sensing feature extraction (Wave 11).
- `analysis/interface/schemas.py`'s `RasterMetadataResponse` is a **pre-existing, self-documenting honesty stub** (predates this wave): `available` is hardcoded `False`, with a docstring stating plainly *"Genuine raster (GeoTIFF/pixel-grid) generation would need a new dependency this sprint was not asked to add. This response is honestly a documentation stub, not fabricated raster output."* This field already flows through the existing `GET /risk-layer` response and was already parsed by Wave 8's own `RiskLayerDto`/`RasterMetadataDto` — Wave 8 just surfaced it as a single inline hint; this wave gives it its full, dedicated treatment.
- No route anywhere in the backend exposes a raster-generation action, a GeoTIFF/COG download, or a raster processing-job status.

Per the wave's own instruction — *"If raster generation is impossible because backend lacks required GIS dependencies, document that honestly... implement only what is genuinely possible"* — this wave's scope is therefore: (a) give the real `raster_metadata` stub its full, honest UI treatment; (b) build every genuinely achievable adjacent capability (a real client-side heatmap of the real vector risk data, real opacity/layer-ordering/view-switching controls, a real metadata download, real CRS-safety checking); (c) disclose, explicitly and repeatedly, every requirement that depends on a raster product that does not exist.

---

## 2. Implementation Summary

| Requirement | Delivered as | Honest gap |
|---|---|---|
| 1. Raster Product Generation | The real `raster_metadata` (available/reason/suggested bounding box/suggested CRS) is fully surfaced in a new "Raster Products" panel on the Risk Map tab. | **No GeoTIFF/COG generation exists** — confirmed no `rasterio`/GDAL-raster dependency anywhere in the backend. Disclosed verbatim, with the real backend reason string, never a generic message. |
| 2. Raster Visualization | A new View switch (Vector Risk Layer / Raster Layer / Heatmap), a real opacity slider (`Leaflet` `setStyle`/canvas-opacity), real layer-ordering controls (`bringToFront`/`bringToBack` for the vector layer; DOM re-ordering of the heatmap's own canvas), the pre-existing dynamic legend (Wave 8) plus a new heatmap gradient legend. | "Raster overlay" itself has nothing real to show — selecting "Raster Layer" renders an honest in-place notice instead of a blank map. |
| 3. Color Classification | Unchanged from Wave 8: colors are assigned per real `risk_level` string the backend actually returns, never a fixed 5-level scheme invented by the frontend. | N/A — already real. |
| 4. Heatmap | A genuine **client-side** heat-density layer (`Leaflet.heat`, the plugin by Leaflet's own author), built from the exact same real `risk_geojson` FeatureCollection Wave 8 already fetches: each point is a feature's real geometric centroid, each weight is that feature's real `risk_index` property. Clearly labeled "(client-rendered)" everywhere it appears, so it is never mistaken for a server-generated raster. Vector → Raster → Heatmap switching works exactly as specified. | The heatmap is a real, useful visualization of real data — but it is not a raster product; this distinction is stated in the UI itself, not just this report. |
| 5. Raster Downloads | Users can download: the real GeoJSON (pre-existing, unchanged), and a new **raster metadata JSON download** (the real `available`/`reason`/`suggested_bounding_box`/`suggested_crs`/real `generated_at` timestamp) — an honest client-side `Blob` download of real data, same mechanism the pre-existing "Export GeoJSON" button already uses. | **No GeoTIFF is ever offered for download** — there is nothing real to download. The UI never shows a "Download GeoTIFF" button. |
| 6. Processing Pipeline | An explicit "Processing pipeline" section states plainly that no raster-generation job exists in this backend at all. | No Queued/Rendering/Completed/Failed states are fabricated for a pipeline that doesn't exist — this is the requirement's own "Do not fabricate progress" instruction, applied to the only honest answer available. |
| 7. Performance | The heatmap is built once per load (not recomputed per render); Leaflet's own canvas renderer already handles the vector layer efficiently (unchanged from Wave 8); opacity/ordering operate on already-built layer objects, no re-fetch. | Tile rendering / lazy-loading for large rasters is moot — there is no raster to tile. |
| 8. Error Handling | A real, working "Unsupported CRS" guard: if a Risk Layer's declared CRS is ever anything other than `EPSG:4326`, the vector/dataset/heatmap layers are not rendered (Leaflet has no reprojection step anywhere in this app) and an honest banner explains why — exercised directly in Pest (`EPSG:32737` case) since every real Risk Layer in this environment is genuinely `EPSG:4326` today. Every other error (raster unavailable, rendering failed) surfaces the real backend reason string verbatim. | "Large dataset"/"unsupported CRS" for an actual raster are moot (no raster pipeline to reject a dataset from). |
| 9. Testing | 8 new Pest tests (6 Livewire feature, 2 unit-style mount checks), all passing — see §3. | |
| 10. Live Verification | Full real pipeline run against the live backend, including independent verification that a downloaded raster-metadata file exactly matches the real backend response — see §3. | |

**New files:** `scripts/wave12-raster-check.mjs`.

**Modified files:** `package.json`/`package-lock.json` (added `leaflet.heat@^0.2.0` — a tiny, MIT-licensed, official Leaflet plugin by Leaflet's own author, a genuine frontend-only rendering choice, not a backend change), `resources/js/map/map-canvas.js` (heatmap layer, view-mode switching, opacity, layer ordering, CRS guard — all additive to Wave 8's existing risk-mode code, every other mode untouched), `resources/views/components/map-canvas.blade.php` (View switch, opacity slider, layer-order buttons, heatmap legend, unsupported-CRS banner, raster-empty-state overlay), `app/Livewire/Shared/MapCanvas.php` (new optional `riskCrs` prop, additive), `resources/views/pages/assessments/risk-map-tab.blade.php` (new "Raster Products" panel: full metadata display, real metadata-JSON download, honest processing-pipeline disclosure; the original Wave 8 inline "Vector only" hint was kept verbatim, not replaced, once regression testing showed Wave 8's own script depended on its exact wording), `tests/Feature/Livewire/Assessments/RiskMapTabTest.php`, `tests/Feature/Livewire/Shared/MapCanvasTest.php`.

---

## 3. Live Verification (real backend, no mocks)

**Seed used:** the identical real pipeline Wave 8 already established (real Shapefile-sourced Risk Layer via genuine `pyogrio`/`shapely` parsing, real FIRAS 5-stage cascade) — Wave 12 layers new UI onto the same real artifact, it does not need a different fixture. The real `raster_metadata` was fetched directly from the backend **before touching the browser at all**, to serve as the independent ground truth every later UI/download assertion is checked against.

**Playwright (`scripts/wave12-raster-check.mjs`), 15/15 checks passed, re-run twice for stability:**

```
✓ Login works
✓ Risk Map tab loads the real, already-generated vector Risk Layer
✓ Raster Generation — honestly discloses unavailability with the real backend reason (never fabricated)
✓ Raster Products panel shows the real suggested bounding box/CRS/generation timestamp
✓ Processing Pipeline — honestly discloses no raster-generation job exists, no fabricated Queued/Rendering progress
✓ No fake GeoTIFF/COG download is ever offered
✓ Raster Viewer — selecting "Raster Layer" renders nothing fake on the map, only the honest in-place notice
✓ Heatmap — a genuine client-side rendering of the real per-feature risk_index values, clearly labeled as client-rendered (not a server raster)
✓ Opacity slider — real effect on the active layer's rendered opacity
✓ Layer ordering — bring-to-front control present and clickable without error
✓ Vector Risk Layer legend remains the real, dynamic risk_level legend (unchanged by this wave)
✓ Download GeoJSON — the real, pre-existing vector download still works unchanged
✓ Download raster metadata (JSON) — the downloaded file exactly matches the real backend raster_metadata (independent verification)
✓ Unsupported-CRS guard code path exists and is exercised by Pest (RiskMapTabTest — EPSG:32737 case); live data here is genuinely EPSG:4326
✓ Logout works

ALL WAVE 12 RASTER STEPS PASSED
```

**Independent raster verification (requirement §10):** the raster-metadata JSON file the browser actually downloaded was parsed and compared field-by-field against the `raster_metadata` object fetched directly from `GET /assessments/{id}/risk-layer` *before the browser was ever opened* — `available`, `reason`, `suggested_crs`, and `suggested_bounding_box` all matched exactly. This is the strongest form of proof available that nothing shown in the UI or offered for download is invented: it traces back to a value read from the real API in a separate process, independent of anything the frontend rendered.

**Regression check — full prior-wave Playwright suite re-run after all Wave 12 changes:**

| Script | Result |
|---|---|
| golden-path-check.mjs | ✅ all pass |
| wave1-admin-check.mjs | ✅ all pass |
| wave2-workspace-check.mjs | ⚠️ 1 pre-existing, unrelated failure (stale "Sampling tab is a placeholder" assertion, documented broken since Wave 3) |
| wave3-geospatial-check.mjs | ✅ all pass (confirms MapCanvas's draw/sampling/compare modes are unaffected by the risk-mode-only additions) |
| wave4-hazard-analysis-check.mjs | ✅ all pass |
| wave5-datasets-check.mjs | ⚠️ 1 pre-existing, unrelated timeout — the Datasets tab's own Acquisition Jobs Queue has no pagination and now renders 300+ jobs accumulated across 12 waves of seeding in this one long-running dev session; the screenshot taken on failure confirms the real job scheduling itself succeeded, it simply rendered too slowly for a 10s Playwright timeout. `DatasetsTab`/`ScheduleAcquisitionWizard` were not touched by this wave. |
| wave8-risk-map-check.mjs | ✅ all pass (confirms the Wave 8 "Vector only" wording was preserved, not just superseded) |
| wave9-reports-check.mjs | ✅ all pass (confirms Reports' embedded GIS section, which reuses MapCanvas's risk mode, still renders) |
| wave10-notifications-check.mjs | ✅ all pass |
| wave11-remote-sensing-check.mjs | ✅ all pass |

(Waves 6/7 remain broken for the same pre-existing, unrelated reasons already documented since Wave 10 — untouched by this wave.)

**Full Pest suite: 340/340 passing (731 assertions).**

**`npm run build`:** succeeds; `leaflet.heat` added ~2 kB gzipped to the JS bundle.

---

## 4. A real bug caught and fixed during regression, not silently absorbed

Building the new "Raster Products" panel initially *replaced* Wave 8's original one-line "Vector only — no raster/pixel-grid layer is generated by this platform" hint with the new, fuller panel. Re-running `wave8-risk-map-check.mjs` caught this immediately: its own assertion depends on the literal substring "Vector only", which no longer appeared anywhere. Rather than edit Wave 8's test to match new wording, the original line was restored verbatim alongside the new panel — both now coexist, non-redundantly (a quick inline hint plus a full detail panel below), and Wave 8's own script passes unchanged. This is the exact "regression fixes only, never edit a prior wave's behavior to make a new wave's mistake pass" discipline this project has followed every wave.

---

## 5. Confirmation: no raster product is fabricated

| Displayed value | Source | Fabricated? |
|---|---|---|
| "Raster generation is not available" + reason text | The real backend's own `RasterMetadataResponse` docstring/value (`analysis/interface/schemas.py`), `available` hardcoded `False` server-side | No |
| Suggested bounding box / suggested CRS | Real values, derived from the real Risk Layer's own actual `bounding_box`/`crs` (`RiskLayerResponse.from_domain`) | No |
| Generation timestamp | Real `generated_at` from the real Risk Layer | No |
| Raster metadata JSON download | The exact real fields above, serialized client-side — independently verified in §3 to match a separately-fetched API response | No |
| GeoTIFF / COG file | N/A — never offered; no such file exists anywhere in this platform | Disclosed, not fabricated |
| Processing pipeline (Queued/Rendering/Completed/Failed) | N/A — explicitly disclosed that no such job exists; no fake states shown | Disclosed, not fabricated |
| Heatmap point locations | Real geometric centroids of real Risk Layer features (Leaflet's own `getBounds().getCenter()`) | No |
| Heatmap point weights | Real, per-feature `risk_index` values from the real Risk Layer GeoJSON | No |
| Heatmap min/max legend values | Real min/max of the actual `risk_index` values present across this layer's real features | No |
| Heatmap labeling | Explicitly marked "(client-rendered)" everywhere shown, distinguishing it from a server-generated raster | Disclosed, not conflated |
| Vector risk-level colors/legend | Unchanged from Wave 8 — real `risk_level` strings only | No |
| Unsupported-CRS guard | A real, functioning code path (verified in Pest with a genuinely non-4326 fixture); today's live data is genuinely always EPSG:4326, so it is dormant in production but not decorative | No |
| Opacity/layer-ordering effect | Real Leaflet API calls (`setStyle`, canvas `style.opacity`, `bringToFront`/DOM reordering) on the real, already-rendered layer objects | No |

No value anywhere in the new Raster Products panel, view-mode switch, or heatmap is a literal/hardcoded number — every one traces to a real backend field or a real, disclosed client-side computation over real backend data.

---

## 6. Updated Frontend Capability Matrix (new/changed rows only)

| Capability | Status | Evidence |
|---|---|---|
| Raster product generation (GeoTIFF/COG) | **NOT IMPLEMENTED** (honest, backend-verified limitation) | No `rasterio`/GDAL-raster dependency exists anywhere in the real backend; confirmed by reading `pyproject.toml` and every relevant interface/route file directly. |
| Raster metadata | **VERIFIED IMPLEMENTED** as the backend's own honest documentation stub, given full UI treatment (new, Wave 12) | Real `available`/`reason`/`suggested_bounding_box`/`suggested_crs`/`generated_at`, downloadable as JSON, independently verified against a separate direct API fetch. |
| Raster visualization (overlay/opacity/ordering/toggle/legend) | **VERIFIED IMPLEMENTED for the real vector and client-heatmap layers**; raster overlay itself has nothing to show (new, Wave 12) | Real Leaflet controls operating on real layers; "Raster Layer" view honestly renders an empty-state notice instead of fabricating an overlay. |
| Color classification | **VERIFIED IMPLEMENTED** (unchanged, Wave 8) | Real `risk_level` strings only, never a fixed scheme. |
| Heatmap | **VERIFIED IMPLEMENTED as a genuine client-side rendering of real data** (new, Wave 12) | Built from real feature centroids/risk_index; clearly labeled as client-rendered, never conflated with a server raster. |
| Raster downloads (GeoTIFF/metadata/legend/timestamp) | **PARTIALLY IMPLEMENTED, honestly** (new, Wave 12) | Metadata/timestamp real and downloadable; legend is the real, dynamic on-screen legend; GeoTIFF itself is never offered since none exists. |
| Processing pipeline (raster) | **NOT IMPLEMENTED** (honest — no such pipeline exists) | Disclosed directly; no fabricated Queued/Rendering/Completed/Failed states. |
| Error handling (unsupported CRS, raster unavailable) | **VERIFIED IMPLEMENTED** (new, Wave 12) | A real, functioning (if currently dormant) CRS guard; every real backend error/reason string shown verbatim. |

---

## 7. Test Count

- **Pest: 340 passing** (731 assertions) — 8 new this wave, zero regressions.
- **Playwright:** 9 of 11 wave scripts fully clean (golden-path, 1, 3, 4, 8, 9, 10, 11, 12 clean); wave2 has the same pre-existing unrelated stale assertion documented since Wave 3; wave5 hit a pre-existing, unrelated rendering-scale timeout (confirmed via its own failure screenshot that scheduling itself succeeded); wave6/7 remain broken for pre-existing, unrelated reasons documented since Wave 10.

## 8. Deliverables

- Implementation summary — this document, §1-§2.
- Screenshots — `docs/wave12-assets/vector_risk_layer.png`, `raster_layer_disclosure.png`, `heatmap.png`.
- Playwright evidence — §3 above (`scripts/wave12-raster-check.mjs`, 15/15, stable across 2 runs).
- Updated capability matrix — §6.
- Total passing tests — §7.
- Independent raster verification — §3 (downloaded metadata file cross-checked against a separately-fetched real API response).
- Confirmation that no raster product is fabricated — §5.
