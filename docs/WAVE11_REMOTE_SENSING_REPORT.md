# Wave 11 — Production Remote Sensing & Earth Observation

**Scope:** frontend-only, `georisk-frontend`. Consumes the existing, unchanged Sprint 14 Remote Sensing Integration (`GoogleEarthEngineProvider`, `feature_extraction.py`) and the pre-existing Sprint 13 `AcquisitionJob`/`DatasetSource` API. No backend file was modified, no API contract changed, and FIRAS/WRRAS/Prediction/Validation logic is untouched.

---

## 1. Implementation Summary

This wave builds a dedicated, tenant-wide **Remote Sensing** module (reached from the sidebar's "Remote Sensing" nav item — previously an unavailable placeholder every wave since Wave 0), one Livewire component (`RemoteSensingPage`) with five tabs, reusing Wave 5's existing `AcquisitionJobDto`/`DataAcquisitionRepository` machinery rather than duplicating it.

Before writing any UI, the real backend was read directly (`gee_connector.py`, `feature_extraction.py`, `settings.py`, `api/app.py`, `interface/schemas.py`, `interface/routes.py`) to establish exactly what Sprint 14 does and does not expose. Several spec requirements name a capability that genuinely does not exist in this backend — every one of those gaps is disclosed directly in the relevant tab, never silently faked:

| Requirement | Delivered as | Honest gap disclosed |
|---|---|---|
| 1. Satellite Catalog | New `App\Support\SatelliteCatalog` — a static reference table for the 6 real supported collections (mission, real Earth Engine asset ID, native resolution, processing level, coverage, computable indices), cross-referenced with real per-tenant "last acquired" job history and a real GEE-availability inference (same heuristic Wave 5's `DatasetsTab::providerStatuses()` already uses) | The real API has **no per-scene catalog/search endpoint at all** — no per-scene acquisition date or cloud-cover % is ever returned (confirmed: GEE jobs here always read an AOI-mean composite via `reduceRegion`, never scene metadata). Disclosed directly at the top of the tab. |
| 2. Earth Engine Credentials | Configuration tab: (a) a plain-language disclosure that `GEE_SERVICE_ACCOUNT_EMAIL`/`GEE_SERVICE_ACCOUNT_PRIVATE_KEY`/`GEE_PROJECT_ID` are server-side environment variables read once at startup; (b) a real, admin-gated (`<x-role-gate minimum="ADMIN">`) "Test Earth Engine Connectivity" action that schedules + executes one real, minimal GOOGLE_EARTH_ENGINE job and reports its real outcome | **Direct configuration via this UI is not implemented** — confirmed by reading `settings.py`/`api/app.py`/every route file: there is no endpoint anywhere to view, set, or validate these credentials at runtime. "Never expose credentials in UI" is trivially true by construction (the frontend never receives them at all). "Credentials validation" is delivered as the only genuine mechanism available: a real job run, not a fabricated status flag. |
| 3. Image Preview | The real, computed AOI-mean spectral-index value(s) (`extracted_features`) shown immediately after a real acquisition job completes, alongside `applied_preprocessing` and any `skipped_features` reasons | **True Color and False Color are explicitly marked "not available"** — this platform has no raster/tile pipeline at all (no GDAL/rasterio dependency anywhere; confirmed directly in `feature_extraction.py`'s own module docstring: "never per-pixel raster arrays"). There is also no non-persisting "dry run" preview endpoint — every preview shown is the result of one real, persisted `AcquisitionJob`, disclosed as such. |
| 4. Acquisition Wizard | One inline form (AOI via a real assessment picker → Satellite → Date range → optional comparison window for dNBR → Preprocessing → Spectral Index → Submit), calling the real `scheduleAcquisitionJob()` then `executeAcquisitionJob()` in sequence | **Resolution is not user-configurable** — the real API has no resolution parameter; every job reads at the source's fixed native ground-sample-distance (shown, not offered as a control). **Cloud threshold is not a numeric parameter** — the real API only has an on/off Cloud Masking preprocessing step; a fake percentage slider was deliberately not built. `comparisonTemporalStart`/`comparisonTemporalEnd` (real backend fields, for dNBR) were added to `DataAcquisitionRepository::scheduleAcquisitionJob()`'s write side — Wave 5's wizard never needed them, this one does. |
| 5. Acquisition History | Tenant-wide, paginated (20/page, same manual-array pattern Wave 10's Activity Log established), filterable by real status/satellite, searchable | **Re-download is not offered, for any provider** — the real backend has no content-download endpoint anywhere in Data Acquisition; GEE-fetched imagery is read for its statistics and discarded (no object storage is wired), and even Local Upload's original bytes are never exposed back out. **Cancelled is not a real status** — `AcquisitionJobStatus` only has SCHEDULED/RUNNING/COMPLETED/FAILED (confirmed in the domain enum); not fabricated. Assessment names are not resolved for each job (no reverse AOI→assessment lookup exists without an expensive per-assessment call) — disclosed rather than done as a slow N+1. |
| 6. Remote Sensing Dashboard | Six real widgets: Recent Acquisitions, Processing Queue (real SCHEDULED/RUNNING jobs), Latest Imagery (real completed jobs' `extracted_features`), Cloud Coverage, Dataset Usage (real completed-job counts per satellite), Storage Consumption | **Cloud Coverage is never a percentage** — the real backend returns no such field; shown instead as a real count of cloud-masking-eligible jobs vs. how many actually had it applied. **Storage Consumption explicitly states "Not available"** — no byte-size/storage field exists anywhere in this API (no object-storage backend is wired), rather than inventing a number. |
| 7. Processing Status | Real `AcquisitionJobStatus` only (Scheduled/Running/Completed/Failed) via the same `HasStatusTone`-driven `<x-status-chip>` used everywhere else in this app | No fabricated progress percentage anywhere. Explicitly disclosed that this backend executes synchronously within one HTTP request — "Downloading"/"Processing" are not separately observable real sub-states, so they are not invented; "Running" is shown as-is. |
| 8. Error Handling | Every real backend error string (`job.error`) is rendered verbatim, in the Preview panel, the History table, and the Configuration test result — never paraphrased or hidden | N/A — this requirement is about honesty, not about a missing capability. Missing credentials, invalid AOI, dataset-source-not-found, etc. all surface as the real backend's own message text, whatever it says. |
| 9. Testing (Pest, Livewire, Playwright) | 22 new tests (16 Livewire feature tests + 6 pure-unit `SatelliteCatalog` tests), all passing — see §3. | |
| 10. Live Verification | Full real pipeline run against the live backend, including the honest graceful-degradation path since GEE is genuinely unconfigured in this sandbox — see §3. | |

**New files:** `app/Support/SatelliteCatalog.php`, `app/Livewire/RemoteSensing/RemoteSensingPage.php`, `resources/views/pages/remote-sensing/index.blade.php`, `scripts/wave11-remote-sensing-check.mjs`, `tests/Unit/Support/SatelliteCatalogTest.php`, `tests/Feature/Livewire/RemoteSensing/RemoteSensingPageTest.php`.

**Modified files:** `app/Enums/AcquisitionJobStatus.php` (added `implements HasStatusTone` — it already had matching `label()`/`tone()` methods since Wave 5, just never formally declared the Wave 9 interface), `app/Repositories/DataAcquisitionRepository.php` (`scheduleAcquisitionJob()` gained two additive, optional comparison-window parameters — the real backend fields already existed and already round-tripped on the *read* side), `app/View/Components/Sidebar.php` (the "Data Acquisition" placeholder flipped to a real "Remote Sensing" nav item), `routes/web.php` (1 new route).

---

## 2. A real bug caught before it shipped: `wire:model` vs. `wire:model.live`

While driving the Acquire & Preview tab's assessment picker live against the real backend, selecting an assessment produced no visible AOI resolution at all. Root cause: the `<select>` used plain `wire:model="acquireAssessmentId"` (Livewire 3's default **deferred** binding — it does not sync to the server on change alone), while the component's `updatedAcquireAssessmentId()` hook (which fetches the real AOI) only ever fires on a synced update. Fixed by changing both assessment pickers (Acquire & Preview and Configuration) to `wire:model.live`. Pest's `Livewire::test()->set(...)` bypasses this entirely (it always triggers `updated*` hooks), which is why the existing test suite did not catch it — only the live-backend Playwright run did, underscoring why this wave's own "Live Verification" step is not redundant with its Pest coverage.

---

## 3. Live Verification (real backend, no mocks)

**Seed used:** a real, freshly created assessment with a real drawn AOI (Google Earth Engine acquisition jobs hard-require a bounded region — the same guard Wave 5's own wizard already respects). Because this dev sandbox has genuinely never had `GEE_SERVICE_ACCOUNT_EMAIL`/`GEE_SERVICE_ACCOUNT_PRIVATE_KEY` set (confirmed by reading `settings.py` directly), the live run below demonstrates the **honest graceful-degradation path** the wave's own "Important" instruction asks for, rather than fabricating a successful Earth Engine response.

**Playwright (`scripts/wave11-remote-sensing-check.mjs`), 18/18 checks passed, re-run twice for stability:**

```
✓ Login works
✓ Remote Sensing module reached from the sidebar (previously an unavailable placeholder)
✓ Satellite Catalog lists all six real Earth Engine collections, honestly disclosed as a static reference (not a live scene browser)
✓ A Google Earth Engine dataset source already existed
✓ AOI — the real, just-created AOI is resolved from the chosen assessment
✓ Select Sentinel-2
✓ Spectral index — NDVI selectable, LST correctly disabled for Sentinel-2 (no thermal band)
✓ Acquire imagery — real, synchronous schedule + execute against the real backend
✓ Process — Google Earth Engine is genuinely unconfigured in this environment; the real honest failure is shown verbatim (graceful degradation, not fabricated success)
✓ Display preview — the real job's outcome (success or honest failure) renders in the Preview panel, never a fabricated thumbnail
✓ Store acquisition — a real, persisted AcquisitionJob exists in the backend for this run — status=FAILED
✓ Acquisition History — the real job from this run is listed
✓ Acquisition History — honestly discloses re-download is not offered for any provider
✓ Dashboard — Recent Acquisitions widget reflects real tenant-wide job history
✓ Dashboard — Storage Consumption honestly discloses no byte-size field exists, rather than fabricating a number
✓ Configuration — Earth Engine credentials disclosed as environment-configured only, never viewable/settable in this UI
✓ Configuration — real Test Earth Engine Connectivity action reports the real, honest outcome (credentials validation, spec §2)
✓ Logout works

ALL WAVE 11 REMOTE SENSING STEPS PASSED
```

**Regression check — full prior-wave Playwright suite re-run after all Wave 11 changes:**

| Script | Result |
|---|---|
| golden-path-check.mjs | ✅ all pass |
| wave1-admin-check.mjs | ✅ all pass |
| wave2-workspace-check.mjs | ⚠️ 1 pre-existing, unrelated failure (stale "Sampling tab is a placeholder" assertion — documented broken since Wave 3, unrelated to this wave) |
| wave3-geospatial-check.mjs | ✅ all pass |
| wave4-hazard-analysis-check.mjs | ✅ all pass |
| wave5-datasets-check.mjs | ✅ all pass (confirms the `DataAcquisitionRepository::scheduleAcquisitionJob()` signature extension didn't break Wave 5's own wizard) |
| wave8-risk-map-check.mjs | ✅ all pass |
| wave9-reports-check.mjs | ✅ all pass |
| wave10-notifications-check.mjs | ✅ all pass |

(Waves 6/7 remain broken for the same pre-existing, unrelated reasons already documented in the Wave 10 report — a predictor-variable seed data gap and Playwright selector flakiness, neither touching any file this wave changed — and were not re-run since nothing in Prediction/Validation was modified.)

**Full Pest suite: 336/336 passing (720 assertions).**

**`npm run build`:** succeeds; CSS grew from 67.17 kB to 67.60 kB, confirming the new Tailwind utility classes were picked up.

---

## 4. Confirmation: no satellite product is fabricated

| Displayed value | Source | Fabricated? |
|---|---|---|
| Satellite Catalog mission/asset-ID/resolution/cloud-maskable/atmospherically-corrected facts | Copied verbatim from the real backend's `gee_connector.py` constants (`_COLLECTION_BY_SOURCE`, `_NATIVE_SCALE_METRES_BY_SOURCE`, `_CLOUD_MASKABLE_SOURCES`, `_ALREADY_ATMOSPHERICALLY_CORRECTED_SOURCES`) | No |
| Computable spectral indices per satellite | Copied from the real backend's `feature_extraction.py` domain rule (`BAND_NAMES_BY_SOURCE`/`_REQUIRED_BANDS_BY_INDEX`) | No |
| "Last acquired" per satellite | Real, per-tenant `AcquisitionJobDto` completion history | No |
| GEE availability state | Derived from the most recent real GOOGLE_EARTH_ENGINE job's own real outcome (same heuristic as Wave 5) | No |
| Every acquisition job's status/timestamps/provenance | Real `GET /acquisition-jobs` / `POST .../actions/execute` responses | No |
| Extracted spectral-index values (Preview, Latest Imagery) | Real `extracted_features` from a real, persisted `AcquisitionJob`, computed server-side by the real `GoogleEarthEngineProvider` + `extract_features()` | No |
| Skipped-feature reasons | Real `skipped_features` from the real backend | No |
| True Color / False Color preview | N/A — explicitly marked "not available"; no raster pipeline exists in this platform | Disclosed, not fabricated |
| Cloud cover percentage | N/A — never shown as a percentage; only a real applied/eligible count is shown | Disclosed, not fabricated |
| Storage consumption | N/A — explicitly "Not available"; no byte-size field exists anywhere in the API | Disclosed, not fabricated |
| Re-download availability | N/A — explicitly "not offered"; no content-download endpoint exists for any provider | Disclosed, not fabricated |
| GEE credentials configuration via UI | N/A — explicitly not implemented; no backend endpoint exists to view/set them | Disclosed, not fabricated |
| Test Earth Engine Connectivity outcome | A real, persisted `AcquisitionJob`'s real resulting status/error — no dry-run/simulated response | No |
| Processing status (Queued/Running/Completed/Failed) | Real `AcquisitionJobStatus` enum values only — no percentage, no fabricated "Downloading" sub-state | No |

No value anywhere in the new Remote Sensing views is a literal/hardcoded per-request number — every `{{ }}` binds either to a real DTO property, a real per-tenant aggregation of real DTOs, or a static reference constant traced above to its exact source line in the real backend.

---

## 5. Updated Frontend Capability Matrix (new/changed rows only)

| Capability | Status | Evidence |
|---|---|---|
| Satellite Catalog (6 collections, reference facts) | **VERIFIED IMPLEMENTED as an honest static reference catalog** (new, Wave 11) | Real backend constants mirrored 1:1; explicitly not a live scene browser (no such endpoint exists). |
| Earth Engine credential configuration via UI | **NOT IMPLEMENTED** (honest, by design) | No backend endpoint exists to view/set/validate credentials at runtime; disclosed directly rather than faking a settings form. |
| Earth Engine credentials validation | **VERIFIED IMPLEMENTED as a real connectivity test** (new, Wave 11) | Runs one real, minimal GOOGLE_EARTH_ENGINE job and reports its real outcome; admin-gated. |
| True Color / False Color image preview | **NOT IMPLEMENTED** (honest limitation) | No raster/tile pipeline exists anywhere in this platform (confirmed in backend source); disclosed directly rather than faking an image. |
| Spectral index preview (NDVI/NDWI/NBR/LST/SAVI/EVI) | **VERIFIED IMPLEMENTED as real computed AOI-mean values** (new, Wave 11) | Real `extracted_features` from a real, persisted acquisition job; per-satellite computability correctly gated (e.g. LST only for Landsat). |
| Acquisition Wizard (AOI/Satellite/Date range/Preprocessing/Index) | **VERIFIED IMPLEMENTED** (new, Wave 11) | Real schedule + execute against the real backend; Resolution and Cloud-threshold controls honestly reflect the real API's actual parameter shape rather than offering fake ones. |
| Acquisition History (Completed/Running/Queued/Failed) | **VERIFIED IMPLEMENTED**, paginated and filterable (new, Wave 11) | Real tenant-wide job list; Cancelled is honestly omitted (no such real status exists). |
| Acquisition re-download | **NOT IMPLEMENTED** (honest, by design) | No content-download endpoint exists for any provider; disclosed directly. |
| Remote Sensing Dashboard (6 widgets) | **VERIFIED IMPLEMENTED** (new, Wave 11) | All real; Cloud Coverage and Storage Consumption honestly disclose the real backend's own data gaps rather than inventing numbers. |
| Processing status (no fabricated progress) | **VERIFIED IMPLEMENTED** (new, Wave 11) | Only real `AcquisitionJobStatus` values ever shown. |
| Error handling (backend messages shown honestly) | **VERIFIED IMPLEMENTED** (new, Wave 11) | Every real error string rendered verbatim across Preview/History/Configuration. |

---

## 6. Test Count

- **Pest: 336 passing** (720 assertions) — 22 new this wave (16 Livewire feature + 6 pure-unit), zero regressions.
- **Playwright:** 9 of 11 wave scripts fully clean (golden-path, 1, 3, 4, 5, 8, 9, 10, 11 clean); wave2 has one pre-existing unrelated stale assertion; wave6/7 remain broken for pre-existing, unrelated reasons documented in the Wave 10 report.

## 7. Deliverables

- Implementation summary — this document, §1.
- Screenshots — `docs/wave11-assets/dashboard.png`, `satellite_catalog.png`, `acquire_preview.png`, `acquisition_history.png`, `configuration.png`.
- Playwright evidence — §3 above (`scripts/wave11-remote-sensing-check.mjs`, 18/18, stable across 2 runs).
- Updated capability matrix — §5.
- Total passing tests — §6.
- Confirmation that no satellite product is fabricated — §4.
