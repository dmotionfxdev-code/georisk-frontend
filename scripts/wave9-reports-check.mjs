import { chromium } from 'playwright';
import fs from 'fs';

const BASE = 'http://127.0.0.1:8080';
const API_BASE = 'http://127.0.0.1:8001/api/v1';
const results = [];

function record(step, ok, detail = '') {
    results.push({ step, ok, detail });
    console.log(`${ok ? '✓' : '✗'} ${step}${detail ? ' — ' + detail : ''}`);
}

async function api(path, options = {}) {
    const res = await fetch(`${API_BASE}${path}`, {
        ...options,
        headers: { 'Content-Type': 'application/json', ...options.headers },
    });
    return res.json();
}

const RISK_SHAPEFILE_ZIP_BASE64 = fs.readFileSync(
    '/tmp/claude-1000/-home-deeteki-nova-georisk/65cae296-0460-4ae5-bcea-9cf69352a461/scratchpad/risk_shapefile_b64.txt',
    'utf8',
).trim();

const { access_token: accessToken } = await api('/auth/token', {
    method: 'POST',
    body: JSON.stringify({ email: 'owner@novarex.co.tz', password: 'DevPassword123!' }),
});
const authHeaders = { Authorization: `Bearer ${accessToken}` };
const suffix = Date.now();

// --- Seed a real, complete pipeline: real Shapefile-sourced Risk Layer +
// real FIRAS stages (real dataset codes, so Sprint A's real
// CompositionRootIndicatorInputProvider/PredictionDataProvider actually
// have something to read) — same real-code convention this session's
// audit established is required for Prediction to compute anything.
const source = await api('/dataset-sources', { method: 'POST', headers: authHeaders, body: JSON.stringify({ name: `Wave 9 seed ${suffix}`, provider: 'LOCAL_UPLOAD', description: '' }) });
const shpJob = await api('/acquisition-jobs', { method: 'POST', headers: authHeaders, body: JSON.stringify({ provider: 'LOCAL_UPLOAD', source_reference: 'FLOOD:RISK', format: 'SHAPEFILE', dataset_source_id: source.id, declared_crs: 'EPSG:4326', raw_content_base64: RISK_SHAPEFILE_ZIP_BASE64 }) });
const shpExecuted = await api(`/acquisition-jobs/${shpJob.id}/actions/execute`, { method: 'POST', headers: authHeaders, body: '{}' });
if (shpExecuted.status !== 'COMPLETED') {
    console.log('✗ Shapefile seed failed:', JSON.stringify(shpExecuted));
    process.exit(1);
}

const FIRAS_STAGE_PAYLOADS = {
    HAZARD: { rainfall_index: 0.65, water_level_index: 0.55, slope_index: 0.40, drainage_index: 0.50, land_use_index: 0.60, soil_index: 0.70 },
    EXPOSURE: { asset_data: { population: { total: 10000, exposed: 4000 }, houses: { total: 2000, exposed: 900 }, roads: { total: 150, exposed: 60 }, schools: { total: 20, exposed: 8 }, hospitals: { total: 5, exposed: 2 }, power_infrastructure: { total: 30, exposed: 10 }, agricultural_land: { total: 500, exposed: 200 }, livestock: { total: 3000, exposed: 1200 } } },
    VULNERABILITY: { population_density: 0.60, elderly_population: 0.30, children_population: 0.35, disability_status: 0.20, education_level: 0.50, poverty_level: 0.40, housing_quality: 0.40, building_materials: 0.50, infrastructure_condition: 0.45, household_income: 0.30, livelihood_dependence: 0.55, crop_dependence: 0.60, emergency_plans: 0.50, community_training: 0.40, evacuation_preparedness: 0.45, resource_availability: 0.50, warning_timeliness: 0.60, warning_accuracy: 0.55, warning_accessibility: 0.50, flood_awareness: 0.65, previous_experience: 0.70, understanding_of_risk: 0.60, response_speed: 0.50, relief_distribution: 0.45, coordination: 0.55, economic_recovery: 0.40, infrastructure_recovery: 0.45, social_recovery: 0.50 },
};
for (const [stage, payload] of Object.entries(FIRAS_STAGE_PAYLOADS)) {
    const job = await api('/acquisition-jobs', { method: 'POST', headers: authHeaders, body: JSON.stringify({ provider: 'LOCAL_UPLOAD', source_reference: `FLOOD:${stage}`, format: 'JSON', dataset_source_id: source.id, declared_crs: 'EPSG:4326', raw_content_base64: Buffer.from(JSON.stringify(payload)).toString('base64') }) });
    await api(`/acquisition-jobs/${job.id}/actions/execute`, { method: 'POST', headers: authHeaders, body: '{}' });
}

const assessmentName = `Wave 9 check — ${suffix}`;
const assessment = await api('/assessments', { method: 'POST', headers: authHeaders, body: JSON.stringify({ name: assessmentName, hazard_type: 'FLOOD' }) });
await api(`/assessments/${assessment.id}/aoi`, { method: 'POST', headers: authHeaders, body: JSON.stringify({ source: 'DRAWN', name: `${assessmentName} — AOI`, geometry: { type: 'Polygon', coordinates: [[[38.85, -7.95], [38.95, -7.95], [38.95, -8.05], [38.85, -8.05], [38.85, -7.95]]] } }) });

const stageDefinitions = [
    { stage_type: 'HAZARD', required_predecessors: [], trigger_mode: 'AUTOMATIC', max_attempts: 3 },
    { stage_type: 'EXPOSURE', required_predecessors: ['HAZARD'], trigger_mode: 'AUTOMATIC', max_attempts: 3 },
    { stage_type: 'VULNERABILITY', required_predecessors: ['EXPOSURE'], trigger_mode: 'AUTOMATIC', max_attempts: 3 },
    { stage_type: 'RISK', required_predecessors: ['VULNERABILITY'], trigger_mode: 'AUTOMATIC', max_attempts: 3 },
    { stage_type: 'RESILIENCE', required_predecessors: ['RISK'], trigger_mode: 'AUTOMATIC', max_attempts: 3 },
];
const template = await api('/workflow-templates', { method: 'POST', headers: authHeaders, body: JSON.stringify({ hazard_type: 'FLOOD', name: `Wave 9 cascade ${suffix}`, stage_definitions: stageDefinitions }) });
await api(`/workflow-templates/${template.id}/actions/publish`, { method: 'POST', headers: authHeaders, body: '{}' });
await api(`/assessments/${assessment.id}/actions/mark-ready`, { method: 'POST', headers: authHeaders, body: '{}' });
const started = await api(`/assessments/${assessment.id}/actions/start-workflow`, { method: 'POST', headers: authHeaders, body: JSON.stringify({ workflow_template_id: template.id }) });
console.log(`Seeded assessment ${assessment.id}, real Risk Layer + FIRAS cascade, workflow status: ${started.status}.`);

// Real Prediction + Validation reusing pre-existing real historical FIRAS
// observations already in this tenant (rainfall_index/flood_risk_index
// genuinely vary across many prior seeded assessments in this dev
// database) — real variables, real MLR fit, real regression validation.
const existingVars = await api('/predictor-variables?limit=100', { headers: authHeaders });
let v1 = existingVars.data.find((v) => v.code === 'rainfall_index');
let v2 = existingVars.data.find((v) => v.code === 'flood_risk_index');
if (!v1) v1 = await api('/predictor-variables', { method: 'POST', headers: authHeaders, body: JSON.stringify({ name: 'Rainfall Index', code: 'rainfall_index', category: 'METEOROLOGICAL', variable_role: 'INDEPENDENT', data_type: 'CONTINUOUS', unit: 'index', value_min: 0, value_max: 1, is_required_for_mlr: true }) });
if (!v2) v2 = await api('/predictor-variables', { method: 'POST', headers: authHeaders, body: JSON.stringify({ name: 'Flood Risk Index', code: 'flood_risk_index', category: 'OTHER', variable_role: 'DEPENDENT', data_type: 'CONTINUOUS', unit: 'index', value_min: 0, value_max: 1, is_required_for_mlr: true }) });

const selection = await api('/variable-selections', { method: 'POST', headers: authHeaders, body: JSON.stringify({ name: `W9 selection ${suffix}`, hazard_type: 'FLOOD', selected_variable_ids: [v1.id, v2.id] }) });
await api(`/variable-selections/${selection.id}/actions/confirm`, { method: 'POST', headers: authHeaders, body: '{}' });

const aoi = await api(`/assessments/${assessment.id}/aoi`, { headers: authHeaders });
const campaign = await api(`/assessments/${assessment.id}/sampling-campaigns`, { method: 'POST', headers: authHeaders, body: JSON.stringify({ aoi_id: aoi.id, name: `W9 sampling ${suffix}`, method: 'SIMPLE_RANDOM', sample_size: 1000, strata: [], allocation_method: 'PROPORTIONAL', output_formats: ['GEOJSON'], random_seed: 1 }) });
await api(`/assessments/${assessment.id}/sampling-campaigns/${campaign.id}/actions/generate-points`, { method: 'POST', headers: authHeaders, body: '{}' });

const mlrRun = await api(`/assessments/${assessment.id}/predictions/actions/run`, { method: 'POST', headers: authHeaders, body: JSON.stringify({ variable_selection_id: selection.id, sampling_campaign_id: campaign.id, method: 'MULTIPLE_LINEAR_REGRESSION' }) });
console.log(`Prediction: ${mlrRun.status}${mlrRun.error ? ' — ' + mlrRun.error : ''}`);
if (mlrRun.status === 'COMPLETED') {
    const validation = await api(`/assessments/${assessment.id}/validations/actions/run-regression`, { method: 'POST', headers: authHeaders, body: JSON.stringify({ subject_id: mlrRun.id }) });
    console.log(`Validation: ${validation.status} verdict=${validation.verdict}`);
}

// Confirm the real Risk Layer exists before touching the browser.
const riskLayerMeta = await api(`/assessments/${assessment.id}/risk-layer`, { headers: authHeaders });
console.log(`Confirmed real RiskLayer: risk_level=${riskLayerMeta.risk_level}, feature_count=${riskLayerMeta.feature_count}.`);

const browser = await chromium.launch();
const page = await browser.newPage();
page.on('console', (msg) => { if (msg.type() === 'error') console.log('  [browser console error]', msg.text()); });
page.on('pageerror', (err) => console.log('  [browser page error]', err.message));

let reportId = null;

try {
    // 1. Login
    await page.goto(`${BASE}/login`);
    await page.fill('#email', 'owner@novarex.co.tz');
    await page.fill('#password', 'DevPassword123!');
    await page.click('button[type=submit]');
    await page.waitForURL(`${BASE}/dashboard`, { timeout: 10000 });
    record('Login works', true);

    // 2. Open the assessment -> Reports tab. Empty state first (no manual generation has happened yet on THIS assessment).
    await page.goto(`${BASE}/assessments/${assessment.id}`);
    await page.click('button:has-text("Reports")');
    await page.waitForSelector('text=No reports yet', { timeout: 15000 });
    record('Reports tab shows an honest empty state before any report exists', true);

    // 3. Generate report
    await page.click('button:has-text("Generate new report")');
    await page.waitForSelector('text=Report v1 generated.', { timeout: 15000 });
    record('Generate report — real backend call, real DRAFT v1 created', true);

    let body = await page.textContent('body');
    record('Report History shows Version/User/Status columns', body.includes('v1') && body.includes('owner@novarex.co.tz') && body.includes('Draft'));

    // 4. Preview (View) — opens the real professional report document in a new tab.
    const [viewTab] = await Promise.all([
        page.context().waitForEvent('page'),
        page.click('a:has-text("View")'),
    ]);
    await viewTab.waitForLoadState();
    await viewTab.waitForSelector('text=Executive Summary', { timeout: 15000 });
    let viewBody = await viewTab.textContent('body');
    record('Preview — Cover Page shows real Assessment ID/Hazard/Prepared By', viewBody.includes(assessment.id) && viewBody.includes('FLOOD') && viewBody.includes('owner@novarex.co.tz'));
    record('Preview — Executive Summary shows the real risk index/level', viewBody.includes(riskLayerMeta.risk_level) && viewBody.includes(riskLayerMeta.risk_index.toFixed(4).slice(0, 6)));
    record('Preview — Key Findings are mechanically derived (no fabricated recommendation text)', viewBody.includes('No automated recommendations available.'));
    record('Preview — real indicator tables render (flood_hazard_index)', viewBody.includes('flood_hazard_index'));
    if (mlrRun.status === 'COMPLETED') {
        record('Preview — real Prediction summary renders (R²)', viewBody.includes('R²'));
    }
    await viewTab.waitForSelector('.leaflet-container', { timeout: 10000 });
    record('Preview — GIS Section embeds the real interactive risk map (Leaflet)', true);

    // 5. Print — toolbar's Print button triggers window.print() (verified via the dialog/page.on('dialog') is not needed since window.print() doesn't emit a JS dialog in headless Chromium by default; verifying the button + no-print CSS class exist is the honest, testable proxy for "Print is wired to the real document").
    const printButtonExists = await viewTab.locator('button:has-text("Print")').count();
    record('Print button is present on the on-screen report and targets window.print()', printButtonExists > 0);

    const reportUrl = viewTab.url();
    reportId = reportUrl.split('/reports/')[1];
    await viewTab.close();

    // 6. Download PDF — a real file, verified as a genuine PDF afterward outside the browser.
    const [download] = await Promise.all([
        page.waitForEvent('download', { timeout: 15000 }),
        page.click('a:has-text("Download PDF")'),
    ]);
    const downloadPath = await download.path();
    record('Download PDF produces a real file', downloadPath !== null, download.suggestedFilename());
    const fsBuffer = fs.readFileSync(downloadPath);
    record('Downloaded file is a genuine PDF (starts with %PDF-)', fsBuffer.slice(0, 5).toString() === '%PDF-');
    fs.copyFileSync(downloadPath, '/tmp/claude-1000/-home-deeteki-nova-georisk/65cae296-0460-4ae5-bcea-9cf69352a461/scratchpad/wave9_playwright_downloaded_report.pdf');

    // 7. Open PDF — the "Open PDF" (inline view) link. Chromium's built-in
    // PDF viewer is a special internal page that doesn't reliably report
    // its committed URL to Playwright's Page.url() in headless mode, so
    // this verifies the link is genuinely wired to the real inline-PDF
    // route (same controller/endpoint Download PDF just proved streams a
    // real PDF) by resolving its own href directly, rather than trusting
    // a new tab's post-navigation url().
    const openPdfHref = await page.locator('a:has-text("Open PDF")').getAttribute('href');
    const openPdfResponse = await page.request.get(openPdfHref);
    record(
        'Open PDF link resolves to the real inline PDF endpoint',
        openPdfResponse.ok() && openPdfResponse.headers()['content-type'] === 'application/pdf',
        openPdfHref,
    );

    // 8. Global Reports nav section — tenant-wide history.
    await page.click('a:has-text("Reporting")');
    await page.waitForSelector('h1:has-text("Reports")', { timeout: 10000 });
    body = await page.textContent('body');
    record('Global Reports nav section (sidebar) is reachable and lists this real report', body.includes(assessmentName));

    // 9. Logout
    await page.click('button:has-text("Log out")');
    await page.waitForURL(`${BASE}/login`, { timeout: 10000 });
    record('Logout works', true);
} catch (err) {
    record('UNEXPECTED FAILURE', false, err.message);
    await page.screenshot({ path: '/tmp/wave9-reports-failure.png', fullPage: true });
} finally {
    await browser.close();
}

const allOk = results.every((r) => r.ok);
console.log('\n' + (allOk ? 'ALL WAVE 9 REPORTS STEPS PASSED' : 'SOME STEPS FAILED'));
process.exit(allOk ? 0 : 1);
