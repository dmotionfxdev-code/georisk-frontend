import { chromium } from 'playwright';
import fs from 'node:fs';

const BASE = 'http://127.0.0.1:8080';
const results = [];

function record(step, ok, detail = '') {
    results.push({ step, ok, detail });
    console.log(`${ok ? '✓' : '✗'} ${step}${detail ? ' — ' + detail : ''}`);
}

const browser = await chromium.launch();
const page = await browser.newPage();
page.on('console', (msg) => {
    if (msg.type() === 'error') console.log('  [browser console error]', msg.text());
});
page.on('pageerror', (err) => console.log('  [browser page error]', err.message));

try {
    // 1. Login page loads
    await page.goto(`${BASE}/login`);
    await page.waitForSelector('text=Sign in to continue');
    record('Login page loads', true);

    // 2. Log in with the real seeded owner
    await page.fill('#email', 'owner@novarex.co.tz');
    await page.fill('#password', 'DevPassword123!');
    await page.click('button[type=submit]');
    await page.waitForURL(`${BASE}/dashboard`, { timeout: 10000 });
    record('Login redirects to /dashboard', true);

    // 3. Dashboard shell renders
    await page.waitForSelector('text=Executive overview');
    record('Dashboard shell renders', true);

    // 4. Navigate to Assessments
    await page.click('a:has-text("Assessments")');
    await page.waitForURL(`${BASE}/assessments`);
    const rowText = await page.textContent('body');
    const hasRufiji = rowText.includes('Rufiji Basin');
    record('Assessments list shows real seeded data', hasRufiji);

    // 5. Open the assessment detail page
    await page.locator('tr', { hasText: 'Rufiji Basin' }).getByText('View').click();
    await page.waitForURL(/\/assessments\/.+/);
    // Wave 2 restructured this page into tabs (Overview is active by
    // default) — the AOI section itself is unchanged, it just now needs
    // its tab opened first, exactly as a real user would click it.
    await page.click('button:has-text("AOI")');
    await page.waitForSelector('text=Area of Interest');
    record('Assessment detail page renders with AOI section', true);

    // 6. Existing AOI polygon should already be displayed (seeded earlier via curl)
    await page.waitForSelector('.leaflet-container', { timeout: 10000 });
    const hasExistingPolygon = await page.evaluate(() => {
        return document.querySelectorAll('.leaflet-interactive').length > 0;
    });
    record('Existing AOI polygon renders on the map', hasExistingPolygon);

    // 7. Draw a new polygon: click 4 points then double-click to finish. Scoped
    // to the *visible* map — Wave 4 added a second (hidden, Hazard Analysis
    // tab) MapCanvas instance to this same page, so '.leaflet-container'
    // alone is no longer unique.
    await page.click('text=◇ Draw polygon');
    const mapBox = await page.locator('.leaflet-container:visible').boundingBox();
    const points = [
        [mapBox.x + mapBox.width * 0.3, mapBox.y + mapBox.height * 0.3],
        [mapBox.x + mapBox.width * 0.6, mapBox.y + mapBox.height * 0.3],
        [mapBox.x + mapBox.width * 0.6, mapBox.y + mapBox.height * 0.6],
        [mapBox.x + mapBox.width * 0.3, mapBox.y + mapBox.height * 0.6],
    ];
    for (const [x, y] of points) {
        await page.mouse.click(x, y);
        await page.waitForTimeout(150);
    }
    await page.mouse.dblclick(points[0][0] + 5, points[0][1] + 5);
    await page.waitForTimeout(1500); // Livewire round trip to save the AOI

    const savedMessage = await page.textContent('body');
    record('Drawing a polygon saves the AOI via a real Livewire round trip', savedMessage.includes('AOI saved'));

    // 8. Export GeoJSON — verify the download fires and contains real geometry
    const [download] = await Promise.all([
        page.waitForEvent('download'),
        page.click('text=⬇ Export GeoJSON'),
    ]);
    const downloadPath = '/tmp/exported-aoi.geojson';
    await download.saveAs(downloadPath);
    const geojson = JSON.parse(fs.readFileSync(downloadPath, 'utf-8'));
    const validGeojson = geojson.type === 'Feature' && geojson.geometry.type === 'Polygon' && geojson.geometry.coordinates[0].length >= 4;
    record('Export GeoJSON downloads a real, valid GeoJSON Feature', validGeojson, JSON.stringify(geojson.geometry).slice(0, 120));

    // 9. Theme toggle
    await page.click('button[aria-label="Toggle light and dark theme"]');
    const isDark = await page.evaluate(() => document.documentElement.classList.contains('dark'));
    record('Theme toggle flips to dark mode client-side', isDark);

    // 10. Logout
    await page.click('button:has-text("Log out")');
    await page.waitForURL(`${BASE}/login`, { timeout: 10000 });
    record('Logout redirects back to /login', true);

} catch (err) {
    record('UNEXPECTED FAILURE', false, err.message);
    await page.screenshot({ path: '/tmp/golden-path-failure.png', fullPage: true });
} finally {
    await browser.close();
}

const allOk = results.every((r) => r.ok);
console.log('\n' + (allOk ? 'ALL STEPS PASSED' : 'SOME STEPS FAILED'));
process.exit(allOk ? 0 : 1);
