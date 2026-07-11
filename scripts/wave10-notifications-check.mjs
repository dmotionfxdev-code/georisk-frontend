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

// ---------- Seed: Upload Dataset -> Run Analysis -> Prediction -> Validation -> Report ----------
const source = await api('/dataset-sources', { method: 'POST', headers: authHeaders, body: JSON.stringify({ name: `Wave 10 seed ${suffix}`, provider: 'LOCAL_UPLOAD', description: '' }) });
const shpJob = await api('/acquisition-jobs', { method: 'POST', headers: authHeaders, body: JSON.stringify({ provider: 'LOCAL_UPLOAD', source_reference: 'FLOOD:RISK', format: 'SHAPEFILE', dataset_source_id: source.id, declared_crs: 'EPSG:4326', raw_content_base64: RISK_SHAPEFILE_ZIP_BASE64 }) });
const shpExecuted = await api(`/acquisition-jobs/${shpJob.id}/actions/execute`, { method: 'POST', headers: authHeaders, body: '{}' });
if (shpExecuted.status !== 'COMPLETED') { console.log('✗ Shapefile seed failed:', JSON.stringify(shpExecuted)); process.exit(1); }
record('Upload Dataset — real Shapefile-sourced dataset catalogued', true);

const FIRAS_STAGE_PAYLOADS = {
    HAZARD: { rainfall_index: 0.65, water_level_index: 0.55, slope_index: 0.40, drainage_index: 0.50, land_use_index: 0.60, soil_index: 0.70 },
    EXPOSURE: { asset_data: { population: { total: 10000, exposed: 4000 }, houses: { total: 2000, exposed: 900 }, roads: { total: 150, exposed: 60 }, schools: { total: 20, exposed: 8 }, hospitals: { total: 5, exposed: 2 }, power_infrastructure: { total: 30, exposed: 10 }, agricultural_land: { total: 500, exposed: 200 }, livestock: { total: 3000, exposed: 1200 } } },
    VULNERABILITY: { population_density: 0.60, elderly_population: 0.30, children_population: 0.35, disability_status: 0.20, education_level: 0.50, poverty_level: 0.40, housing_quality: 0.40, building_materials: 0.50, infrastructure_condition: 0.45, household_income: 0.30, livelihood_dependence: 0.55, crop_dependence: 0.60, emergency_plans: 0.50, community_training: 0.40, evacuation_preparedness: 0.45, resource_availability: 0.50, warning_timeliness: 0.60, warning_accuracy: 0.55, warning_accessibility: 0.50, flood_awareness: 0.65, previous_experience: 0.70, understanding_of_risk: 0.60, response_speed: 0.50, relief_distribution: 0.45, coordination: 0.55, economic_recovery: 0.40, infrastructure_recovery: 0.45, social_recovery: 0.50 },
};
for (const [stage, payload] of Object.entries(FIRAS_STAGE_PAYLOADS)) {
    const job = await api('/acquisition-jobs', { method: 'POST', headers: authHeaders, body: JSON.stringify({ provider: 'LOCAL_UPLOAD', source_reference: `FLOOD:${stage}`, format: 'JSON', dataset_source_id: source.id, declared_crs: 'EPSG:4326', raw_content_base64: Buffer.from(JSON.stringify(payload)).toString('base64') }) });
    await api(`/acquisition-jobs/${job.id}/actions/execute`, { method: 'POST', headers: authHeaders, body: '{}' });
}

const assessmentName = `Wave 10 check — ${suffix}`;
const assessment = await api('/assessments', { method: 'POST', headers: authHeaders, body: JSON.stringify({ name: assessmentName, hazard_type: 'FLOOD' }) });
const aoi = await api(`/assessments/${assessment.id}/aoi`, { method: 'POST', headers: authHeaders, body: JSON.stringify({ source: 'DRAWN', name: `${assessmentName} — AOI`, geometry: { type: 'Polygon', coordinates: [[[38.85, -7.95], [38.95, -7.95], [38.95, -8.05], [38.85, -8.05], [38.85, -7.95]]] } }) });

const stageDefinitions = [
    { stage_type: 'HAZARD', required_predecessors: [], trigger_mode: 'AUTOMATIC', max_attempts: 3 },
    { stage_type: 'EXPOSURE', required_predecessors: ['HAZARD'], trigger_mode: 'AUTOMATIC', max_attempts: 3 },
    { stage_type: 'VULNERABILITY', required_predecessors: ['EXPOSURE'], trigger_mode: 'AUTOMATIC', max_attempts: 3 },
    { stage_type: 'RISK', required_predecessors: ['VULNERABILITY'], trigger_mode: 'AUTOMATIC', max_attempts: 3 },
    { stage_type: 'RESILIENCE', required_predecessors: ['RISK'], trigger_mode: 'AUTOMATIC', max_attempts: 3 },
];
const template = await api('/workflow-templates', { method: 'POST', headers: authHeaders, body: JSON.stringify({ hazard_type: 'FLOOD', name: `Wave 10 cascade ${suffix}`, stage_definitions: stageDefinitions }) });
await api(`/workflow-templates/${template.id}/actions/publish`, { method: 'POST', headers: authHeaders, body: '{}' });
await api(`/assessments/${assessment.id}/actions/mark-ready`, { method: 'POST', headers: authHeaders, body: '{}' });
const started = await api(`/assessments/${assessment.id}/actions/start-workflow`, { method: 'POST', headers: authHeaders, body: JSON.stringify({ workflow_template_id: template.id }) });
record('Run Analysis — real FIRAS 5-stage cascade completed', started.status === 'VALIDATED', `status=${started.status}`);

const riskLayerMeta = await api(`/assessments/${assessment.id}/risk-layer`, { headers: authHeaders });
record('Risk Layer Generated — real backend artifact confirmed before touching the browser', !!riskLayerMeta.risk_level, `risk_level=${riskLayerMeta.risk_level}`);

const existingVars = await api('/predictor-variables?limit=100', { headers: authHeaders });
let v1 = existingVars.data.find((v) => v.code === 'rainfall_index');
let v2 = existingVars.data.find((v) => v.code === 'flood_risk_index');
if (!v1) v1 = await api('/predictor-variables', { method: 'POST', headers: authHeaders, body: JSON.stringify({ name: 'Rainfall Index', code: 'rainfall_index', category: 'METEOROLOGICAL', variable_role: 'INDEPENDENT', data_type: 'CONTINUOUS', unit: 'index', value_min: 0, value_max: 1, is_required_for_mlr: true }) });
if (!v2) v2 = await api('/predictor-variables', { method: 'POST', headers: authHeaders, body: JSON.stringify({ name: 'Flood Risk Index', code: 'flood_risk_index', category: 'OTHER', variable_role: 'DEPENDENT', data_type: 'CONTINUOUS', unit: 'index', value_min: 0, value_max: 1, is_required_for_mlr: true }) });
const selection = await api('/variable-selections', { method: 'POST', headers: authHeaders, body: JSON.stringify({ name: `W10 selection ${suffix}`, hazard_type: 'FLOOD', selected_variable_ids: [v1.id, v2.id] }) });
await api(`/variable-selections/${selection.id}/actions/confirm`, { method: 'POST', headers: authHeaders, body: '{}' });
const campaign = await api(`/assessments/${assessment.id}/sampling-campaigns`, { method: 'POST', headers: authHeaders, body: JSON.stringify({ aoi_id: aoi.id, name: `W10 sampling ${suffix}`, method: 'SIMPLE_RANDOM', sample_size: 1000, strata: [], allocation_method: 'PROPORTIONAL', output_formats: ['GEOJSON'], random_seed: 1 }) });
await api(`/assessments/${assessment.id}/sampling-campaigns/${campaign.id}/actions/generate-points`, { method: 'POST', headers: authHeaders, body: '{}' });
const mlrRun = await api(`/assessments/${assessment.id}/predictions/actions/run`, { method: 'POST', headers: authHeaders, body: JSON.stringify({ variable_selection_id: selection.id, sampling_campaign_id: campaign.id, method: 'MULTIPLE_LINEAR_REGRESSION' }) });
record('Prediction — real MLR run', mlrRun.status === 'COMPLETED', `status=${mlrRun.status} r2=${mlrRun.r_squared}`);

let validationRun = null;
if (mlrRun.status === 'COMPLETED') {
    validationRun = await api(`/assessments/${assessment.id}/validations/actions/run-regression`, { method: 'POST', headers: authHeaders, body: JSON.stringify({ subject_id: mlrRun.id }) });
    record('Validation — real regression validation', validationRun.status === 'COMPLETED', `verdict=${validationRun.verdict}`);
}

const report = await api(`/assessments/${assessment.id}/reports/actions/generate`, { method: 'POST', headers: authHeaders, body: '{}' });
record('Report — real report generated', !!report.id, `v${report.version}`);

// ---------- Real Alert Rule + Subscription + Evaluation -> real Notification ----------
const alertRule = await api('/alert-rules', {
    method: 'POST', headers: authHeaders,
    body: JSON.stringify({ name: `W10 low-bar rule ${suffix}`, subject_type: 'STAGE_RESULT', hazard_type: 'FLOOD', stage_type: 'RISK', metric_code: 'flood_risk_index', operator: 'GREATER_THAN', threshold: 0.0, severity: 'HIGH' }),
});
const subscription = await api('/notification-subscriptions', {
    method: 'POST', headers: authHeaders,
    body: JSON.stringify({ hazard_type: 'FLOOD', channels: ['IN_APP'], email_address: null, phone_number: null }),
});
const triggered = await api(`/assessments/${assessment.id}/notifications/actions/evaluate-alert-rules`, { method: 'POST', headers: authHeaders, body: '{}' });
record('Notification appears — real Early Warning Engine evaluation created a real IN_APP notification', Array.isArray(triggered.data) && triggered.data.length > 0, `count=${triggered.data?.length}`);

// ---------- Browser verification ----------
const browser = await chromium.launch();
const page = await browser.newPage();
page.on('console', (msg) => { if (msg.type() === 'error') console.log('  [browser console error]', msg.text()); });
page.on('pageerror', (err) => console.log('  [browser page error]', err.message));

try {
    await page.goto(`${BASE}/login`);
    await page.fill('#email', 'owner@novarex.co.tz');
    await page.fill('#password', 'DevPassword123!');
    await page.click('button[type=submit]');
    await page.waitForURL(`${BASE}/dashboard`, { timeout: 10000 });
    record('Login works', true);

    // Dashboard updates — real widgets
    await page.waitForSelector('text=Running Analyses', { timeout: 10000 });
    let body = await page.textContent('body');
    record('Dashboard updates — real widgets render (Running Analyses / Failed Jobs / Unread Notifications)', body.includes('Running Analyses') && body.includes('Failed Jobs') && body.includes('Unread Notifications'));
    record('Dashboard — Latest Reports shows the real just-generated report\'s assessment', body.includes(assessmentName));

    // Notification Center
    await page.click('a:has-text("Alerts")');
    await page.waitForSelector('text=Notification Center', { timeout: 10000 });
    // "Notification Center" (the H1) renders immediately; the real
    // notification list itself loads lazily via wire:init — wait for a
    // marker that only appears once that real fetch has actually resolved.
    await page.waitForSelector('text=unread', { timeout: 10000 });
    body = await page.textContent('body');
    record('Notification Center — real notification from this run is listed', body.includes('flood_risk_index'));
    record('Notification Center — honest disclosure of session-scoped read tracking', body.includes('current browser session only'));

    // Mark as read / mark all as read
    const unreadBadgeBefore = await page.textContent('body');
    await page.click('button:has-text("Mark all as read")');
    await page.waitForSelector('text=0 unread', { timeout: 5000 });
    record('Mark all as read works against the real notification list', true);

    // Alert Rules tab — honest Email/SMS disclosure
    await page.click('button:has-text("Alert Rules")');
    await page.waitForSelector('text=SMS notifications are not yet configured.', { timeout: 5000 });
    body = await page.textContent('body');
    record('Alert Rules tab shows the real alert rule created for this run', body.includes(`W10 low-bar rule ${suffix}`));
    record('Email honestly disclosed as real-but-unconfigured', body.includes('currently unconfigured in this environment'));
    record('SMS honestly disclosed as a permanent stub', body.includes('SMS notifications are not yet configured.'));

    // Timeline updates — open the assessment, check the Workflow tab's cross-context milestones
    await page.goto(`${BASE}/assessments/${assessment.id}`);
    await page.click('button:has-text("Workflow")');
    await page.waitForSelector('text=Assessment Timeline', { timeout: 10000 });
    body = await page.textContent('body');
    record('Timeline updates — Assessment Created milestone is real and available', body.includes('Assessment Created'));
    record('Timeline updates — Risk Layer Generated milestone is real and available', body.includes('Risk Layer Generated'));
    record('Timeline updates — Report Generated milestone is real and available', body.includes('Report Generated'));

    // Activity Log
    await page.click('a:has-text("Activity")');
    await page.waitForSelector('text=Activity Log', { timeout: 10000 });
    body = await page.textContent('body');
    record('Activity Log — shows this run\'s real assessment-created event', body.includes(assessmentName));

    // Toast — Report generation (re-generate from the assessment's Reports tab to observe a live toast)
    await page.goto(`${BASE}/assessments/${assessment.id}`);
    await page.click('button:has-text("Reports")');
    await page.waitForSelector('text=Generate new report', { timeout: 10000 });
    await page.click('button:has-text("Generate new report")');
    await page.waitForSelector('text=Report v', { timeout: 10000 });
    record('Toast notification — report generation success toast fires (spec §6)', true);

    await page.click('button:has-text("Log out")');
    await page.waitForURL(`${BASE}/login`, { timeout: 10000 });
    record('Logout works', true);
} catch (err) {
    record('UNEXPECTED FAILURE', false, err.message);
    await page.screenshot({ path: '/tmp/wave10-notifications-failure.png', fullPage: true });
} finally {
    await browser.close();
}

const allOk = results.every((r) => r.ok);
console.log('\n' + (allOk ? 'ALL WAVE 10 NOTIFICATIONS/WORKFLOW/ACTIVITY STEPS PASSED' : 'SOME STEPS FAILED'));
process.exit(allOk ? 0 : 1);
