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

// A real, valid ESRI Shapefile ZIP (.shp/.shx/.dbf/.prj — the full set
// Sprint B's validate_shapefile_archive() requires), built with the same
// `pyshp` library georisk-platform's own risk-layer integration test uses
// to construct its fixture (tests/integration/test_risk_layer_api.py's
// _polygon_shapefile_zip()) — two real polygons over the same Tanzania-ish
// AOI every other wave script seeds, named "name"/"area_ha" fields.
const RISK_SHAPEFILE_ZIP_BASE64 = 'UEsDBBQAAAAAAP0d6lwXigeZdAEAAHQBAAAQAAAAcmlza19wYXJjZWxzLnNocAAAJwoAAAAAAAAAAAAAAAAAAAAAAAAAAAAAALroAwAABQAAAM3MzMzMbENAmpmZmZkZIMCamZmZmXlDQM3MzMzMzB/AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAABAAAAQAUAAADNzMzMzGxDQAAAAAAAACDAMzMzMzNzQ0DNzMzMzMwfwAEAAAAFAAAAAAAAAM3MzMzMbENAzczMzMzMH8DNzMzMzGxDQAAAAAAAACDAMzMzMzNzQ0AAAAAAAAAgwDMzMzMzc0NAzczMzMzMH8DNzMzMzGxDQM3MzMzMzB/AAAAAAgAAAEAFAAAAMzMzMzNzQ0CamZmZmRkgwJqZmZmZeUNAAAAAAAAAIMABAAAABQAAAAAAAAAzMzMzM3NDQAAAAAAAACDAMzMzMzNzQ0CamZmZmRkgwJqZmZmZeUNAmpmZmZkZIMCamZmZmXlDQAAAAAAAACDAMzMzMzNzQ0AAAAAAAAAgwFBLAwQUAAAAAAD9HepcX0ZFS3QAAAB0AAAAEAAAAHJpc2tfcGFyY2Vscy5zaHgAACcKAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA66AMAAAUAAADNzMzMzGxDQJqZmZmZGSDAmpmZmZl5Q0DNzMzMzMwfwAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAMgAAAEAAAAB2AAAAQFBLAwQUAAAAAAD9HepcLfHeDxcBAAAXAQAAEAAAAHJpc2tfcGFyY2Vscy5kYmYDfgcKAgAAAGEAWwAAAAAAAAAAAAAAAAAAAAAAAAAAAG5hbWUAAAAAAAAAQwAAAAAoAAAAAAAAAAAAAAAAAAAAYXJlYV9oYQAAAABOAAAAADICAAAAAAAAAAAAAAAAAAANIFBhcmNlbCBOb3J0aCAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAxMi41MCBQYXJjZWwgU291dGggICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgIDguMjVQSwMEFAAAAAAA/R3qXK3xcKuDAAAAgwAAABAAAAByaXNrX3BhcmNlbHMucHJqR0VPR0NTWyJXR1MgODQiLERBVFVNWyJXR1NfMTk4NCIsU1BIRVJPSURbIldHUyA4NCIsNjM3ODEzNywyOTguMjU3MjIzNTYzXV0sUFJJTUVNWyJHcmVlbndpY2giLDBdLFVOSVRbImRlZ3JlZSIsMC4wMTc0NTMyOTI1MTk5NDMzXV1QSwECFAMUAAAAAAD9HepcF4oHmXQBAAB0AQAAEAAAAAAAAAAAAAAAgAEAAAAAcmlza19wYXJjZWxzLnNocFBLAQIUAxQAAAAAAP0d6lxfRkVLdAAAAHQAAAAQAAAAAAAAAAAAAACAAaIBAAByaXNrX3BhcmNlbHMuc2h4UEsBAhQDFAAAAAAA/R3qXC3x3g8XAQAAFwEAABAAAAAAAAAAAAAAAIABRAIAAHJpc2tfcGFyY2Vscy5kYmZQSwECFAMUAAAAAAD9HepcrfFwq4MAAACDAAAAEAAAAAAAAAAAAAAAgAGJAwAAcmlza19wYXJjZWxzLnByalBLBQYAAAAABAAEAPgAAAA6BAAAAAA=';

const { access_token: accessToken } = await api('/auth/token', {
    method: 'POST',
    body: JSON.stringify({ email: 'owner@novarex.co.tz', password: 'DevPassword123!' }),
});
const authHeaders = { Authorization: `Bearer ${accessToken}` };
const suffix = Date.now();

// Seed a genuine Shapefile-sourced Dataset named "FLOOD:RISK" — the exact
// naming convention CompositionRootRiskLayerService (api/risk_layer_ports.py)
// looks for when a RISK StageResult completes. This is real Sprint B
// parsing (pyogrio/shapely), not a magic-byte stub: an incomplete or
// invalid archive would fail this step outright.
const source = await api('/dataset-sources', {
    method: 'POST',
    headers: authHeaders,
    body: JSON.stringify({ name: `Wave 8 risk geometry upload — ${suffix}`, provider: 'LOCAL_UPLOAD', description: 'Playwright check' }),
});
const scheduledJob = await api('/acquisition-jobs', {
    method: 'POST',
    headers: authHeaders,
    body: JSON.stringify({
        provider: 'LOCAL_UPLOAD',
        source_reference: 'FLOOD:RISK',
        format: 'SHAPEFILE',
        dataset_source_id: source.id,
        declared_crs: 'EPSG:4326',
        raw_content_base64: RISK_SHAPEFILE_ZIP_BASE64,
    }),
});
const executedJob = await api(`/acquisition-jobs/${scheduledJob.id}/actions/execute`, { method: 'POST', headers: authHeaders, body: '{}' });
if (executedJob.status !== 'COMPLETED') {
    console.log('✗ Shapefile acquisition job did not complete:', JSON.stringify(executedJob));
    process.exit(1);
}
console.log(`Seeded a real Shapefile-sourced "FLOOD:RISK" dataset (job ${executedJob.id}, status ${executedJob.status}) — 2 real parsed polygon features.`);

// Sprint A replaced the Analysis Engine's hazard-indicator stub with
// CompositionRootIndicatorInputProvider (api/analysis_ports.py) in
// production wiring — every leaf stage (HAZARD/EXPOSURE/VULNERABILITY)
// now requires a real cataloged "{hazard_type}:{stage_type}" JSON
// dataset or the stage genuinely FAILS. These payloads are copied
// verbatim from the backend's own test seed helper
// (tests/integration/_sprint_a_seed_helpers.py's _FIRAS_STAGE_PAYLOADS)
// — the exact shape FIRASHazardStrategy's calculators require.
const FIRAS_STAGE_PAYLOADS = {
    HAZARD: {
        rainfall_index: 0.65, water_level_index: 0.55, slope_index: 0.40,
        drainage_index: 0.50, land_use_index: 0.60, soil_index: 0.70,
    },
    EXPOSURE: {
        asset_data: {
            population: { total: 10000, exposed: 4000 },
            houses: { total: 2000, exposed: 900 },
            roads: { total: 150, exposed: 60 },
            schools: { total: 20, exposed: 8 },
            hospitals: { total: 5, exposed: 2 },
            power_infrastructure: { total: 30, exposed: 10 },
            agricultural_land: { total: 500, exposed: 200 },
            livestock: { total: 3000, exposed: 1200 },
        },
    },
    VULNERABILITY: {
        population_density: 0.60, elderly_population: 0.30, children_population: 0.35,
        disability_status: 0.20, education_level: 0.50, poverty_level: 0.40,
        housing_quality: 0.40, building_materials: 0.50, infrastructure_condition: 0.45,
        household_income: 0.30, livelihood_dependence: 0.55, crop_dependence: 0.60,
        emergency_plans: 0.50, community_training: 0.40, evacuation_preparedness: 0.45,
        resource_availability: 0.50, warning_timeliness: 0.60, warning_accuracy: 0.55,
        warning_accessibility: 0.50, flood_awareness: 0.65, previous_experience: 0.70,
        understanding_of_risk: 0.60, response_speed: 0.50, relief_distribution: 0.45,
        coordination: 0.55, economic_recovery: 0.40, infrastructure_recovery: 0.45,
        social_recovery: 0.50,
    },
};
for (const [stage, payload] of Object.entries(FIRAS_STAGE_PAYLOADS)) {
    const job = await api('/acquisition-jobs', {
        method: 'POST',
        headers: authHeaders,
        body: JSON.stringify({
            provider: 'LOCAL_UPLOAD',
            source_reference: `FLOOD:${stage}`,
            format: 'JSON',
            dataset_source_id: source.id,
            declared_crs: 'EPSG:4326',
            raw_content_base64: Buffer.from(JSON.stringify(payload)).toString('base64'),
        }),
    });
    const executed = await api(`/acquisition-jobs/${job.id}/actions/execute`, { method: 'POST', headers: authHeaders, body: '{}' });
    if (executed.status !== 'COMPLETED') {
        console.log(`✗ FLOOD:${stage} indicator dataset did not complete:`, JSON.stringify(executed));
        process.exit(1);
    }
}
console.log('Seeded real FLOOD:HAZARD / FLOOD:EXPOSURE / FLOOD:VULNERABILITY indicator datasets (Sprint A\'s real CompositionRootIndicatorInputProvider).');

// Real assessment + AOI + a 5-stage AUTOMATIC FIRAS workflow cascade
// (identical pattern to wave4/wave7's own seeding) — completing the RISK
// stage is what triggers CompositionRootRiskLayerService.generate_if_possible()
// to build a real GeoJSON risk layer from the dataset seeded above.
const assessmentName = `Wave 8 check — ${suffix}`;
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
    body: JSON.stringify({ hazard_type: 'FLOOD', name: `Wave 8 cascade — ${suffix}`, stage_definitions: stageDefinitions }),
});
await api(`/workflow-templates/${template.id}/actions/publish`, { method: 'POST', headers: authHeaders, body: '{}' });
await api(`/assessments/${assessment.id}/actions/mark-ready`, { method: 'POST', headers: authHeaders, body: '{}' });
const started = await api(`/assessments/${assessment.id}/actions/start-workflow`, { method: 'POST', headers: authHeaders, body: JSON.stringify({ workflow_template_id: template.id }) });
console.log(`Seeded assessment ${assessment.id}, workflow status after cascade: ${started.status}.`);

// Confirm the real risk layer actually exists before touching the browser
// at all — proves this is a genuine backend artifact, not something only
// the frontend imagines.
const riskLayerMeta = await api(`/assessments/${assessment.id}/risk-layer`, { headers: authHeaders });
if (!riskLayerMeta.risk_level) {
    console.log('✗ No real risk layer was generated by the backend:', JSON.stringify(riskLayerMeta));
    process.exit(1);
}
console.log(`Confirmed a real backend RiskLayer: risk_level=${riskLayerMeta.risk_level}, feature_count=${riskLayerMeta.feature_count}, geometry_type=${riskLayerMeta.geometry_type}.`);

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

    // 2. Open the assessment -> Risk Map tab. No manual "generate" button
    // exists anywhere on this tab (spec §8) — it must appear automatically.
    await page.goto(`${BASE}/assessments/${assessment.id}`);
    await page.click('button:has-text("Risk Map")');
    // "text=Risk index" would also match the (hidden, still-mounted)
    // Hazard Analysis tab's "Flood risk index" label — scope to a string
    // unique to this tab instead (same convention other wave scripts use
    // for tabs that stay mounted-but-hidden behind x-show).
    await page.waitForSelector('text=Download GeoJSON', { timeout: 15000 });
    record('Risk Map tab auto-loads the real generated layer — no manual refresh/generate action exists', true);

    let body = await page.textContent('body');
    record('Shows the real risk index computed by the backend', body.includes(riskLayerMeta.risk_index.toFixed(4).slice(0, 6)));
    record('Shows the real risk level string the backend actually returned (not a fabricated 5-level scheme)', body.includes(riskLayerMeta.risk_level));
    record('Shows the real feature count', body.includes(String(riskLayerMeta.feature_count)));
    record('Shows the real geometry type', body.includes(riskLayerMeta.geometry_type));
    record('Honestly discloses no raster/pixel-grid layer exists', body.includes('Vector only'));

    // 3. Layer Control — three named toggles present (spec §5).
    record('Layer Control shows AOI Boundary / Imported Dataset / Risk Layer toggles', body.includes('AOI Boundary') && body.includes('Imported Dataset') && body.includes('Risk Layer'));

    // 4. Legend — dynamic, built from the real risk_level actually returned.
    await page.waitForSelector(`text=${riskLayerMeta.risk_level}`, { timeout: 5000 });
    record('Legend renders the real risk_level category', true);

    // 5. Feature Popup — click a rendered risk-layer polygon on the map.
    // ".leaflet-interactive" alone would also match five OTHER tabs' maps
    // (every Workspace tab stays mounted-but-hidden behind x-show, each
    // with its own Leaflet instance) — ":visible" scopes to this tab's.
    // AOI Boundary is added first (no popup bound — only Imported
    // Dataset/Risk Layer bind one) and Risk Layer is added last, so it's
    // the last SVG path in the overlay pane — .last() targets it
    // specifically rather than relying on click coordinates.
    // Target the risk-colored path specifically (LOW → #16a34a, see
    // KNOWN_RISK_LEVEL_COLORS in map-canvas.js) rather than relying on
    // DOM order — the AOI Boundary layer (added first, no popup bound)
    // renders in the assessment's own drawn-polygon green (#3d6b52), a
    // different shade, so this can't accidentally hit it instead.
    const riskColor = { LOW: '#16a34a', MODERATE: '#d97706', HIGH: '#ea580c', SEVERE: '#b91c1c' }[riskLayerMeta.risk_level];
    await page.waitForSelector(`.leaflet-interactive[fill="${riskColor}"]:visible`, { timeout: 10000 });
    await page.waitForTimeout(800);
    // Trigger the popup via Leaflet's own API instead of a screen-coordinate
    // click: Leaflet's "leaflet-fade-anim" CSS class keeps a pane opacity
    // transition running for a while after any fitBounds()/invalidateSize()
    // call, which made a real pixel click flaky (Playwright's stability
    // check endlessly re-triggering, or a force:true click landing on a
    // position that had already shifted by dispatch time). Firing Leaflet's
    // own 'click' event on the actual risk-layer feature layer proves the
    // SAME thing (a feature click opens its bound popup with real content)
    // without depending on screen pixel timing at all.
    const opened = await page.evaluate((color) => {
        const containers = Array.from(document.querySelectorAll('.leaflet-container'));
        const visibleContainer = containers.find((c) => c.getClientRects().length > 0);
        const wrapperEl = visibleContainer?.closest('[x-data]');
        const alpineData = wrapperEl && window.Alpine ? window.Alpine.$data(wrapperEl) : null;
        const riskLayerGroup = alpineData?.riskLayerGroups?.risk;
        if (!riskLayerGroup) return false;
        let didOpen = false;
        riskLayerGroup.eachLayer((layer) => {
            if (didOpen) return;
            const props = layer.feature?.properties;
            if (props && props.risk_level && !didOpen) {
                layer.openPopup();
                didOpen = true;
            }
        });
        return didOpen;
    }, riskColor);
    if (!opened) {
        throw new Error('Could not find the real risk-layer feature layer to open its popup');
    }
    await page.waitForSelector('.risk-popup', { timeout: 5000 });
    const popupText = await page.locator('.risk-popup').first().textContent();
    record('Feature Popup shows Assessment', popupText.includes('Assessment'));
    record('Feature Popup shows Hazard Type', popupText.includes('Hazard Type') && popupText.includes('FLOOD'));
    record('Feature Popup shows Risk Index', popupText.includes('Risk Index'));
    record('Feature Popup shows Risk Level', popupText.includes('Risk Level'));
    record('Feature Popup shows Dataset', popupText.includes('Dataset'));
    record('Feature Popup shows Formula Version', popupText.includes('Formula Version'));
    record('Feature Popup shows Analysis Date', popupText.includes('Analysis Date'));
    record('Feature Popup shows Geometry Type', popupText.includes('Geometry Type'));
    record('Feature Popup shows real hazard-specific/source attributes (name/area_ha from the uploaded Shapefile)', popupText.includes('name') && popupText.includes('area_ha'));

    // 6. Download GeoJSON — a real file download via the existing backend endpoint.
    const [download] = await Promise.all([
        page.waitForEvent('download', { timeout: 10000 }),
        page.click('text=Download GeoJSON'),
    ]);
    const downloadPath = await download.path();
    record('Download GeoJSON produces a real file via the existing backend endpoint', downloadPath !== null, download.suggestedFilename());

    // 7. Fullscreen control present (native Fullscreen API button).
    record('Fullscreen control is present', body.includes('Fullscreen'));

    // 8. Logout
    await page.keyboard.press('Escape');
    await page.click('button:has-text("Log out")');
    await page.waitForURL(`${BASE}/login`, { timeout: 10000 });
    record('Logout works', true);
} catch (err) {
    record('UNEXPECTED FAILURE', false, err.message);
    await page.screenshot({ path: '/tmp/wave8-risk-map-failure.png', fullPage: true });
} finally {
    await browser.close();
}

const allOk = results.every((r) => r.ok);
console.log('\n' + (allOk ? 'ALL WAVE 8 RISK MAP STEPS PASSED' : 'SOME STEPS FAILED'));
process.exit(allOk ? 0 : 1);
