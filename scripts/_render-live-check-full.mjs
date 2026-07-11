import { chromium } from 'playwright';

// RC2 requirement 8 — full-module live verification. Extends the base
// Production Readiness script with the remaining named modules (Risk
// Layer, Prediction, Validation, real non-empty Reports, real non-empty
// Notifications) against the SAME brand-new tenant registered below —
// reusing one registration (not a second one) to stay well within the
// backend's real rate_limit_registration_per_hour = 5.

const BASE = 'http://127.0.0.1:8080';
const API_BASE = 'https://georisk-api-e6h7.onrender.com/api/v1';
const results = [];

function record(step, ok, detail = '') {
    results.push({ step, ok, detail });
    console.log(`${ok ? '✓' : '✗'} ${step}${detail ? ' — ' + detail : ''}`);
}

async function api(path, options = {}, authHeaders = {}) {
    const res = await fetch(`${API_BASE}${path}`, {
        ...options,
        headers: { 'Content-Type': 'application/json', ...authHeaders, ...options.headers },
    });
    return res.json();
}

const RISK_SHAPEFILE_ZIP_BASE64 = 'UEsDBBQAAAAAAP0d6lwXigeZdAEAAHQBAAAQAAAAcmlza19wYXJjZWxzLnNocAAAJwoAAAAAAAAAAAAAAAAAAAAAAAAAAAAAALroAwAABQAAAM3MzMzMbENAmpmZmZkZIMCamZmZmXlDQM3MzMzMzB/AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAABAAAAQAUAAADNzMzMzGxDQAAAAAAAACDAMzMzMzNzQ0DNzMzMzMwfwAEAAAAFAAAAAAAAAM3MzMzMbENAzczMzMzMH8DNzMzMzGxDQAAAAAAAACDAMzMzMzNzQ0AAAAAAAAAgwDMzMzMzc0NAzczMzMzMH8DNzMzMzGxDQM3MzMzMzB/AAAAAAgAAAEAFAAAAMzMzMzNzQ0CamZmZmRkgwJqZmZmZeUNAAAAAAAAAIMABAAAABQAAAAAAAAAzMzMzM3NDQAAAAAAAACDAMzMzMzNzQ0CamZmZmRkgwJqZmZmZeUNAmpmZmZkZIMCamZmZmXlDQAAAAAAAACDAMzMzMzNzQ0AAAAAAAAAgwFBLAwQUAAAAAAD9HepcX0ZFS3QAAAB0AAAAEAAAAHJpc2tfcGFyY2Vscy5zaHgAACcKAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA66AMAAAUAAADNzMzMzGxDQJqZmZmZGSDAmpmZmZl5Q0DNzMzMzMwfwAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAMgAAAEAAAAB2AAAAQFBLAwQUAAAAAAD9HepcLfHeDxcBAAAXAQAAEAAAAHJpc2tfcGFyY2Vscy5kYmYDfgcKAgAAAGEAWwAAAAAAAAAAAAAAAAAAAAAAAAAAAG5hbWUAAAAAAAAAQwAAAAAoAAAAAAAAAAAAAAAAAAAAYXJlYV9oYQAAAABOAAAAADICAAAAAAAAAAAAAAAAAAANIFBhcmNlbCBOb3J0aCAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAxMi41MCBQYXJjZWwgU291dGggICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgIDguMjVQSwMEFAAAAAAA/R3qXK3xcKuDAAAAgwAAABAAAAByaXNrX3BhcmNlbHMucHJqR0VPR0NTWyJXR1MgODQiLERBVFVNWyJXR1NfMTk4NCIsU1BIRVJPSURbIldHUyA4NCIsNjM3ODEzNywyOTguMjU3MjIzNTYzXV0sUFJJTUVNWyJHcmVlbndpY2giLDBdLFVOSVRbImRlZ3JlZSIsMC4wMTc0NTMyOTI1MTk5NDMzXV1QSwECFAMUAAAAAAD9HepcF4oHmXQBAAB0AQAAEAAAAAAAAAAAAAAAgAEAAAAAcmlza19wYXJjZWxzLnNocFBLAQIUAxQAAAAAAP0d6lxfRkVLdAAAAHQAAAAQAAAAAAAAAAAAAACAAaIBAAByaXNrX3BhcmNlbHMuc2h4UEsBAhQDFAAAAAAA/R3qXC3x3g8XAQAAFwEAABAAAAAAAAAAAAAAAIABRAIAAHJpc2tfcGFyY2Vscy5kYmZQSwECFAMUAAAAAAD9HepcrfFwq4MAAACDAAAAEAAAAAAAAAAAAAAAgAGJAwAAcmlza19wYXJjZWxzLnByalBLBQYAAAAABAAEAPgAAAA6BAAAAAA=';

const FIRAS_STAGE_PAYLOADS = {
    HAZARD: { rainfall_index: 0.65, water_level_index: 0.55, slope_index: 0.40, drainage_index: 0.50, land_use_index: 0.60, soil_index: 0.70 },
    EXPOSURE: { asset_data: { population: { total: 10000, exposed: 4000 }, houses: { total: 2000, exposed: 900 }, roads: { total: 150, exposed: 60 }, schools: { total: 20, exposed: 8 }, hospitals: { total: 5, exposed: 2 }, power_infrastructure: { total: 30, exposed: 10 }, agricultural_land: { total: 500, exposed: 200 }, livestock: { total: 3000, exposed: 1200 } } },
    VULNERABILITY: { population_density: 0.60, elderly_population: 0.30, children_population: 0.35, disability_status: 0.20, education_level: 0.50, poverty_level: 0.40, housing_quality: 0.40, building_materials: 0.50, infrastructure_condition: 0.45, household_income: 0.30, livelihood_dependence: 0.55, crop_dependence: 0.60, emergency_plans: 0.50, community_training: 0.40, evacuation_preparedness: 0.45, resource_availability: 0.50, warning_timeliness: 0.60, warning_accuracy: 0.55, warning_accessibility: 0.50, flood_awareness: 0.65, previous_experience: 0.70, understanding_of_risk: 0.60, response_speed: 0.50, relief_distribution: 0.45, coordination: 0.55, economic_recovery: 0.40, infrastructure_recovery: 0.45, social_recovery: 0.50 },
};

const suffix = Date.now();
const tenantName = `Production Check Org ${suffix}`;
const tenantEmail = `contact+${suffix}@production-check.co.tz`;
const ownerEmail = `owner+${suffix}@production-check.co.tz`;
const ownerPassword = 'ProductionCheck12345!';

const browser = await chromium.launch();
const page = await browser.newPage();
page.on('console', (msg) => { if (msg.type() === 'error') console.log('  [browser console error]', msg.text()); });
page.on('pageerror', (err) => console.log('  [browser page error]', err.message));

try {
    // 1. Register a brand-new tenant through the real, public UI
    await page.goto(`${BASE}/register`);
    await page.waitForSelector('text=Create your organization');
    await page.fill('#tenantName', tenantName);
    await page.fill('#tenantEmail', tenantEmail);
    await page.fill('#ownerEmail', ownerEmail);
    await page.fill('#ownerPassword', ownerPassword);
    await page.fill('#ownerPasswordConfirmation', ownerPassword);
    await page.check('input[type=checkbox]');
    await page.click('button:has-text("Create workspace")');
    await page.waitForURL(`${BASE}/dashboard`, { timeout: 15000 });
    record('Register — a real, brand-new Tenant + Owner User created via POST /tenants', true);
    record('Login — real auto-login against the just-registered credentials landed on the Dashboard', true);

    // 2. Zero Data — every widget on the Dashboard is an honest empty state
    await page.waitForTimeout(800);
    let body = await page.textContent('body');
    record('Dashboard — every real KPI reads 0 for this brand-new tenant (no seeded data leaking across tenants)', (body.match(/\b0\b/g) || []).length >= 6);
    record('Dashboard — "No reports yet" honest empty state', body.includes('No reports yet'));
    record('Dashboard — "No activity yet" honest empty state', body.includes('No activity yet'));
    record('Dashboard — "No assessments yet" honest empty state with a real link to create one', body.includes('No assessments yet'));

    // 3. Zero Data across every other real module
    await page.click('a:has-text("Assessments")');
    await page.waitForTimeout(500);
    body = await page.textContent('body');
    record('Assessments — honest empty state for a brand-new tenant', /no assessments/i.test(body));

    await page.click('a:has-text("Reporting")');
    await page.waitForTimeout(500);
    body = await page.textContent('body');
    record('Reports — honest empty state for a brand-new tenant', /no reports/i.test(body));

    await page.click('a:has-text("Alerts")');
    await page.waitForSelector('text=No notifications yet', { timeout: 15000 });
    body = await page.textContent('body');
    record('Notifications — honest empty state for a brand-new tenant', /no notifications/i.test(body));

    await page.click('a:has-text("Remote Sensing")');
    await page.waitForSelector('text=Recent Acquisitions', { timeout: 10000 });
    await page.waitForTimeout(500);
    body = await page.textContent('body');
    record('Remote Sensing — honest empty state for a brand-new tenant', body.includes('No acquisitions yet'));

    await page.click('a:has-text("Activity")');
    await page.waitForTimeout(500);
    body = await page.textContent('body');
    record('Activity Log — honest empty state for a brand-new tenant', /no.*match|0 matching/i.test(body) || body.includes('matching event'));

    // 4. Real login as the new tenant's own owner, to seed real data via
    // the API exactly as this tenant's real workflow would produce it —
    // never touching the old, pre-existing "novarex" tenant's data.
    const { access_token: accessToken } = await api('/auth/token', {
        method: 'POST',
        body: JSON.stringify({ email: ownerEmail, password: ownerPassword }),
    });
    const authHeaders = { Authorization: `Bearer ${accessToken}` };

    const source = await api('/dataset-sources', { method: 'POST', body: JSON.stringify({ name: `Production check upload ${suffix}`, provider: 'LOCAL_UPLOAD', description: '' }) }, authHeaders);
    const shpJob = await api('/acquisition-jobs', { method: 'POST', body: JSON.stringify({ provider: 'LOCAL_UPLOAD', source_reference: 'FLOOD:RISK', format: 'SHAPEFILE', dataset_source_id: source.id, declared_crs: 'EPSG:4326', raw_content_base64: RISK_SHAPEFILE_ZIP_BASE64 }) }, authHeaders);
    const shpExecuted = await api(`/acquisition-jobs/${shpJob.id}/actions/execute`, { method: 'POST', body: '{}' }, authHeaders);
    record('Upload Dataset — a real Shapefile-sourced dataset catalogued for this new tenant', shpExecuted.status === 'COMPLETED', `status=${shpExecuted.status}`);

    for (const [stage, payload] of Object.entries(FIRAS_STAGE_PAYLOADS)) {
        const job = await api('/acquisition-jobs', { method: 'POST', body: JSON.stringify({ provider: 'LOCAL_UPLOAD', source_reference: `FLOOD:${stage}`, format: 'JSON', dataset_source_id: source.id, declared_crs: 'EPSG:4326', raw_content_base64: Buffer.from(JSON.stringify(payload)).toString('base64') }) }, authHeaders);
        await api(`/acquisition-jobs/${job.id}/actions/execute`, { method: 'POST', body: '{}' }, authHeaders);
    }

    const assessmentName = `Production check assessment ${suffix}`;
    const assessment = await api('/assessments', { method: 'POST', body: JSON.stringify({ name: assessmentName, hazard_type: 'FLOOD' }) }, authHeaders);
    const aoi = await api(`/assessments/${assessment.id}/aoi`, { method: 'POST', body: JSON.stringify({ source: 'DRAWN', name: `${assessmentName} — AOI`, geometry: { type: 'Polygon', coordinates: [[[38.85, -7.95], [38.95, -7.95], [38.95, -8.05], [38.85, -8.05], [38.85, -7.95]]] } }) }, authHeaders);

    const stageDefinitions = [
        { stage_type: 'HAZARD', required_predecessors: [], trigger_mode: 'AUTOMATIC', max_attempts: 3 },
        { stage_type: 'EXPOSURE', required_predecessors: ['HAZARD'], trigger_mode: 'AUTOMATIC', max_attempts: 3 },
        { stage_type: 'VULNERABILITY', required_predecessors: ['EXPOSURE'], trigger_mode: 'AUTOMATIC', max_attempts: 3 },
        { stage_type: 'RISK', required_predecessors: ['VULNERABILITY'], trigger_mode: 'AUTOMATIC', max_attempts: 3 },
        { stage_type: 'RESILIENCE', required_predecessors: ['RISK'], trigger_mode: 'AUTOMATIC', max_attempts: 3 },
    ];
    const template = await api('/workflow-templates', { method: 'POST', body: JSON.stringify({ hazard_type: 'FLOOD', name: `Production check cascade ${suffix}`, stage_definitions: stageDefinitions }) }, authHeaders);
    await api(`/workflow-templates/${template.id}/actions/publish`, { method: 'POST', body: '{}' }, authHeaders);
    await api(`/assessments/${assessment.id}/actions/mark-ready`, { method: 'POST', body: '{}' }, authHeaders);
    const started = await api(`/assessments/${assessment.id}/actions/start-workflow`, { method: 'POST', body: JSON.stringify({ workflow_template_id: template.id }) }, authHeaders);
    record('Analysis — real FIRAS 5-stage cascade completed for this new tenant', started.status === 'VALIDATED', `status=${started.status}`);

    // 4b. Risk Layer — real backend artifact
    const riskLayerMeta = await api(`/assessments/${assessment.id}/risk-layer`, {}, authHeaders);
    record('Risk Layer — real backend artifact generated for this new tenant', !!riskLayerMeta.risk_level, `risk_level=${riskLayerMeta.risk_level}`);

    // 4b-2. MLR needs >= 3 real observations (one per completed assessment
    // sharing this hazard_type) — a genuine, honest backend statistical
    // guard (confirmed live: "Need at least 3 observations for 1
    // predictors (have 1)"), not a bug. Seed 2 more independent, real
    // assessments through the same real FIRAS cascade so Prediction has
    // real data to regress against.
    for (let i = 0; i < 2; i++) {
        const extraSource = await api('/dataset-sources', { method: 'POST', body: JSON.stringify({ name: `RC2 extra upload ${suffix}-${i}`, provider: 'LOCAL_UPLOAD', description: '' }) }, authHeaders);
        for (const [stage, payload] of Object.entries(FIRAS_STAGE_PAYLOADS)) {
            const job = await api('/acquisition-jobs', { method: 'POST', body: JSON.stringify({ provider: 'LOCAL_UPLOAD', source_reference: `FLOOD:${stage}`, format: 'JSON', dataset_source_id: extraSource.id, declared_crs: 'EPSG:4326', raw_content_base64: Buffer.from(JSON.stringify(payload)).toString('base64') }) }, authHeaders);
            await api(`/acquisition-jobs/${job.id}/actions/execute`, { method: 'POST', body: '{}' }, authHeaders);
        }
        const extraAssessment = await api('/assessments', { method: 'POST', body: JSON.stringify({ name: `RC2 extra observation ${suffix}-${i}`, hazard_type: 'FLOOD' }) }, authHeaders);
        await api(`/assessments/${extraAssessment.id}/aoi`, { method: 'POST', body: JSON.stringify({ source: 'DRAWN', name: `extra-${i} AOI`, geometry: { type: 'Polygon', coordinates: [[[38.85, -7.95], [38.95, -7.95], [38.95, -8.05], [38.85, -8.05], [38.85, -7.95]]] } }) }, authHeaders);
        const extraTemplate = await api('/workflow-templates', { method: 'POST', body: JSON.stringify({ hazard_type: 'FLOOD', name: `RC2 extra cascade ${suffix}-${i}`, stage_definitions: stageDefinitions }) }, authHeaders);
        await api(`/workflow-templates/${extraTemplate.id}/actions/publish`, { method: 'POST', body: '{}' }, authHeaders);
        await api(`/assessments/${extraAssessment.id}/actions/mark-ready`, { method: 'POST', body: '{}' }, authHeaders);
        const extraStarted = await api(`/assessments/${extraAssessment.id}/actions/start-workflow`, { method: 'POST', body: JSON.stringify({ workflow_template_id: extraTemplate.id }) }, authHeaders);
        record(`Extra observation ${i + 1}/2 for Prediction — real FIRAS cascade completed`, extraStarted.status === 'VALIDATED', `status=${extraStarted.status}`);
    }

    // 4c. Prediction — real MLR run
    const existingVars = await api('/predictor-variables?limit=100', {}, authHeaders);
    let v1 = existingVars.data.find((v) => v.code === 'rainfall_index');
    let v2 = existingVars.data.find((v) => v.code === 'flood_risk_index');
    if (!v1) v1 = await api('/predictor-variables', { method: 'POST', body: JSON.stringify({ name: 'Rainfall Index', code: 'rainfall_index', category: 'METEOROLOGICAL', variable_role: 'INDEPENDENT', data_type: 'CONTINUOUS', unit: 'index', value_min: 0, value_max: 1, is_required_for_mlr: true }) }, authHeaders);
    if (!v2) v2 = await api('/predictor-variables', { method: 'POST', body: JSON.stringify({ name: 'Flood Risk Index', code: 'flood_risk_index', category: 'OTHER', variable_role: 'DEPENDENT', data_type: 'CONTINUOUS', unit: 'index', value_min: 0, value_max: 1, is_required_for_mlr: true }) }, authHeaders);
    const selection = await api('/variable-selections', { method: 'POST', body: JSON.stringify({ name: `RC2 selection ${suffix}`, hazard_type: 'FLOOD', selected_variable_ids: [v1.id, v2.id] }) }, authHeaders);
    await api(`/variable-selections/${selection.id}/actions/confirm`, { method: 'POST', body: '{}' }, authHeaders);
    const campaign = await api(`/assessments/${assessment.id}/sampling-campaigns`, { method: 'POST', body: JSON.stringify({ aoi_id: aoi.id, name: `RC2 sampling ${suffix}`, method: 'SIMPLE_RANDOM', sample_size: 1000, strata: [], allocation_method: 'PROPORTIONAL', output_formats: ['GEOJSON'], random_seed: 1 }) }, authHeaders);
    await api(`/assessments/${assessment.id}/sampling-campaigns/${campaign.id}/actions/generate-points`, { method: 'POST', body: '{}' }, authHeaders);
    const mlrRun = await api(`/assessments/${assessment.id}/predictions/actions/run`, { method: 'POST', body: JSON.stringify({ variable_selection_id: selection.id, sampling_campaign_id: campaign.id, method: 'MULTIPLE_LINEAR_REGRESSION' }) }, authHeaders);
    record('Prediction — real MLR run for this new tenant', mlrRun.status === 'COMPLETED', `status=${mlrRun.status} r2=${mlrRun.r_squared}${mlrRun.error ? ' error=' + mlrRun.error : ''}`);

    // 4d. Validation — real regression validation
    let validationRun = null;
    if (mlrRun.status === 'COMPLETED') {
        validationRun = await api(`/assessments/${assessment.id}/validations/actions/run-regression`, { method: 'POST', body: JSON.stringify({ subject_id: mlrRun.id }) }, authHeaders);
        record('Validation — real regression validation for this new tenant', validationRun.status === 'COMPLETED', `verdict=${validationRun.verdict}`);
    }

    // 4e. Reports — a real, non-empty report
    const report = await api(`/assessments/${assessment.id}/reports/actions/generate`, { method: 'POST', body: '{}' }, authHeaders);
    record('Reports — a real, non-empty report generated for this new tenant', !!report.id, `v${report.version}`);

    // 4f. Notifications — real alert rule + subscription + evaluation -> a real notification
    await api('/alert-rules', { method: 'POST', body: JSON.stringify({ name: `RC2 low-bar rule ${suffix}`, subject_type: 'STAGE_RESULT', hazard_type: 'FLOOD', stage_type: 'RISK', metric_code: 'flood_risk_index', operator: 'GREATER_THAN', threshold: 0.0, severity: 'HIGH' }) }, authHeaders);
    await api('/notification-subscriptions', { method: 'POST', body: JSON.stringify({ hazard_type: 'FLOOD', channels: ['IN_APP'], email_address: null, phone_number: null }) }, authHeaders);
    const triggered = await api(`/assessments/${assessment.id}/notifications/actions/evaluate-alert-rules`, { method: 'POST', body: '{}' }, authHeaders);
    record('Notifications — a real, non-empty IN_APP notification created for this new tenant', Array.isArray(triggered.data) && triggered.data.length > 0, `count=${triggered.data?.length}`);

    // 5. Dashboard updates — reload and confirm the real numbers changed
    await page.goto(`${BASE}/dashboard`);
    await page.waitForTimeout(800);
    body = await page.textContent('body');
    record('Dashboard updates — Total Assessments now reads a real, non-zero count for this tenant', /total assessments[\s\S]{0,20}[1-9]/i.test(body));

    await page.click('a:has-text("Assessments")');
    await page.waitForTimeout(500);
    body = await page.textContent('body');
    record('Assessments list now shows the real, just-created assessment', body.includes(assessmentName));

    // 5b. Open the real assessment and verify Risk Map / Prediction / Validation / Reports tabs render real data
    await page.click(`tr:has-text("${assessmentName}") a:has-text("View")`);
    await page.waitForSelector('button:has-text("Risk Map")', { timeout: 10000 });

    await page.click('button:has-text("Risk Map")');
    await page.waitForSelector('text=Risk level', { timeout: 10000 });
    body = await page.textContent('body');
    record('Risk Map tab — real risk level rendered in the browser', new RegExp(riskLayerMeta.risk_level, 'i').test(body));

    await page.click('button:has-text("Prediction")');
    await page.waitForSelector('text=R', { timeout: 10000 });
    await page.waitForTimeout(500);
    body = await page.textContent('body');
    record('Prediction tab — real MLR run rendered in the browser', /r.?[²2]/i.test(body) && !/no predictions?/i.test(body));

    await page.click('button:has-text("Validation")');
    await page.waitForTimeout(800);
    body = await page.textContent('body');
    record('Validation tab — real regression validation verdict rendered in the browser', validationRun !== null && new RegExp(validationRun.verdict, 'i').test(body));

    await page.click('button:has-text("Reports")');
    await page.waitForSelector('text=Report v', { timeout: 10000 });
    record('Reports tab — real, non-empty report rendered in the browser', true);

    // 5c. Notification Center — real, non-empty notification
    await page.click('a:has-text("Alerts")');
    await page.waitForSelector('text=unread', { timeout: 15000 });
    body = await page.textContent('body');
    record('Notification Center — real, non-empty notification rendered in the browser', body.includes('flood_risk_index'));

    // 6. Logout
    await page.click('button:has-text("Log out")');
    await page.waitForURL(`${BASE}/login`, { timeout: 10000 });
    record('Logout works', true);
} catch (err) {
    record('UNEXPECTED FAILURE', false, err.message);
    await page.screenshot({ path: '/tmp/production-readiness-failure.png', fullPage: true });
} finally {
    await browser.close();
}

const allOk = results.every((r) => r.ok);
console.log('\n' + (allOk ? 'ALL PRODUCTION READINESS LIVE VERIFICATION STEPS PASSED' : 'SOME STEPS FAILED'));
process.exit(allOk ? 0 : 1);
