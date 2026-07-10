import { chromium } from 'playwright';

const BASE = 'http://127.0.0.1:8080';
const API_BASE = 'http://127.0.0.1:8001/api/v1';
const results = [];

function record(step, ok, detail = '') {
    results.push({ step, ok, detail });
    console.log(`${ok ? '✓' : '✗'} ${step}${detail ? ' — ' + detail : ''}`);
}

// A fresh assessment with no AOI yet — proves the whole Wave 3 flow works
// from a cold start rather than riding on state earlier scripts left behind.
const assessmentName = `Wave 3 check — ${Date.now()}`;
const tokenResponse = await fetch(`${API_BASE}/auth/token`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ email: 'owner@novarex.co.tz', password: 'DevPassword123!' }),
});
const { access_token: accessToken } = await tokenResponse.json();
const assessmentCreateResponse = await fetch(`${API_BASE}/assessments`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', Authorization: `Bearer ${accessToken}` },
    body: JSON.stringify({ name: assessmentName, hazard_type: 'FLOOD' }),
});
const assessment = await assessmentCreateResponse.json();
console.log(`Seeded a fresh assessment with no AOI: "${assessmentName}"`);

const browser = await chromium.launch();
const page = await browser.newPage();
page.on('console', (msg) => {
    if (msg.type() === 'error') console.log('  [browser console error]', msg.text());
});
page.on('pageerror', (err) => console.log('  [browser page error]', err.message));

async function drawPolygonAt(offsetFraction) {
    const mapBox = await page.locator('.leaflet-container').first().boundingBox();
    await page.click('text=◇ Draw polygon');
    const points = [
        [mapBox.x + mapBox.width * (0.2 + offsetFraction), mapBox.y + mapBox.height * 0.2],
        [mapBox.x + mapBox.width * (0.5 + offsetFraction), mapBox.y + mapBox.height * 0.2],
        [mapBox.x + mapBox.width * (0.5 + offsetFraction), mapBox.y + mapBox.height * 0.5],
        [mapBox.x + mapBox.width * (0.2 + offsetFraction), mapBox.y + mapBox.height * 0.5],
    ];
    for (const [x, y] of points) {
        await page.mouse.click(x, y);
        await page.waitForTimeout(150);
    }
    await page.mouse.dblclick(points[0][0] + 5, points[0][1] + 5);
    await page.waitForTimeout(1500); // Livewire round trip to save the AOI
}

try {
    // 1. Login
    await page.goto(`${BASE}/login`);
    await page.fill('#email', 'owner@novarex.co.tz');
    await page.fill('#password', 'DevPassword123!');
    await page.click('button[type=submit]');
    await page.waitForURL(`${BASE}/dashboard`, { timeout: 10000 });
    record('Login works', true);

    // 2. Open the freshly-seeded assessment directly
    await page.goto(`${BASE}/assessments/${assessment.id}`);
    await page.waitForSelector(`text=${assessmentName}`);
    record('Opened the fresh assessment (no AOI yet)', true);

    // 3. AOI tab — Create AOI
    await page.click('button:has-text("AOI")');
    await page.waitForSelector('text=Area of Interest');
    await page.waitForSelector('.leaflet-container', { timeout: 10000 });
    record('AOI tab renders MapCanvas', true);

    await drawPolygonAt(0);
    let body = await page.textContent('body');
    record('Create AOI — drawing the first polygon saves version 1', body.includes('AOI saved — version 1.'));

    // 4. Edit/Replace AOI — drawing again creates version 2, not a mutation of version 1
    await drawPolygonAt(0.15);
    body = await page.textContent('body');
    record('Edit/Replace AOI — drawing again saves version 2', body.includes('AOI saved — version 2.'));

    // 5. AOI Details/Metadata panel — real geometry stats from the just-saved AOI
    record('AOI Details/Metadata panel shows real geometry stats', body.includes('Area') && body.includes('km²') && body.includes('Perimeter'));

    // 6. AOI Version History — both versions listed, exactly one Active
    await page.waitForSelector('text=Version history', { timeout: 10000 });
    body = await page.textContent('body');
    record('AOI Version History shows v1 (superseded) and v2 (active)', body.includes('v1') && body.includes('v2') && body.includes('Superseded') && body.includes('Active'));

    // 7. Compare Versions — select both, verify the compare map appears
    const checkboxes = page.locator('table tbody input[type=checkbox]');
    await checkboxes.nth(0).click();
    await checkboxes.nth(1).click();
    await page.waitForTimeout(500);
    body = await page.textContent('body');
    record('Compare Versions renders a compare-mode map for the two selected versions', body.includes('Comparing v'));

    // 8. Sampling tab — Create Sampling Campaign
    await page.click('button:has-text("Sampling")');
    await page.waitForSelector('text=Sampling campaigns');
    await page.click('text=+ New campaign');
    await page.waitForSelector('text=Basic Info & Method');
    record('Sampling wizard opens once an AOI exists', true);

    await page.fill('input[placeholder*="Flood exposure"]', 'Wave 3 sampling check');
    await page.click('button:has-text("Next")');
    await page.waitForSelector('text=Sample size');
    // The real bounds allow 1,000-5,000 — use the floor so the browser
    // isn't asked to paint 5,000 individual circleMarkers, which is slow
    // enough in headless Chromium to make the later visibility check flaky.
    await page.fill('input[type=number]', '1000');
    await page.click('button:has-text("Next")');
    await page.waitForSelector('text=Review');
    await page.click('button:has-text("Create campaign")');
    await page.waitForTimeout(1000);
    body = await page.textContent('body');
    record('Creating the campaign lands on its Details view via the real API', body.includes('Wave 3 sampling check'));

    // 9. Generate sample points, then view them on the map. The AOI tab's
    // (and, since Wave 4, the Hazard Analysis tab's) own map is still in
    // the DOM (hidden via x-show, not unmounted), so scope to the
    // *visible* .leaflet-container — the currently-active Sampling tab's
    // map — rather than a positional first()/last(), which broke once a
    // later wave's tab added yet another always-mounted MapCanvas after
    // this one in DOM order. Rendering 5000 circleMarkers blocks the main
    // thread for a real while, so the toast (which auto-dismisses after
    // 6s) is too transient to assert on reliably here — the persistent
    // "Generated" status pill is the honest signal.
    await page.click('button:has-text("Generate sample points")');
    await page.waitForSelector('text=Generated', { timeout: 30000 });
    await page.locator('.leaflet-container:visible').waitFor({ state: 'visible', timeout: 30000 });
    await page.waitForTimeout(2000);
    const hasSamplePoints = await page.locator('.leaflet-container:visible').locator('.leaflet-interactive').count() > 0;
    record('View Sample Points on Map — real generated points render via MapCanvas sampling mode', hasSamplePoints);

    // 10. Logout
    await page.click('button:has-text("Log out")');
    await page.waitForURL(`${BASE}/login`, { timeout: 10000 });
    record('Logout works', true);
} catch (err) {
    record('UNEXPECTED FAILURE', false, err.message);
    await page.screenshot({ path: '/tmp/wave3-geospatial-failure.png', fullPage: true });
} finally {
    await browser.close();
}

const allOk = results.every((r) => r.ok);
console.log('\n' + (allOk ? 'ALL WAVE 3 GEOSPATIAL STEPS PASSED' : 'SOME STEPS FAILED'));
process.exit(allOk ? 0 : 1);
