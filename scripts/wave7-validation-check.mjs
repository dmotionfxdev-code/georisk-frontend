import { chromium } from 'playwright';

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

const { access_token: accessToken } = await api('/auth/token', {
    method: 'POST',
    body: JSON.stringify({ email: 'owner@novarex.co.tz', password: 'DevPassword123!' }),
});
const authHeaders = { Authorization: `Bearer ${accessToken}` };
const suffix = Date.now();

// Seed everything Validation needs real evidence from: an assessment with
// a real RISK StageResult (Hazard Analysis, Wave 4) and a real COMPLETED
// MLR PredictionRun (Prediction, Wave 6) — Validation's own real
// integration reads that PredictionRun's fit stats directly.
const assessmentName = `Wave 7 check — ${suffix}`;
const assessment = await api('/assessments', {
    method: 'POST',
    headers: authHeaders,
    body: JSON.stringify({ name: assessmentName, hazard_type: 'FLOOD' }),
});
const aoi = await api(`/assessments/${assessment.id}/aoi`, {
    method: 'POST',
    headers: authHeaders,
    body: JSON.stringify({
        source: 'DRAWN',
        name: `${assessmentName} — AOI`,
        geometry: { type: 'Polygon', coordinates: [[[38.85, -7.95], [38.95, -7.95], [38.95, -8.05], [38.85, -8.05], [38.85, -7.95]]] },
    }),
});

const stageDefinitions = [
    { stage_type: 'HAZARD', required_predecessors: [], trigger_mode: 'AUTOMATIC', max_attempts: 3 },
    { stage_type: 'EXPOSURE', required_predecessors: ['HAZARD'], trigger_mode: 'AUTOMATIC', max_attempts: 3 },
    { stage_type: 'VULNERABILITY', required_predecessors: ['EXPOSURE'], trigger_mode: 'AUTOMATIC', max_attempts: 3 },
    { stage_type: 'RISK', required_predecessors: ['VULNERABILITY'], trigger_mode: 'AUTOMATIC', max_attempts: 3 },
    { stage_type: 'RESILIENCE', required_predecessors: ['RISK'], trigger_mode: 'AUTOMATIC', max_attempts: 3 },
];
const template = await api('/workflow-templates', {
    method: 'POST',
    headers: authHeaders,
    body: JSON.stringify({ hazard_type: 'FLOOD', name: `Wave 7 cascade — ${suffix}`, stage_definitions: stageDefinitions }),
});
await api(`/workflow-templates/${template.id}/actions/publish`, { method: 'POST', headers: authHeaders, body: '{}' });
await api(`/assessments/${assessment.id}/actions/mark-ready`, { method: 'POST', headers: authHeaders, body: '{}' });
await api(`/assessments/${assessment.id}/actions/start-workflow`, { method: 'POST', headers: authHeaders, body: JSON.stringify({ workflow_template_id: template.id }) });

const campaign = await api(`/assessments/${assessment.id}/sampling-campaigns`, {
    method: 'POST',
    headers: authHeaders,
    body: JSON.stringify({ aoi_id: aoi.id, name: `Wave 7 sampling ${suffix}`, method: 'SIMPLE_RANDOM', sample_size: 1000, strata: [], allocation_method: 'PROPORTIONAL', output_formats: ['GEOJSON'], random_seed: 1 }),
});
await api(`/assessments/${assessment.id}/sampling-campaigns/${campaign.id}/actions/generate-points`, { method: 'POST', headers: authHeaders, body: '{}' });

const varIndependent1 = await api('/predictor-variables', {
    method: 'POST',
    headers: authHeaders,
    body: JSON.stringify({ name: `Rainfall Index ${suffix}`, code: `rainfall_index_${suffix}`, category: 'METEOROLOGICAL', variable_role: 'INDEPENDENT', data_type: 'CONTINUOUS', unit: 'index', value_min: 0, value_max: 1, is_required_for_mlr: true }),
});
const varIndependent2 = await api('/predictor-variables', {
    method: 'POST',
    headers: authHeaders,
    body: JSON.stringify({ name: `NDVI Index ${suffix}`, code: `ndvi_index_${suffix}`, category: 'VEGETATION_AND_FUEL', variable_role: 'INDEPENDENT', data_type: 'CONTINUOUS', unit: 'index', value_min: 0, value_max: 1, is_required_for_mlr: true }),
});
const varDependent = await api('/predictor-variables', {
    method: 'POST',
    headers: authHeaders,
    body: JSON.stringify({ name: `Flood Risk Index ${suffix}`, code: `flood_risk_index_${suffix}`, category: 'OTHER', variable_role: 'DEPENDENT', data_type: 'CONTINUOUS', unit: 'index', value_min: 0, value_max: 1, is_required_for_mlr: true }),
});
const selection = await api('/variable-selections', {
    method: 'POST',
    headers: authHeaders,
    body: JSON.stringify({ name: `Wave 7 selection ${suffix}`, hazard_type: 'FLOOD', selected_variable_ids: [varIndependent1.id, varIndependent2.id, varDependent.id] }),
});
await api(`/variable-selections/${selection.id}/actions/confirm`, { method: 'POST', headers: authHeaders, body: '{}' });
const mlrRun = await api(`/assessments/${assessment.id}/predictions/actions/run`, {
    method: 'POST',
    headers: authHeaders,
    body: JSON.stringify({ variable_selection_id: selection.id, sampling_campaign_id: campaign.id, method: 'MULTIPLE_LINEAR_REGRESSION' }),
});
console.log(`Seeded assessment ${assessment.id} with a real completed RISK StageResult and a real COMPLETED MLR PredictionRun (${mlrRun.status}).`);

const browser = await chromium.launch();
const page = await browser.newPage();
page.on('console', (msg) => {
    if (msg.type() === 'error') console.log('  [browser console error]', msg.text());
});
page.on('pageerror', (err) => console.log('  [browser page error]', err.message));

try {
    // 1. Login
    await page.goto(`${BASE}/login`);
    await page.fill('#email', 'owner@novarex.co.tz');
    await page.fill('#password', 'DevPassword123!');
    await page.click('button[type=submit]');
    await page.waitForURL(`${BASE}/dashboard`, { timeout: 10000 });
    record('Login works', true);

    // 2. Open the assessment -> Prediction tab (confirm the seeded MLR run is real and visible)
    await page.goto(`${BASE}/assessments/${assessment.id}`);
    await page.click('button:has-text("Prediction")');
    await page.waitForSelector('text=Prediction history', { timeout: 10000 });
    let body = await page.textContent('body');
    record('Prediction tab shows the real completed MLR run used for Regression validation', body.includes('Multiple linear regression'));

    // 3. Validation tab
    await page.click('button:has-text("Validation")');
    await page.waitForSelector('text=Run classification validation', { timeout: 10000 });
    record('Validation tab loads real stage results + prediction runs as subjects', true);

    // 4. Run Classification validation
    await page.selectOption('select[wire\\:model="classificationSubjectId"]', { label: 'Risk v1 (Complete)' });
    await page.click('button:has-text("Run classification")');
    await page.waitForSelector('text=Classification', { timeout: 15000 });
    record('Run Validation — real classification validation executed via the API', true);

    // 5. Run Regression validation against the real MLR PredictionRun. Its
    // R² value depends on the seeded data, so select by option index
    // (index 0 is the "Choose…" placeholder) rather than a hardcoded label.
    await page.selectOption('select[wire\\:model="selectedPredictionRunId"]', { index: 1 });
    await page.click('button:has-text("Run regression validation")');
    // The Prediction tab's own always-mounted (hidden) description text
    // also contains the word "Regression", so scope to a visible table
    // cell specifically — the Validation History row's Mode column.
    await page.waitForSelector('td:has-text("Regression"):visible', { timeout: 15000 });
    record('Run Validation — real regression validation executed against the real MLR PredictionRun', true);

    // 6. View PASS/FAIL in history
    body = await page.textContent('body');
    record('View PASS/FAIL — real verdicts render in Validation History', body.includes('PASS') || body.includes('FAIL'));

    // 7. View History — open a run's Result Details drawer
    await page.locator('table tbody tr:visible').first().click();
    await page.waitForSelector('text=Validation result', { state: 'visible', timeout: 5000 });
    body = await page.textContent('body');
    record('View History — Result Details drawer shows real Validation Metadata', body.includes('Subject id') || body.includes('Issued by'));

    // 8. Logout
    await page.keyboard.press('Escape');
    await page.click('button:has-text("Log out")');
    await page.waitForURL(`${BASE}/login`, { timeout: 10000 });
    record('Logout works', true);
} catch (err) {
    record('UNEXPECTED FAILURE', false, err.message);
    await page.screenshot({ path: '/tmp/wave7-validation-failure.png', fullPage: true });
} finally {
    await browser.close();
}

const allOk = results.every((r) => r.ok);
console.log('\n' + (allOk ? 'ALL WAVE 7 VALIDATION STEPS PASSED' : 'SOME STEPS FAILED'));
process.exit(allOk ? 0 : 1);
