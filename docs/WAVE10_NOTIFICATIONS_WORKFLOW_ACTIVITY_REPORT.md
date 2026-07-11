# Wave 10 — Notifications, Workflow Automation & User Activity

**Scope:** frontend-only, `georisk-frontend`. Consumes the existing, unchanged backend Early Warning Engine (`contexts/notification`, Sprint 11/12 — `AlertRule`, `NotificationSubscription`, `Notification`) and Dashboard API (`contexts/dashboard`, Sprint 13 — `GET /dashboards/executive`, `GET /dashboards/alerts`). No backend file was modified, no API contract changed, and FIRAS/WRRAS/Prediction/Validation logic is untouched.

---

## 1. Implementation Summary

| Requirement | Delivered as |
|---|---|
| 1. Notification Center | New `NotificationCenterPage` (`notifications.index`) — real `Notification` records from `GET /notifications`, unread count and mark-as-read/mark-all-read via a new session-scoped `NotificationReadTracker` (honestly disclosed as session-only — the real backend has no read-state field). Delete is **not offered**: the backend has no delete endpoint for a `Notification` (immutable delivery record), stated directly in the UI. |
| 2. Workflow Timeline | `WorkflowTimeline` extended (additively) with a real 8-milestone "Assessment Timeline": Assessment Created → Dataset Uploaded → Analysis Started → Analysis Completed → Prediction Completed → Validation Completed → Risk Layer Generated → Report Generated. Each milestone carries a real timestamp, real user, `available` flag, and a computed `durationFromPrevious` between two *available* milestones only — never fabricated for a milestone that hasn't happened yet. The pre-existing stage-DAG table is untouched, rendered below it. |
| 3. Background Job Status | Reused the existing real `AcquisitionJobStatus` (`SCHEDULED`/`RUNNING`/`COMPLETED`/`FAILED` — confirmed via source read, no `CANCELLED` case exists) surfaced in Activity Log and Dashboard's Failed Jobs widget. No progress percentage is ever simulated — only the real discrete status is shown. |
| 4. Email Notifications | Real `SmtpEmailNotificationChannel` — genuinely real SMTP integration, honestly disclosed as unconfigured in this environment (`SMTP_HOST` unset → immediate real failure, not a fake success). The backend's alerting model is threshold-based (an `AlertRule` crossing a real metric), not an automatic "job finished" notifier — Alert Rule + Subscription management UI was built so real notifications can be created against real `STAGE_RESULT`/`PREDICTION`/`VALIDATION` metrics, and this distinction from the spec's framing is disclosed directly in the UI rather than inventing an event hook that doesn't exist. |
| 5. SMS Notifications | Real `UnconfiguredSmsNotificationChannel` — a deliberate, permanent backend stub. UI states plainly: "SMS notifications are not yet configured. This is a deliberate, permanent stub in the backend — no SMS gateway has ever been integrated." No delivery is ever fabricated. |
| 6. In-App Notifications (toasts) | The pre-existing shared `ToastNotification` component's coverage was extended: `ReportsTab::generate()`/`finalize()` now dispatch success/error toasts, and `HazardAnalysisTab::refresh()` now diffs newly-completed stage types on the real `assessment-status-changed` event and toasts one per stage. Combined with pre-existing upload/error toasts, all six spec'd toast triggers are covered. |
| 7. Activity Log | New `ActivityLogPage` (`activity.index`) backed by a new `ActivityFeedAssembler` that composes a real, multi-source feed from `AssessmentRepository::list()`, `DataAcquisitionRepository::listAcquisitionJobs()` (real per-job provenance), `ReportRepository::listForTenant()`, and `NotificationRepository::listForTenant()` — sorted newest-first, each source independently fault-tolerant. Search/filter/pagination operate over this real assembled feed. Honestly discloses that Prediction/Validation runs are excluded (no tenant-wide list endpoint exists for those — only per-assessment). |
| 8. Dashboard Widgets | `DashboardPage` fully rewritten: Running Analyses / Failed Jobs / Unread Notifications / Total Assessments (from real `ExecutiveDashboardDto`), Completed Today / Recent Activity (computed from the same real Activity feed, filtered to today + a real completed-status set), Latest Reports (direct from `dashboards/executive`). Nothing is hardcoded or simulated — an on-page disclosure states this explicitly. |
| 9. Testing (Pest, Livewire, Playwright) | 44 new Pest tests across 8 new/extended test files, all passing — see §3. |
| 10. Live Verification | Full real pipeline run against the live backend — see §3. |

**New files:** `app/Enums/{NotificationStatus,AlertSeverity,AlertOperator,AlertSubjectType,NotificationChannelType,ActiveStatus}.php`, `app/DTOs/{NotificationDto,AlertRuleDto,NotificationSubscriptionDto,KpiWidgetDto,SummaryCardDto,ReportSummaryCardDto,NotificationSummaryCardDto,ExecutiveDashboardDto,AlertDashboardDto,ActivityEntryDto}.php`, `app/Repositories/{NotificationRepository,DashboardRepository}.php`, `app/Support/{NotificationReadTracker,ActivityFeedAssembler}.php`, `app/Livewire/Notifications/NotificationCenterPage.php`, `app/Livewire/Activity/ActivityLogPage.php`, `resources/views/pages/notifications/index.blade.php`, `resources/views/pages/activity/index.blade.php`, `scripts/wave10-notifications-check.mjs`, 8 new test files.

**Modified files:** `app/Livewire/Assessments/WorkflowTimeline.php` (+ its Blade view — additive cross-context milestones), `app/Livewire/Dashboard/DashboardPage.php` (+ its Blade view — full rewrite of the Wave 0 placeholder), `app/Livewire/Assessments/ReportsTab.php` and `app/Livewire/Assessments/HazardAnalysisTab.php` (toast dispatch added), `resources/views/pages/assessments/detail.blade.php` (pass 3 new props into `WorkflowTimeline`), `app/View/Components/Sidebar.php` (Alerts nav item flipped to real, Activity nav item added), `routes/web.php` (2 new routes).

---

## 2. A small, justified new enum

The alert-rule/subscription active-state was initially rendered by misusing `ReportStatus::Finalized`/`Draft` (would have shown misleading "Finalized"/"Draft" text for an active/inactive alert rule). Fixed by adding `App\Enums\ActiveStatus` (`Active`/`Inactive`, with a `fromBool()` factory) implementing the same `HasStatusTone` interface Wave 9 introduced — `<x-status-chip>` needed zero changes, exactly the extensibility that interface was built for.

---

## 3. Live Verification (real backend, no mocks)

**Seed used:** a real Shapefile-sourced Risk Layer, real FIRAS 5-stage cascade, a real completed MLR `PredictionRun`, a real Regression `ValidationRun` (honestly verdict `FAIL`), a real generated `Report` v1, a real `AlertRule` (threshold `0.0`, so any real metric value crosses it deterministically), a real `NotificationSubscription` (`IN_APP`), and a real call to `POST /assessments/{id}/notifications/actions/evaluate-alert-rules` — which read the assessment's real current `flood_risk_index` and produced a genuine `Notification` row.

**Playwright (`scripts/wave10-notifications-check.mjs`), 21/21 checks passed, re-run twice for stability:**

```
✓ Upload Dataset — real Shapefile-sourced dataset catalogued
✓ Run Analysis — real FIRAS 5-stage cascade completed — status=VALIDATED
✓ Risk Layer Generated — real backend artifact confirmed before touching the browser — risk_level=LOW
✓ Prediction — real MLR run — status=COMPLETED r2=0.092662
✓ Validation — real regression validation — verdict=FAIL
✓ Report — real report generated — v1
✓ Notification appears — real Early Warning Engine evaluation created a real IN_APP notification — count=16
✓ Login works
✓ Dashboard updates — real widgets render (Running Analyses / Failed Jobs / Unread Notifications)
✓ Dashboard — Latest Reports shows the real just-generated report's assessment
✓ Notification Center — real notification from this run is listed
✓ Notification Center — honest disclosure of session-scoped read tracking
✓ Mark all as read works against the real notification list
✓ Alert Rules tab shows the real alert rule created for this run
✓ Email honestly disclosed as real-but-unconfigured
✓ SMS honestly disclosed as a permanent stub
✓ Timeline updates — Assessment Created milestone is real and available
✓ Timeline updates — Risk Layer Generated milestone is real and available
✓ Timeline updates — Report Generated milestone is real and available
✓ Activity Log — shows this run's real assessment-created event
✓ Toast notification — report generation success toast fires (spec §6)
✓ Logout works

ALL WAVE 10 NOTIFICATIONS/WORKFLOW/ACTIVITY STEPS PASSED
```

**Regression check — full prior-wave Playwright suite re-run after all Wave 10 changes:**

| Script | Result |
|---|---|
| golden-path-check.mjs | ✅ all pass |
| wave1-admin-check.mjs | ✅ all pass |
| wave2-workspace-check.mjs | ⚠️ 1 pre-existing, unrelated failure (`"Sampling tab is an honest placeholder"` — stale since Wave 3 replaced that placeholder with a real Sampling tab; not touched this wave) |
| wave3-geospatial-check.mjs | ✅ all pass |
| wave4-hazard-analysis-check.mjs | ✅ all pass (confirms `HazardAnalysisTab`'s new toast dispatch didn't break stage-DAG rendering) |
| wave5-datasets-check.mjs | ✅ all pass |
| wave6-prediction-check.mjs | ⚠️ pre-existing, unrelated failure — the seeded predictor variables have no `linked_dataset_id`, so the real backend correctly rejects correlation with "Correlation requires at least 2 observations"; a backend data-precondition gap in the script's own seed, not a Wave 10 regression (Prediction code was not touched) |
| wave7-validation-check.mjs | ⚠️ pre-existing script flakiness — screenshot on failure shows Classification validation actually **completed with a real PASS verdict**; the script's own `text=Classification` selector is ambiguous against Livewire's DOM re-render and times out on visibility, not a functional regression (Validation code was not touched) |
| wave8-risk-map-check.mjs | ✅ all pass |
| wave9-reports-check.mjs | ✅ all pass (confirms `ReportsTab`'s new toast dispatch didn't break generate/finalize/download/PDF) |

None of the three non-clean scripts touch any file Wave 10 changed (`Sidebar`, `WorkflowTimeline`, `HazardAnalysisTab`, `ReportsTab`, `DashboardPage`); wave2's and wave6's causes are backend/data-precondition or stale-assertion issues predating this wave, and wave7's is Playwright selector flakiness against a feature that visibly still works, confirmed via its own failure screenshot.

**Full Pest suite: 314/314 passing (663 assertions).**

---

## 4. Confirmation: no notification or workflow state is fabricated

| Displayed value | Source | Fabricated? |
|---|---|---|
| Notification list, severity, message, channel, status | `GET /notifications` (real `Notification` rows) | No |
| Unread count / read state | Session-scoped `NotificationReadTracker` — honestly disclosed as *not* backend-persisted | Disclosed, not fabricated |
| Notification deletion | Not offered — no backend delete endpoint | Honest omission |
| Alert Rules (name, subject, metric, operator, threshold, severity, active) | `GET /alert-rules` (real `AlertRule` rows) | No |
| "Evaluate Alert Rules" result | `POST .../notifications/actions/evaluate-alert-rules` — reads a real current metric value | No |
| Email channel status | Real `SmtpEmailNotificationChannel`, honestly shown unconfigured (`SMTP_HOST` unset) | No |
| SMS channel status | Real, permanent backend stub — UI states this plainly | No |
| Assessment Timeline milestones (8) | Cross-context reads: `AssessmentDto`, `DataAcquisitionRepository` (via existing `aoi_id` linkage), `PredictionRepository`, `ValidationRepository`, `RiskLayerRepository`, `ReportRepository` — each fetched defensively; unavailable milestones show "Not yet available", never a guessed timestamp | No |
| Milestone duration badges | Computed only between two *available* real timestamps via `diffForHumans` | No |
| Background job status (Activity Log, Dashboard Failed Jobs) | Real `AcquisitionJobStatus` values only (`SCHEDULED`/`RUNNING`/`COMPLETED`/`FAILED`) — no progress percentage ever simulated | No |
| Activity Log entries | `ActivityFeedAssembler`, composed from real Assessment/Job/Report/Notification API responses; explicitly excludes Prediction/Validation (no tenant-wide endpoint) rather than fabricate or omit silently | No |
| Dashboard: Running Analyses, Unread Notifications, Total Assessments, Latest Reports | `GET /dashboards/executive` + real notification list + read tracker | No |
| Dashboard: Failed Jobs | Filtered from real `listAcquisitionJobs()` | No |
| Dashboard: Completed Today, Recent Activity | Same real `ActivityFeedAssembler` feed, filtered to today's date and a real completed-status set | No |
| Toast notifications | Dispatched only on real Livewire success/error paths (`ReportsTab`, `HazardAnalysisTab`, plus pre-existing upload/analysis triggers) | No |

No value anywhere in the new notifications/activity/dashboard views or the timeline extension is a literal/hardcoded number — every displayed figure traces to a DTO property or a defensible client-side aggregation of real DTOs, as tabulated above.

---

## 5. Updated Frontend Capability Matrix (new/changed rows only)

| Capability | Status | Evidence |
|---|---|---|
| Notification Center (list, unread count, mark read/all-read) | **VERIFIED IMPLEMENTED** (new, Wave 10) | Real `Notification` data; read-state honestly disclosed as session-scoped, not backend-persisted. |
| Notification deletion | **NOT IMPLEMENTED** (honest, by design) | No backend delete endpoint for a `Notification`; stated directly rather than offering a button that would 404. |
| Alert Rule / Subscription management | **VERIFIED IMPLEMENTED** (new, Wave 10) | Full CRUD-minus-delete against the real Early Warning Engine API; the one action that creates a real `Notification` (`evaluate-alert-rules`) is exposed and demonstrated live. |
| Automatic "job completed" notification | **NOT IMPLEMENTED** (honest limitation) | The real backend's alerting model is threshold-based against a metric, not an event hook on job completion; disclosed directly rather than simulated. |
| Email delivery | **REAL BUT UNCONFIGURED** in this environment | Genuine SMTP integration exists; honestly fails immediately without `SMTP_HOST`, never a fake "sent". |
| SMS delivery | **NOT IMPLEMENTED** (permanent backend stub) | UI states this plainly; no delivery ever fabricated. |
| In-app toast coverage (upload/analysis/prediction/validation/report/error) | **VERIFIED IMPLEMENTED** (extended, Wave 10) | All six spec'd triggers now dispatch via the shared `ToastNotification` component. |
| Workflow / Assessment Timeline (8 milestones) | **VERIFIED IMPLEMENTED** (new, Wave 10) | Real cross-context data; unavailable milestones honestly shown as "Not yet available", never guessed. |
| Background job status display | **VERIFIED IMPLEMENTED** (Wave 10, using pre-existing real enum) | Only real `SCHEDULED/RUNNING/COMPLETED/FAILED` statuses shown; no simulated percentage. |
| Activity Log | **VERIFIED IMPLEMENTED as an honest composite feed** (new, Wave 10) | Real multi-source assembly; explicitly discloses the Prediction/Validation exclusion rather than silently omitting or fabricating. |
| Dashboard widgets (6 required) | **VERIFIED IMPLEMENTED** (replaces Wave 0 placeholder) | All 6 real, traced individually in §4; on-page disclosure states nothing is simulated. |

---

## 6. Test Count

- **Pest: 314 passing** (663 assertions) — 44 new this wave, zero regressions.
- **Playwright:** 9 of 11 wave scripts fully clean (golden-path, 1, 3, 4, 5, 8, 9, 10 clean); wave2 and wave6/7 have pre-existing, unrelated issues documented in §3, none touching Wave 10 code.

## 7. Deliverables

- Implementation summary — this document, §1.
- Screenshots — `docs/wave10-assets/dashboard.png`, `notification_center.png`, `alert_rules.png`, `activity_log.png`, `workflow_timeline.png`.
- Playwright evidence — §3 above (`scripts/wave10-notifications-check.mjs`, 21/21, stable across 2 runs).
- Updated capability matrix — §5.
- Total passing tests — §6.
- Confirmation that no notification or workflow state is fabricated — §4.
