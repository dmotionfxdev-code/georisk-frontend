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

// Seed real predictor variables (idempotent-ish: unique codes per run),
// a fresh assessment with an AOI and a GENERATED sampling campaign — the
// prerequisites RunPredictionHandler's own real guards require.
const suffix = Date.now();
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

const assessmentName = `Wave 6 check — ${suffix}`;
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
const campaign = await api(`/assessments/${assessment.id}/sampling-campaigns`, {
    method: 'POST',
    headers: authHeaders,
    body: JSON.stringify({ aoi_id: aoi.id, name: `Wave 6 sampling ${suffix}`, method: 'SIMPLE_RANDOM', sample_size: 1000, strata: [], allocation_method: 'PROPORTIONAL', output_formats: ['GEOJSON'], random_seed: 1 }),
});
await api(`/assessments/${assessment.id}/sampling-campaigns/${campaign.id}/actions/generate-points`, { method: 'POST', headers: authHeaders, body: '{}' });
console.log(`Seeded 3 predictor variables, assessment ${assessment.id} with a GENERATED sampling campaign.`);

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

    // 2. Open the assessment -> Prediction tab
    await page.goto(`${BASE}/assessments/${assessment.id}`);
    await page.click('button:has-text("Prediction")');
    await page.waitForSelector('text=Variable selection', { timeout: 10000 });
    record('Prediction tab loads real predictor variables + sampling campaigns', true);

    let body = await page.textContent('body');
    record('Real predictor variables render, never invented ones', body.includes(`Rainfall Index ${suffix}`) && body.includes(`NDVI Index ${suffix}`) && body.includes(`Flood Risk Index ${suffix}`));

    // 3. Select Variables + confirm
    await page.fill('input[placeholder*="Flood MLR"]', `Wave 6 selection ${suffix}`);
    // Click each of the three seeded variables' own checkboxes by their labels' text.
    for (const name of [`Rainfall Index ${suffix}`, `NDVI Index ${suffix}`, `Flood Risk Index ${suffix}`]) {
        await page.locator('label', { hasText: name }).locator('input[type=checkbox]').check();
    }
    await page.click('button:has-text("Confirm selection")');
    await page.waitForSelector('text=Confirmed', { timeout: 10000 });
    record('Select Variables — real VariableSelection created and confirmed via the API', true);

    // 4. Run Correlation
    await page.selectOption('select[wire\\:model="selectedCampaignId"]', { label: `Wave 6 sampling ${suffix} (1000 samples)` });
    await page.click('button:has-text("Run correlation")');
    await page.waitForSelector('text=pair(s) computed', { timeout: 15000 });
    record('Run Correlation — real Pearson correlation pairs computed via the API', true);

    // 5. Run MLR
    await page.click('button:has-text("Run MLR")');
    await page.waitForSelector('text=R² =', { timeout: 15000 });
    record('Run MLR — real regression metrics computed via the API', true);

    // 6. View Results — open the most recent run's drawer. Every other
    // tab's own tables (AOI version history, sampling campaigns, ...)
    // are also always-mounted (hidden via x-show, not unmounted), so
    // scope to the currently *visible* table's rows.
    await page.locator('table tbody tr:visible').first().click();
    await page.waitForSelector('text=Prediction result', { state: 'visible', timeout: 5000 });
    body = await page.textContent('body');
    record('View Results — Result Details drawer shows real model metadata + metrics', body.includes('mlr-ols-v1') && body.includes('Coefficients'));
    await page.keyboard.press('Escape');
    await page.waitForSelector('text=Prediction result', { state: 'hidden', timeout: 5000 });

    // 7. View Prediction History — both runs listed
    body = await page.textContent('body');
    record('View Prediction History — both the correlation and MLR runs are listed', body.includes('Pearson correlation') && body.includes('Multiple linear regression'));

    // 8. Logout
    await page.click('button:has-text("Log out")');
    await page.waitForURL(`${BASE}/login`, { timeout: 10000 });
    record('Logout works', true);
} catch (err) {
    record('UNEXPECTED FAILURE', false, err.message);
    await page.screenshot({ path: '/tmp/wave6-prediction-failure.png', fullPage: true });
} finally {
    await browser.close();
}

const allOk = results.every((r) => r.ok);
console.log('\n' + (allOk ? 'ALL WAVE 6 PREDICTION STEPS PASSED' : 'SOME STEPS FAILED'));
process.exit(allOk ? 0 : 1);
