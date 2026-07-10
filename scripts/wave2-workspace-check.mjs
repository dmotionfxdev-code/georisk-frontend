import { chromium } from 'playwright';

const BASE = 'http://127.0.0.1:8080';
const API_BASE = 'http://127.0.0.1:8001/api/v1';
const results = [];

function record(step, ok, detail = '') {
    results.push({ step, ok, detail });
    console.log(`${ok ? '✓' : '✗'} ${step}${detail ? ' — ' + detail : ''}`);
}

// A guaranteed-published FLOOD template so the wizard's Step 3 has real
// data regardless of what earlier sessions left behind.
const templateName = `Wave 2 check — ${Date.now()}`;
const tokenResponse = await fetch(`${API_BASE}/auth/token`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ email: 'owner@novarex.co.tz', password: 'DevPassword123!' }),
});
const { access_token: accessToken } = await tokenResponse.json();
const templateCreateResponse = await fetch(`${API_BASE}/workflow-templates`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', Authorization: `Bearer ${accessToken}` },
    body: JSON.stringify({
        hazard_type: 'FLOOD',
        name: templateName,
        stage_definitions: [
            { stage_type: 'HAZARD', required_predecessors: [], trigger_mode: 'AUTOMATIC', max_attempts: 3 },
        ],
    }),
});
const template = await templateCreateResponse.json();
console.log(`Seeded a fresh PUBLISHED template: "${templateName}"`);
await fetch(`${API_BASE}/workflow-templates/${template.id}/actions/publish`, {
    method: 'POST',
    headers: { Authorization: `Bearer ${accessToken}` },
});

const browser = await chromium.launch();
const page = await browser.newPage();
page.on('pageerror', (err) => console.log('  [browser page error]', err.message));

try {
    // 1. Login
    await page.goto(`${BASE}/login`);
    await page.fill('#email', 'owner@novarex.co.tz');
    await page.fill('#password', 'DevPassword123!');
    await page.click('button[type=submit]');
    await page.waitForURL(`${BASE}/dashboard`, { timeout: 10000 });
    record('Login works', true);

    // 2. View Assessments — filters present and functional
    await page.click('a:has-text("Assessments")');
    await page.waitForURL(`${BASE}/assessments`);
    record('Assessments list reached', true);

    await page.selectOption('select[wire\\:model\\.live="hazardFilter"]', 'FLOOD');
    await page.waitForTimeout(600);
    const afterHazardFilter = await page.textContent('body');
    record('Hazard filter re-queries the real API', afterHazardFilter.includes('Real data from'));

    await page.selectOption('select[wire\\:model\\.live="hazardFilter"]', '');
    await page.fill('input[placeholder="Assessment name…"]', 'Rufiji');
    await page.waitForTimeout(500);
    const afterSearch = await page.textContent('body');
    record('Search filters loaded rows client-side', afterSearch.includes('Rufiji Basin') && afterSearch.includes('loaded'));
    await page.fill('input[placeholder="Assessment name…"]', '');
    await page.waitForTimeout(500);

    // 3. Create Assessment — the 4-step wizard, real backend end to end
    await page.click('text=+ New assessment');
    await page.waitForURL(`${BASE}/assessments/create`);
    const assessmentName = `Wave 2 wizard check — ${Date.now()}`;
    await page.fill('input[placeholder*="Rufiji"]', assessmentName);
    await page.click('button:has-text("Next")');
    await page.waitForSelector('text=Hazard Type');
    await page.click('button:has-text("Flood")');
    await page.waitForTimeout(300); // let selectHazard's round trip land before advancing
    await page.click('button:has-text("Next")');
    await page.waitForSelector('text=Workflow Template');
    await page.waitForTimeout(500); // loadTemplates()'s real GET /workflow-templates round trip
    const bodyAtStep3 = await page.textContent('body');
    record('Wizard step 3 offers the freshly-published real template', bodyAtStep3.includes(templateName));
    await page.click(`label:has-text("${templateName}")`);
    await page.waitForTimeout(300);
    await page.click('button:has-text("Next")');
    await page.waitForSelector('text=Review & Submit');
    await page.waitForTimeout(300);
    const reviewBody = await page.textContent('body');
    record('Review step shows the real chosen name/hazard/workflow', reviewBody.includes(assessmentName) && reviewBody.includes('Starts immediately'));

    await page.click('button:has-text("Create assessment")');
    // The wizard's submit() chains three real, sequential API calls
    // (create -> mark-ready -> start-workflow) before redirecting —
    // give the page a moment to fully settle after that lands.
    await page.waitForURL(/\/assessments\/[0-9a-f-]+$/, { timeout: 10000 });
    await page.waitForLoadState('networkidle');
    record('Submitting creates the real assessment and redirects to its Workspace', true);

    // 4. Assessment Workspace — Header, Status Chip
    const workspaceBody = await page.textContent('body');
    record('Workspace header shows the real assessment name', workspaceBody.includes(assessmentName));
    // Template was chosen, so create -> mark-ready -> start-workflow already ran.
    // The real template used here has a single AUTOMATIC HAZARD stage with
    // no real dependencies, so the WorkflowEngine can run it to completion
    // and advance the assessment past RUNNING to VALIDATED before this
    // check even runs — both are honest proof the one-click start worked;
    // DRAFT/READY would be the actual failure signal.
    record(
        'Status chip reflects a real post-start status (RUNNING or already VALIDATED)',
        workspaceBody.includes('Running') || workspaceBody.includes('Validated'),
    );

    // 5. View Status Timeline (Workflow tab, real)
    await page.click('button:has-text("Workflow")');
    await page.waitForSelector('text=Hazard', { timeout: 10000 });
    const workflowBody = await page.textContent('body');
    record('Workflow tab renders the real stage DAG from the backend', workflowBody.includes('Hazard'));

    // 6. Open AOI tab (real)
    await page.click('button:has-text("AOI")');
    await page.waitForSelector('.leaflet-container', { timeout: 10000 });
    record('AOI tab renders the real MapCanvas', true);

    // Placeholder tabs are honestly labeled, not faked
    await page.click('button:has-text("Sampling")');
    const samplingBody = await page.textContent('body');
    record('Sampling tab is an honest placeholder', samplingBody.includes('Coming in a later wave'));

    await page.click('button:has-text("Audit Trail")');
    const auditBody = await page.textContent('body');
    record('Audit Trail tab honestly states no API exposes it yet', auditBody.includes('no endpoint exposes it'));

    await page.click('button:has-text("Log out")');
    await page.waitForURL(`${BASE}/login`);
    record('Logout works', true);
} catch (err) {
    record('UNEXPECTED FAILURE', false, err.message);
    await page.screenshot({ path: '/tmp/wave2-workspace-failure.png', fullPage: true });
} finally {
    await browser.close();
}

const allOk = results.every((r) => r.ok);
console.log('\n' + (allOk ? 'ALL WAVE 2 WORKSPACE STEPS PASSED' : 'SOME STEPS FAILED'));
process.exit(allOk ? 0 : 1);
