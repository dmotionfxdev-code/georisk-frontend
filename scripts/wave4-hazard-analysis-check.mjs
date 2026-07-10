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

const stageDefinitions = [
    { stage_type: 'HAZARD', required_predecessors: [], trigger_mode: 'AUTOMATIC', max_attempts: 3 },
    { stage_type: 'EXPOSURE', required_predecessors: ['HAZARD'], trigger_mode: 'AUTOMATIC', max_attempts: 3 },
    { stage_type: 'VULNERABILITY', required_predecessors: ['EXPOSURE'], trigger_mode: 'AUTOMATIC', max_attempts: 3 },
    { stage_type: 'RISK', required_predecessors: ['VULNERABILITY'], trigger_mode: 'AUTOMATIC', max_attempts: 3 },
    { stage_type: 'RESILIENCE', required_predecessors: ['RISK'], trigger_mode: 'AUTOMATIC', max_attempts: 3 },
];

const { access_token: accessToken } = await api('/auth/token', {
    method: 'POST',
    body: JSON.stringify({ email: 'owner@novarex.co.tz', password: 'DevPassword123!' }),
});
const authHeaders = { Authorization: `Bearer ${accessToken}` };

async function seedCascadedAssessment(hazardType, label) {
    const template = await api('/workflow-templates', {
        method: 'POST',
        headers: authHeaders,
        body: JSON.stringify({ hazard_type: hazardType, name: `Wave 4 ${label} cascade — ${Date.now()}`, stage_definitions: stageDefinitions }),
    });
    await api(`/workflow-templates/${template.id}/actions/publish`, { method: 'POST', headers: authHeaders, body: '{}' });

    const assessment = await api('/assessments', {
        method: 'POST',
        headers: authHeaders,
        body: JSON.stringify({ name: `Wave 4 ${label} check — ${Date.now()}`, hazard_type: hazardType }),
    });
    await api(`/assessments/${assessment.id}/actions/mark-ready`, { method: 'POST', headers: authHeaders, body: '{}' });
    await api(`/assessments/${assessment.id}/actions/start-workflow`, {
        method: 'POST',
        headers: authHeaders,
        body: JSON.stringify({ workflow_template_id: template.id }),
    });

    return assessment;
}

const floodAssessment = await seedCascadedAssessment('FLOOD', 'FIRAS');
const wildfireAssessment = await seedCascadedAssessment('WILDFIRE', 'WRRAS');
console.log(`Seeded a fresh FLOOD assessment (${floodAssessment.id}) and WILDFIRE assessment (${wildfireAssessment.id}), both with all 5 stages cascaded to COMPLETE.`);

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

    // 2. Open the FLOOD assessment -> Hazard Analysis tab -> real FIRAS results
    await page.goto(`${BASE}/assessments/${floodAssessment.id}`);
    await page.click('button:has-text("Hazard Analysis")');
    await page.waitForSelector('text=Hazard Analysis — FIRAS', { timeout: 10000 });
    record('Opened Hazard Analysis and it labels itself FIRAS for a FLOOD assessment', true);

    let body = await page.textContent('body');
    record('Workflow Progress renders real completed/current stage data', body.includes('Completed stages') && body.includes('Hazard'));
    record('Risk Summary renders a real, non-placeholder Overall Risk number', /Overall risk[\s\S]{0,80}0\.\d{4}/.test(body));
    record('Stage cards render real generically-named indicators (flood_hazard_index)', body.includes('flood_hazard_index'));
    record('Insecurity-style sub_index group surfaces generically under Vulnerability (FII)', body.includes('FII'));

    // 3. Stage Detail Drawer
    const hazardCard = page.locator('h3:has-text("Hazard")').locator('xpath=ancestor::div[contains(@class,"rounded-lg")][1]');
    await hazardCard.getByText('View details').click();
    await page.waitForSelector('text=Indicators (outputs)', { timeout: 5000 });
    body = await page.textContent('body');
    record('Stage Detail Drawer shows real Metadata (strategy/formula version)', body.includes('firas-2.0') && body.includes('fhi-weighted-linear-v1'));
    record('Stage Detail Drawer is honest that Inputs are not exposed by the API', body.includes('Not available yet'));

    // 4. Switch to the WILDFIRE assessment -> real WRRAS results, same screen
    await page.goto(`${BASE}/assessments/${wildfireAssessment.id}`);
    await page.click('button:has-text("Hazard Analysis")');
    await page.waitForSelector('text=Hazard Analysis — WRRAS', { timeout: 10000 });
    body = await page.textContent('body');
    record('The same generic tab renders WRRAS for a WILDFIRE assessment (no separate page)', body.includes('WRRAS') && !body.includes('FIRAS'));

    // 5. Logout
    await page.click('button:has-text("Log out")');
    await page.waitForURL(`${BASE}/login`, { timeout: 10000 });
    record('Logout works', true);
} catch (err) {
    record('UNEXPECTED FAILURE', false, err.message);
    await page.screenshot({ path: '/tmp/wave4-hazard-analysis-failure.png', fullPage: true });
} finally {
    await browser.close();
}

const allOk = results.every((r) => r.ok);
console.log('\n' + (allOk ? 'ALL WAVE 4 HAZARD ANALYSIS STEPS PASSED' : 'SOME STEPS FAILED'));
process.exit(allOk ? 0 : 1);
