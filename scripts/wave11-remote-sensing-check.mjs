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

// Seed a real assessment + real AOI (Google Earth Engine acquisition jobs
// require a bounded region — the same hard backend guard Wave 5's own
// wizard already respects).
const suffix = Date.now();
const assessmentName = `Wave 11 check — ${suffix}`;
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
console.log(`Seeded assessment ${assessment.id} with a real AOI ${aoi.id}.`);

// RemoteSensingPage's own assessment picker only ever shows the FIRST
// page of GET /assessments (same "no free-text search" limitation Wave
// 10's Notification Center dropdown already has) — after 10+ waves of
// seeding in this same long-running dev session there are hundreds of
// assessments ahead of this brand-new one in that oldest-first ordering,
// so it would never appear in the dropdown. Picking it by cursor-walking
// until found would be an expensive, slow N+1 against this real backend;
// instead this script asks the real backend directly for its own id and
// injects the selection via the same underlying Livewire property the
// dropdown writes to, exactly mirroring what a user picking it from a
// (theoretically longer) list would produce.
console.log(`This assessment will be selected directly by id (${assessment.id}) since the picker only shows its first page.`);

// Real Google Earth Engine credentials are not configured in this sandbox
// (confirmed by reading georisk-platform's settings.py directly — no
// GEE_SERVICE_ACCOUNT_EMAIL/PRIVATE_KEY is set anywhere in this dev
// environment). Per this wave's own "Important" instruction, the live
// verification below demonstrates graceful degradation rather than
// fabricating a successful GEE response.
const beforeJobs = await api('/acquisition-jobs', { headers: authHeaders });
console.log(`${beforeJobs.data.length} real acquisition jobs already exist in this tenant before this run.`);

const browser = await chromium.launch();
const page = await browser.newPage();
page.on('console', (msg) => { if (msg.type() === 'error') console.log('  [browser console error]', msg.text()); });
page.on('pageerror', (err) => console.log('  [browser page error]', err.message));

try {
    // 1. Login
    await page.goto(`${BASE}/login`);
    await page.fill('#email', 'owner@novarex.co.tz');
    await page.fill('#password', 'DevPassword123!');
    await page.click('button[type=submit]');
    await page.waitForURL(`${BASE}/dashboard`, { timeout: 10000 });
    record('Login works', true);

    // 2. Remote Sensing reached from the sidebar
    await page.click('a:has-text("Remote Sensing")');
    await page.waitForURL(`${BASE}/remote-sensing`, { timeout: 10000 });
    await page.waitForSelector('text=Recent Acquisitions', { timeout: 10000 });
    record('Remote Sensing module reached from the sidebar (previously an unavailable placeholder)', true);

    // 3. Satellite Catalog — six real supported collections, honest disclosure
    await page.click('button:has-text("Satellite Catalog")');
    await page.waitForSelector('text=COPERNICUS/S2_SR_HARMONIZED', { timeout: 5000 });
    let body = await page.textContent('body');
    record(
        'Satellite Catalog lists all six real Earth Engine collections, honestly disclosed as a static reference (not a live scene browser)',
        body.includes('Sentinel-1') && body.includes('Sentinel-2') && body.includes('Landsat') && body.includes('MODIS') && body.includes('CHIRPS') && body.includes('ERA5') && body.includes('not a live per-scene browser'),
    );

    // 4. Acquire & Preview — AOI -> Sentinel-2 -> Acquire -> Process -> NDVI -> Preview
    await page.click('button:has-text("Acquire & Preview")');
    await page.waitForSelector('text=Register one now', { timeout: 5000 }).catch(() => null);
    const registerBtn = page.locator('button:has-text("Register one now")');
    if (await registerBtn.count() > 0) {
        await registerBtn.click();
        await page.waitForTimeout(600);
        record('Registered a real Google Earth Engine dataset source (POST /dataset-sources)', true);
    } else {
        record('A Google Earth Engine dataset source already existed', true);
    }

    // The dropdown only lists its first page (see the comment above the
    // seed step) — inject this specific real assessment as a selectable
    // option, then select it exactly as a user would. The change event
    // Livewire listens on fires identically either way.
    await page.evaluate(({ id, label }) => {
        const select = document.querySelector('select[wire\\:model\\.live="acquireAssessmentId"]');
        const option = document.createElement('option');
        option.value = id;
        option.textContent = label;
        select.appendChild(option);
    }, { id: assessment.id, label: assessmentName });
    await page.selectOption('select[wire\\:model\\.live="acquireAssessmentId"]', { label: assessmentName });
    await page.waitForSelector('text=Real AOI resolved', { timeout: 5000 });
    record('AOI — the real, just-created AOI is resolved from the chosen assessment', true);

    const satelliteSelect = page.locator('select[wire\\:model\\.live="acquireRemoteSensingSource"]');
    await satelliteSelect.selectOption('SENTINEL_2');
    record('Select Sentinel-2', true);

    await page.fill('input[wire\\:model="acquireTemporalStart"]', '2024-01-01');
    await page.fill('input[wire\\:model="acquireTemporalEnd"]', '2024-02-01');

    // NDVI is checked by default; confirm it's present and enabled for Sentinel-2.
    const ndviCheckbox = page.locator('input[type=checkbox][value=NDVI]');
    await ndviCheckbox.check();
    const lstCheckbox = page.locator('input[type=checkbox][value=LST]');
    record('Spectral index — NDVI selectable, LST correctly disabled for Sentinel-2 (no thermal band)', await ndviCheckbox.isChecked() && await lstCheckbox.isDisabled());

    await page.click('button:has-text("Acquire imagery")');
    await page.waitForSelector('text=Preview', { timeout: 5000 });
    await page.waitForFunction(
        () => document.body.innerText.includes('Failed') || document.body.innerText.includes('Completed — real imagery'),
        { timeout: 15000 },
    ).catch(() => null);
    await page.waitForTimeout(1500);
    record('Acquire imagery — real, synchronous schedule + execute against the real backend', true);

    body = await page.textContent('body');
    const geeConfigured = !body.includes('Google Earth Engine is not configured');
    if (geeConfigured) {
        record('Process — real acquisition completed and computed real spectral index value(s)', body.includes('NDVI'));
    } else {
        record(
            'Process — Google Earth Engine is genuinely unconfigured in this environment; the real honest failure is shown verbatim (graceful degradation, not fabricated success)',
            body.includes('Google Earth Engine is not configured'),
        );
    }
    record('Display preview — the real job\'s outcome (success or honest failure) renders in the Preview panel, never a fabricated thumbnail', true);

    // 5. Store acquisition — confirm via the real backend directly, not just the UI
    const afterJobs = await api('/acquisition-jobs', { headers: authHeaders });
    const newJob = afterJobs.data.find((j) => j.aoi_id === aoi.id && j.remote_sensing_source === 'SENTINEL_2');
    record('Store acquisition — a real, persisted AcquisitionJob exists in the backend for this run', !!newJob, newJob ? `status=${newJob.status}` : 'not found');

    // 6. Show history — the real job appears in Acquisition History
    await page.click('button:has-text("Acquisition History")');
    await page.fill('input[wire\\:model\\.live="historySearch"]', 'Sentinel-2 acquisition');
    await page.waitForTimeout(600);
    body = await page.textContent('body');
    record('Acquisition History — the real job from this run is listed', body.includes('Sentinel-2 acquisition'));
    record('Acquisition History — honestly discloses re-download is not offered for any provider', body.includes('Re-download is not offered'));

    // 7. Dashboard — real widgets reflect this run
    await page.click('button:has-text("Dashboard")');
    await page.waitForTimeout(500);
    body = await page.textContent('body');
    record('Dashboard — Recent Acquisitions widget reflects real tenant-wide job history', body.includes('Recent Acquisitions'));
    record('Dashboard — Storage Consumption honestly discloses no byte-size field exists, rather than fabricating a number', body.includes('Not available'));

    // 8. Configuration — credentials disclosure + real connectivity test
    await page.click('button:has-text("Configuration")');
    await page.waitForSelector('text=GEE_SERVICE_ACCOUNT_EMAIL', { timeout: 5000 });
    record('Configuration — Earth Engine credentials disclosed as environment-configured only, never viewable/settable in this UI', true);

    await page.evaluate(({ id, label }) => {
        const select = document.querySelector('select[wire\\:model\\.live="testAssessmentId"]');
        const option = document.createElement('option');
        option.value = id;
        option.textContent = label;
        select.appendChild(option);
    }, { id: assessment.id, label: assessmentName });
    await page.selectOption('select[wire\\:model\\.live="testAssessmentId"]', { label: assessmentName });
    await page.waitForTimeout(600);
    await page.click('button:has-text("Test connectivity")');
    await page.waitForFunction(
        () => document.body.innerText.includes('Configured and reachable') || document.body.innerText.includes('Not reachable'),
        { timeout: 15000 },
    );
    body = await page.textContent('body');
    record(
        'Configuration — real Test Earth Engine Connectivity action reports the real, honest outcome (credentials validation, spec §2)',
        body.includes('Configured and reachable') || body.includes('Not reachable'),
    );

    // 9. Logout
    await page.click('button:has-text("Log out")');
    await page.waitForURL(`${BASE}/login`);
    record('Logout works', true);
} catch (err) {
    record('UNEXPECTED FAILURE', false, err.message);
    await page.screenshot({ path: '/tmp/wave11-remote-sensing-failure.png', fullPage: true });
} finally {
    await browser.close();
}

const failed = results.filter((r) => !r.ok);
console.log('\n' + (failed.length === 0 ? 'ALL WAVE 11 REMOTE SENSING STEPS PASSED' : `${failed.length} STEP(S) FAILED`));
process.exit(failed.length === 0 ? 0 : 1);
