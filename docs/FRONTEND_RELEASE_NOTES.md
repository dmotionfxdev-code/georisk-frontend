# NOVA GeoRisk Frontend — Release Notes

**Release:** Release Candidate 1 (RC1)
**Build timestamp (UTC):** 2026-07-09T14:55:18Z
**Application:** `georisk-frontend` — Laravel 12 + Livewire 3 + Tailwind CSS 4 + Alpine.js + Leaflet
**Backend compatibility:** `georisk-platform` FastAPI backend, API version `/api/v1`

---

## 1. Implemented Waves (0–7)

Every wave below was built against the **real, running FastAPI backend** — no mocked endpoints, no fabricated data shapes. Each wave's acceptance path was verified with a live-backend Playwright script (`scripts/wave*-*.mjs`, excluded from this deployment package — see the QA report for results) in addition to the Pest test suite.

| Wave | Name | Summary |
|---|---|---|
| 0 | Foundation | Project structure, layout/theme system (light/dark), API SDK layer (`ApiClient`), custom `georisk` auth guard backed by an encrypted-session `TokenStore` (JWT never touches localStorage), Assessment list/detail proof-of-concept, `MapCanvas` Leaflet spike (draw/export/display a GeoJSON AOI behind a `wire:ignore` boundary). |
| 1 | Shared Component Library | Reusable Livewire/Blade primitives: `DataTable` (cursor-paginated), `StatCard`, `TrendCard`, `EmptyState`, `LoadingState`, `RoleGate`, `PermissionGate`, `ConfirmDialog`, `ToastNotification`, `Drawer`, `Modal` — plus admin tooling (`UserRosterPage`, `WorkflowTemplatePage`). |
| 2 | Assessment Workspace | Assessment list with real server-side filters, a 4-step Create Wizard, and the tabbed Assessment Workspace shell (`Overview`/`AOI`/`Workflow` real; other tabs activated in later waves), including the real Workflow Timeline. |
| 3 | Geospatial Module | AOI version history + version comparison, AOI create/edit/replace via the existing map (a "replace" is simply drawing again — every version is immutable and versioned, never deleted), and Sampling Campaigns (Stratified/Simple Random, real sample-point generation and map visualization). |
| 4 | Hazard Analysis Module | **One single generic screen** renders either FIRAS (Flood) or WRRAS (Wildfire) hazard-strategy results — never a separate page per system — driven entirely by the real `StageResult` API: Hazard/Exposure/Vulnerability/Risk/Resilience stage cards, dynamically-grouped indicators (no hardcoded indicator names), Workflow Progress, Risk Summary, and a Stage Detail drawer. |
| 5 | Dataset & Data Acquisition Module | Dataset Catalog with real server-side filters + client-side search, Acquisition Jobs queue (Scheduled/Running/Completed/Failed) with a real "Launch acquisition" action, a 5-step Schedule Acquisition wizard supporting Google Earth Engine / Local Upload (real file upload) / USGS / NASA / Copernicus, Provider Status (derived from real job history), and Assessment ↔ AOI-linked dataset integration. |
| 6 | Prediction & Model Analysis | Predictor Variable selection → confirmation, Correlation Analysis (Pearson/Spearman/Kendall) with a real correlation matrix and Cohen-threshold strength/direction/interpretation, Multiple Linear Regression (formula, coefficients, R²/Adjusted R²/RMSE/MAE), Prediction History, and a Result Details drawer. |
| 7 | Validation Module | Classification validation (confusion matrix, accuracy/precision/recall/F1) and Regression validation — the latter a genuine integration that validates a real, completed Wave 6 Multiple Linear Regression run's own fit statistics — real PASS/FAIL verdicts, cursor-paginated Validation History, and a Result Details drawer. |

**Explicitly out of scope for this release:** Reporting and Alerts/Notifications modules (not yet implemented in the frontend).

---

## 2. New Features (this release)

- Full tabbed Assessment Workspace covering Overview, AOI, Sampling, Datasets, Workflow, Hazard Analysis, Prediction, and Validation.
- Real-time-feeling, lazily-loaded tab data (`wire:init="load"`) so opening the Workspace never blocks on every tab's own API calls.
- Consistent shared UI primitives (drawers, toasts, permission/role gates, empty/loading states) across every module.
- Real file upload support (Local Upload acquisition provider) via Livewire's native temporary-upload pipeline.
- Client-side-derived, non-fabricated presentational helpers where the API is silent on interpretation (e.g. correlation strength/direction, generic MLR formula string) — always computed from real API values, never invented data.
- Honest "not available" messaging wherever the real API does not expose a requested field (documented per-module in Known Limitations below), instead of fabricating placeholder data.

## 3. Fixed Bugs

- **Duplicate AOI save on every draw** (Wave 4 regression fix): a Livewire client-dispatch/event-name collision caused every AOI polygon draw to silently persist two versions instead of one. Fixed by renaming the internal JS→PHP bridge event so it can never collide with a public Livewire domain event.
- **Stale Sampling-tab AOI reference** (Wave 3 fix): the Sampling tab could remain unaware of an AOI drawn after the tab was first mounted; fixed by marking the relevant properties `#[Reactive]`.
- Assorted Playwright script selector hardening: several multi-tab pages keep every tab's Livewire components mounted simultaneously (only their data fetch is lazy), so element selectors were made `:visible`-scoped rather than positional, preventing false matches against another tab's hidden markup.

## 4. Known Limitations

These are real, confirmed gaps in the current `georisk-platform` API — the frontend states them honestly in the UI rather than fabricating data to fill them:

- **Hazard Analysis:** the API does not expose a stage's raw computation inputs/snapshot — only its resulting indicators.
- **Data Acquisition:** there is no Cancel or Retry endpoint for acquisition jobs (only `execute` on a still-SCHEDULED job); "Retry" re-opens the schedule wizard pre-filled from a failed job instead. There is no dataset free-text search endpoint (search is client-side). There is no provider-health endpoint; Provider Status is derived from each provider's most recent real job. A catalogued Dataset carries no geometry/footprint field.
- **Prediction:** there is no list-all endpoint for Variable Selections (only create/get/confirm), no literal "Formula" field (composed generically from real coefficients), and no Variable Importance metric.
- **Validation:** the declared threshold value(s), the specific failure reason, and a validation "version" number are not exposed by the API — only the final PASS/FAIL verdict and underlying metrics are. Classification validation currently always resolves against the backend's own fixed reference dataset (no live StageResult ground-truth resolver exists yet upstream); Regression validation is the one with a genuine live integration.
- **Not implemented in this release:** Reporting, Alerts/Notifications.

## 5. API Version Compatibility

- Requires `georisk-platform` FastAPI backend exposing `/api/v1/*` routes as implemented through backend Sprints 0–14 (Identity, Assessment, Workflow Engine, Geospatial, Analysis/Hazard Strategies, Data Acquisition, Prediction, Validation).
- Configured via `GEORISK_API_BASE_URL` (see `.env.example`); no other backend version is supported by this build.
- No database migrations are owned by this frontend — all durable state lives behind the FastAPI backend.

## 6. Build Timestamp

`2026-07-09T14:55:18Z` (UTC)
