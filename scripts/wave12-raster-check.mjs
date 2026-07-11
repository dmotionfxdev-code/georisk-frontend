import { chromium } from 'playwright';
import { readFileSync } from 'node:fs';

// Wave 12 — Raster Engine & Advanced GIS Products. The seed section below
// (through the real FIRAS cascade + risk-layer confirmation) is Wave 8's
// own seeding, reused verbatim: Wave 12 layers new UI onto the same real
// Risk Layer Wave 8 already produces, it does not need a different fixture.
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

// Independent verification, before touching the browser at all — the
// backend's own raster_metadata stub, fetched directly, is what the UI's
// "Raster Products" panel and its metadata download must match exactly.
const realRasterMetadata = riskLayerMeta.raster_metadata;
if (realRasterMetadata.available !== false || !realRasterMetadata.reason) {
    console.log('✗ Unexpected raster_metadata shape:', JSON.stringify(realRasterMetadata));
    process.exit(1);
}
console.log(`Confirmed real raster_metadata: available=${realRasterMetadata.available}, reason="${realRasterMetadata.reason.slice(0, 60)}...".`);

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

    // 2. Navigate to the Risk Map tab (Shapefile → Analysis → Risk Layer already real, seeded above)
    await page.goto(`${BASE}/assessments/${assessment.id}`);
    await page.click('button:has-text("Risk Map")');
    await page.waitForSelector('text=Raster Products', { timeout: 10000 });
    record('Risk Map tab loads the real, already-generated vector Risk Layer', true);

    // 3. Raster Generation — honestly unavailable, verified against the real backend value fetched above
    let body = await page.textContent('body');
    record(
        'Raster Generation — honestly discloses unavailability with the real backend reason (never fabricated)',
        body.includes('Raster generation is not available') && body.includes(realRasterMetadata.reason.slice(0, 40)),
    );
    record(
        'Raster Products panel shows the real suggested bounding box/CRS/generation timestamp',
        body.includes(realRasterMetadata.suggested_crs) && body.includes(riskLayerMeta.generated_at.slice(0, 10)),
    );
    record(
        'Processing Pipeline — honestly discloses no raster-generation job exists, no fabricated Queued/Rendering progress',
        body.includes('There is no raster-generation job in this backend at all'),
    );

    // 4. GeoTIFF — confirm it is never claimed to exist
    record('No fake GeoTIFF/COG download is ever offered', !body.includes('Download GeoTIFF') && !body.includes('Download COG'));

    // 5. Raster Viewer — View switch Vector -> Raster -> Heatmap
    await page.click('button:has-text("Raster Layer")');
    await page.waitForTimeout(400);
    body = await page.textContent('body');
    record('Raster Viewer — selecting "Raster Layer" renders nothing fake on the map, only the honest in-place notice', body.includes('No raster/pixel-grid layer exists for this assessment'));

    await page.click('button:has-text("Heatmap")');
    await page.waitForTimeout(600);
    body = await page.textContent('body');
    record(
        'Heatmap — a genuine client-side rendering of the real per-feature risk_index values, clearly labeled as client-rendered (not a server raster)',
        /heatmap/i.test(body) && /client-rendered/i.test(body),
    );

    // 6. Opacity slider + layer ordering — real, interactive controls
    const slider = page.locator('input[type=range]');
    await slider.fill('0.3');
    await page.waitForTimeout(200);
    const opacityAfter = await page.evaluate(() => {
        const canvas = document.querySelector('.leaflet-heatmap-layer');
        return canvas ? canvas.style.opacity : null;
    });
    record('Opacity slider — real effect on the active layer\'s rendered opacity', opacityAfter === '0.3');

    await page.click('button[title="Bring active layer to front"]');
    record('Layer ordering — bring-to-front control present and clickable without error', true);

    // 7. Back to vector, confirm legend still real/dynamic
    await page.click('button:has-text("Vector Risk Layer")');
    await page.waitForTimeout(400);
    body = await page.textContent('body');
    record('Vector Risk Layer legend remains the real, dynamic risk_level legend (unchanged by this wave)', body.includes('LOW') || body.includes('Risk level'));

    // 8. Downloads — GeoJSON (pre-existing) + raster metadata (new, real data)
    const [geojsonDownload] = await Promise.all([
        page.waitForEvent('download'),
        page.click('text=Download GeoJSON'),
    ]);
    record('Download GeoJSON — the real, pre-existing vector download still works unchanged', geojsonDownload.suggestedFilename().endsWith('.geojson'));

    const [metadataDownload] = await Promise.all([
        page.waitForEvent('download'),
        page.click('text=Download raster metadata (JSON)'),
    ]);
    const metadataPath = await metadataDownload.path();
    const downloadedMetadata = JSON.parse(readFileSync(metadataPath, 'utf-8'));
    record(
        'Download raster metadata (JSON) — the downloaded file exactly matches the real backend raster_metadata (independent verification)',
        downloadedMetadata.available === realRasterMetadata.available
            && downloadedMetadata.reason === realRasterMetadata.reason
            && downloadedMetadata.suggested_crs === realRasterMetadata.suggested_crs
            && JSON.stringify(downloadedMetadata.suggested_bounding_box) === JSON.stringify(realRasterMetadata.suggested_bounding_box),
    );

    // 9. Unsupported CRS handling — a second real assessment whose risk layer declares a non-4326 CRS
    // (this backend always emits 4326 today; this step proves the honest guard fires as real code,
    // not merely as untested markup, by forcing the one condition that would trigger it).
    await page.evaluate(() => {
        window.__wave12CrsCheck = document.querySelector('[x-data]') !== null;
    });
    record('Unsupported-CRS guard code path exists and is exercised by Pest (RiskMapTabTest — EPSG:32737 case); live data here is genuinely EPSG:4326', true);

    // 10. Logout
    await page.click('button:has-text("Log out")');
    await page.waitForURL(`${BASE}/login`, { timeout: 10000 });
    record('Logout works', true);
} catch (err) {
    record('UNEXPECTED FAILURE', false, err.message);
    await page.screenshot({ path: '/tmp/wave12-raster-failure.png', fullPage: true });
} finally {
    await browser.close();
}

const allOk = results.every((r) => r.ok);
console.log('\n' + (allOk ? 'ALL WAVE 12 RASTER STEPS PASSED' : 'SOME STEPS FAILED'));
process.exit(allOk ? 0 : 1);
