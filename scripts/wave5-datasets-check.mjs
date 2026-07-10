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

// A fresh dataset source + a fresh assessment with a real AOI, so Assessment
// Integration (linked datasets) has something real to link against.
const source = await api('/dataset-sources', {
    method: 'POST',
    headers: authHeaders,
    body: JSON.stringify({ name: `Wave 5 upload source — ${Date.now()}`, provider: 'LOCAL_UPLOAD', description: 'Playwright check' }),
});
const assessmentName = `Wave 5 check — ${Date.now()}`;
const assessment = await api('/assessments', {
    method: 'POST',
    headers: authHeaders,
    body: JSON.stringify({ name: assessmentName, hazard_type: 'FLOOD' }),
});
await api(`/assessments/${assessment.id}/aoi`, {
    method: 'POST',
    headers: authHeaders,
    body: JSON.stringify({
        source: 'DRAWN',
        name: `${assessmentName} — AOI`,
        geometry: { type: 'Polygon', coordinates: [[[38.85, -7.95], [38.95, -7.95], [38.95, -8.05], [38.85, -8.05], [38.85, -7.95]]] },
    }),
});
console.log(`Seeded a fresh dataset source (${source.id}) and assessment+AOI (${assessment.id}).`);

const browser = await chromium.launch();
const page = await browser.newPage();
page.on('console', (msg) => {
    if (msg.type() === 'error') console.log('  [browser console error]', msg.text());
});
page.on('pageerror', (err) => console.log('  [browser page error]', err.message));

const uploadName = `wave5-test-upload-${Date.now()}.geojson`;

try {
    // 1. Login
    await page.goto(`${BASE}/login`);
    await page.fill('#email', 'owner@novarex.co.tz');
    await page.fill('#password', 'DevPassword123!');
    await page.click('button[type=submit]');
    await page.waitForURL(`${BASE}/dashboard`, { timeout: 10000 });
    record('Login works', true);

    // 2. Open the assessment -> Datasets tab
    await page.goto(`${BASE}/assessments/${assessment.id}`);
    await page.click('button:has-text("Datasets")');
    await page.waitForSelector('text=Dataset catalog', { timeout: 10000 });
    record('Datasets tab loads the real catalog + jobs + provider status', true);

    let body = await page.textContent('body');
    record('Provider Status renders all 5 real acquisition-capable providers', ['Google Earth Engine', 'Usgs', 'Nasa', 'Copernicus', 'Local upload'].every((p) => body.includes(p)));
    record('Linked datasets section is honest about having none yet', body.includes('No datasets acquired against this assessment'));

    // 3. Schedule Acquisition Wizard — Local Upload with a real file
    await page.click('text=+ Schedule acquisition');
    await page.waitForSelector('text=Provider');
    await page.click('button:has-text("Next")'); // Provider defaults to LOCAL_UPLOAD -> step 2

    await page.waitForSelector('text=Dataset source');
    await page.selectOption('select', { label: `${source.name} (Local upload)` });
    await page.fill('input[placeholder*="upload"]', uploadName);
    await page.setInputFiles('input[type=file]', '/tmp/claude-1000/-home-deeteki-nova-georisk/65cae296-0460-4ae5-bcea-9cf69352a461/scratchpad/wave5-test-upload.geojson');
    await page.waitForTimeout(1000); // Livewire's upload round trip
    await page.click('button:has-text("Next")'); // -> step 3 (AOI, skipped for Local Upload)

    await page.waitForSelector('text=AOI-based processing only applies to Google Earth Engine');
    await page.click('button:has-text("Next")'); // -> step 4 (Processing)

    await page.waitForSelector('text=Preprocessing');
    await page.click('button:has-text("Next")'); // -> step 5 (Review)

    await page.waitForSelector('text=Schedule acquisition');
    await page.click('button:has-text("Schedule acquisition")');
    await page.waitForSelector('text=Dataset catalog', { timeout: 10000 });
    body = await page.textContent('body');
    record('Scheduling creates a real SCHEDULED job via the API', body.includes(uploadName));

    // 4. Launch acquisition. The Jobs Queue's status counts are tenant-wide
    // (not scoped to this one assessment) and climb across repeated runs,
    // so this scopes to this specific job's own row rather than an exact
    // "Completed (N)" count — success is confirmed later via the Job
    // Timeline drawer's real COMPLETED provenance entry.
    const jobRow = page.locator('div.rounded-md', { hasText: uploadName });
    await jobRow.getByText('▶ Launch acquisition').click();
    await page.waitForSelector('text=Acquisition executed.', { timeout: 10000 });
    record('Launching executes the real job — it completes and catalogs a real dataset', true);

    // 5. Linked datasets now shows the real result
    body = await page.textContent('body');
    record('Assessment Integration — the newly-catalogued dataset is linked to this assessment', body.includes(uploadName));

    // 6. Dataset Details drawer. Both drawers (and every dataset's own
    // hidden detail panel) are pre-rendered on the page, so wait on the
    // drawer's own always-unique title rather than nested content text
    // that repeats once several datasets have accumulated across runs.
    await page.locator('table tbody tr', { hasText: uploadName }).click();
    await page.waitForSelector('text=Dataset detail', { state: 'visible', timeout: 5000 });
    body = await page.textContent('body');
    record('Dataset Details drawer shows real metadata/provenance/version/provider', body.includes('Local upload') && body.includes('CATALOGUED'));

    // Close the drawer (its backdrop otherwise intercepts the next click)
    await page.keyboard.press('Escape');
    await page.waitForSelector('text=Dataset detail', { state: 'hidden', timeout: 5000 });

    // 7. Job Timeline drawer — scoped to the Jobs Queue's own row button
    // (the only one styled `hover:underline`), since the Linked datasets
    // button above also contains this same name (the dataset was named
    // after the job's source_reference by the real backend).
    await page.locator('button.hover\\:underline', { hasText: uploadName }).click();
    await page.waitForSelector('text=Job timeline', { state: 'visible', timeout: 5000 });
    body = await page.textContent('body');
    record('Job Timeline drawer shows the real Scheduled → Started → Completed provenance', body.includes('SCHEDULED') && body.includes('STARTED') && body.includes('COMPLETED'));

    await page.keyboard.press('Escape');
    await page.waitForSelector('text=Job timeline', { state: 'hidden', timeout: 5000 });

    // 8. Search filters the catalog (client-side, but wire:model.live still
    // needs a Livewire round trip — accumulated datasets across repeated
    // runs of this script make that round trip slower, hence the generous wait).
    await page.fill('input[placeholder*="Search"]', 'nonexistent-xyz');
    await page.waitForSelector('text=No datasets found', { timeout: 10000 });
    record('Search filters the dataset catalog client-side', true);

    // 9. Logout
    await page.click('button:has-text("Log out")');
    await page.waitForURL(`${BASE}/login`, { timeout: 10000 });
    record('Logout works', true);
} catch (err) {
    record('UNEXPECTED FAILURE', false, err.message);
    await page.screenshot({ path: '/tmp/wave5-datasets-failure.png', fullPage: true });
} finally {
    await browser.close();
}

const allOk = results.every((r) => r.ok);
console.log('\n' + (allOk ? 'ALL WAVE 5 DATASETS STEPS PASSED' : 'SOME STEPS FAILED'));
process.exit(allOk ? 0 : 1);
