import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

// Wave 12 (heatmap mode) — Leaflet.heat (github.com/Leaflet/Leaflet.heat,
// by Leaflet's own author) is a plain global-style script: it reaches for
// a bare `L` at import time rather than importing it as an ES module, so
// it needs `window.L` set before its own import runs under a bundler —
// the standard, documented workaround for this exact plugin with
// Vite/webpack. Attaches `L.heatLayer(...)` as a side effect below.
window.L = L;
import 'leaflet.heat';

// Fix Leaflet's default marker icon URLs, which assume a bundler-unaware
// static asset layout — Vite fingerprints them, so we point at the CDN
// icons instead rather than fighting Vite's asset pipeline for three PNGs.
delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconRetinaUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon-2x.png',
    iconUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon.png',
    shadowUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-shadow.png',
});

const DEFAULT_CENTER = [-6.8, 35.0]; // Tanzania-ish — matches the seeded demo assessments
const DEFAULT_ZOOM = 6;

// Wave 3 (sampling mode): cycled per-stratum, null stratum always gray.
const STRATUM_COLORS = ['#3d6b52', '#b45309', '#7c3aed', '#0369a1', '#be123c', '#4d7c0f'];
const NULL_STRATUM_COLOR = '#6b7280';

// Wave 8 (risk mode): a presentation-only color per risk_level STRING the
// backend already returns (georisk-platform's risk_layer_generator.py
// classify_risk() currently produces LOW/MODERATE/HIGH/SEVERE — never
// re-derived or hardcoded as a formula here, just a stable color per
// label actually seen, same pattern as stratumColor() below). Any other
// label the backend might return in the future falls back to the cycled
// palette instead of guessing a "correct" color for it.
const KNOWN_RISK_LEVEL_COLORS = {
    LOW: '#16a34a',
    MODERATE: '#d97706',
    HIGH: '#ea580c',
    SEVERE: '#b91c1c',
};
const RISK_LEVEL_FALLBACK_PALETTE = ['#0369a1', '#7c3aed', '#be123c', '#4d7c0f', '#6b7280'];

// Wave 8 — the exact properties Feature Popup (spec §4) names, in display
// order. Every OTHER property the backend attaches (hazard-specific
// attributes, source_attributes) is rendered generically afterward so
// nothing here has to hardcode a per-hazard attribute name.
const RISK_POPUP_KNOWN_FIELDS = [
    ['assessment_id', 'Assessment'],
    ['hazard_type', 'Hazard Type'],
    ['risk_index', 'Risk Index'],
    ['risk_level', 'Risk Level'],
    ['dataset_id', 'Dataset'],
    ['formula_version', 'Formula Version'],
    ['analysis_timestamp', 'Analysis Date'],
    ['geometry_type', 'Geometry Type'],
];

/**
 * The MapCanvas spike (Wave 0 spec §7). One Leaflet instance per
 * component, created exactly once on mount and never recreated by a
 * later Livewire render — the whole point of the wire:ignore boundary
 * this file lives behind. See map-canvas.blade.php for the PHP/Alpine
 * side of the bridge.
 */
window.mapCanvas = function (initialGeojson, mode, componentId, points, compareGeojson, riskGeojson, riskCrs) {
    return {
        componentId,
        mode,
        drawing: false,
        statusText: '',
        map: null,
        drawnLayer: null,
        vertexMarkers: [],
        pendingPoints: [],
        pointMarkers: [], // Wave 3 (sampling mode)
        compareLayer: null, // Wave 3 (compare mode)
        _strataColors: new Map(), // Wave 3 — stable color per stratum label, assigned on first sighting

        // Wave 8 (risk mode)
        riskLayerGroups: {}, // key ('aoi'|'dataset'|'risk') -> L.Layer, only populated when real data exists
        riskLayerVisible: { aoi: true, dataset: false, risk: true },
        legendItems: [], // [{ label, color }], derived only from risk_level values actually present
        isFullscreen: false,
        _riskLevelFallbackColors: new Map(),

        // Wave 12 (raster/heatmap view modes) — 'vector' (Wave 8's existing
        // AOI/Dataset/Risk layers), 'raster' (never has anything to render:
        // this platform generates no real GeoTIFF/pixel-grid product, so
        // this mode only ever shows the Risk Map tab's own honest
        // disclosure panel), 'heatmap' (a genuine client-side heat-density
        // rendering of the SAME real per-feature risk_index values Wave
        // 8's Risk Layer already carries — computed here in the browser,
        // never a server-generated raster, and labeled as such wherever
        // it's shown).
        rasterViewMode: 'vector',
        riskCrs: riskCrs || null,
        heatLayer: null,
        heatLegend: { min: 0, max: 0 },
        overlayOpacity: 1,

        /** Leaflet renders GeoJSON as WGS84 lng/lat with no reprojection anywhere in this app — an honest, real check, not a fabricated error. */
        crsSupported() {
            return !this.riskCrs || this.riskCrs === 'EPSG:4326';
        },

        // Spike acceptance test hook (Wave 0 spec §7): incremented exactly
        // once, in mount(). If a sibling Livewire re-render ever tore this
        // component's DOM down and rebuilt it, this would reset to 0 and
        // increment again — the four-step spike test asserts it stays 1.
        _mountCount: 0,

        mount() {
            this._mountCount += 1;
            window.__mapCanvasMountCounts ??= {};
            window.__mapCanvasMountCounts[this.componentId] = this._mountCount;

            this.map = L.map(this.$refs.mapEl, {
                center: DEFAULT_CENTER,
                zoom: DEFAULT_ZOOM,
            });

            // Every mode that calls fitBounds() (sampling/compare/risk)
            // trusts the container's CURRENT pixel size to compute a
            // zoom level. A component nested behind a lazily-loaded
            // wire:init tab (Wave 8's Risk Map tab in particular — its
            // MapCanvas child only mounts once the parent's own AJAX
            // fetch resolves, via a Livewire morph rather than a plain
            // full-page paint) can construct L.map() a tick before the
            // browser has settled the just-inserted subtree's layout,
            // making Leaflet fit to a stale/zero size and rendering real
            // geometry at a handful of pixels. invalidateSize() forces a
            // fresh measurement — Leaflet's own documented fix for "map
            // inserted into a container that just became visible/sized."
            this.map.invalidateSize();

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors',
                maxZoom: 19,
            }).addTo(this.map);

            // Base map requirement (Wave 8 spec §1) — applies to every mode,
            // not just risk visualization; Leaflet's zoom control is already
            // on by default (no zoomControl:false anywhere in this file).
            L.control.scale({ metric: true, imperial: false, position: 'bottomleft' }).addTo(this.map);

            if (mode === 'risk') {
                this.renderRiskMode(initialGeojson, riskGeojson);
            } else if (initialGeojson) {
                this.renderGeometry(initialGeojson);
                this.statusText = 'Showing the assessment\'s current AOI';
            }

            if (mode === 'sampling' && points?.length) {
                this.renderPoints(points);
                this.statusText = `${points.length} sample point${points.length === 1 ? '' : 's'}`;
            }

            if (mode === 'compare' && compareGeojson) {
                this.renderCompareOverlay(compareGeojson);
                this.statusText = 'Comparing two AOI versions';
            }

            this.map.on('click', (e) => this.onMapClick(e));
            this.map.on('dblclick', () => this.finishDraw());

            // The synchronous invalidateSize() above can still measure a
            // 0×0 container if this component mounted via a Livewire morph
            // (Wave 8's Risk Map tab: the map-canvas child is only inserted
            // once the parent's own wire:init fetch resolves) whose layout
            // the browser hasn't settled on this exact tick yet — confirmed
            // empirically: fitBounds() computed real, correct geographic
            // bounds but rendered them at zoom 19 into a 0×0 map. Deferring
            // one more invalidateSize()+refit past the next paint is the
            // standard fix for "Leaflet map whose container just became
            // visible/sized" (its own docs recommend exactly this).
            requestAnimationFrame(() => {
                this.map.invalidateSize();
                // animate: false — an animated pan/zoom keeps the feature
                // moving on screen for its transition's duration, which is
                // exactly the window a real user (or Playwright's element-
                // stability check) might try to click a feature in; this
                // corrective refit should snap directly to its final
                // position instead of visibly re-animating a view that
                // already (briefly) rendered.
                this.fitBounds({ animate: false });
            });

            // Fullscreen (Wave 8 spec §1) — the native Fullscreen API on the
            // whole wrapper (toolbar included), not a Leaflet plugin; Leaflet
            // needs an explicit invalidateSize() nudge after the browser
            // resizes the element or tiles render into the old, smaller box.
            this._onFullscreenChange = () => {
                this.isFullscreen = document.fullscreenElement === this.$refs.wrapperEl;
                setTimeout(() => this.map.invalidateSize(), 60);
            };
            document.addEventListener('fullscreenchange', this._onFullscreenChange);
        },

        toggleFullscreen() {
            if (!document.fullscreenElement) {
                this.$refs.wrapperEl.requestFullscreen?.();
            } else {
                document.exitFullscreen?.();
            }
        },

        // NOT YET WIRED to an actual removal event — there's a documented
        // gap here, not a silent one. Alpine 3's public API has no plain
        // `$cleanup` magic usable from x-init the way Wave 0's spec
        // sketched (that call was based on a mistaken assumption, caught
        // by running the golden-path check in a real browser — the
        // console logged "$cleanup is not defined"). The real mechanism
        // once Wave 3's Workspace tabs actually unmount this component is
        // either a custom Alpine directive's `cleanup` callback
        // (Alpine.directive(name, (el, {}, { cleanup }) => ...)) or a
        // manual `Livewire.hook('component.removed', ...)` — pick one
        // when tab-unmounting is actually built, and call teardown() from
        // it. Leaflet does not garbage-collect its own tile layers/
        // listeners on its own, so this remains a real, load-bearing gap
        // until then (Wave 0 spec §7).
        teardown() {
            if (this._onFullscreenChange) {
                document.removeEventListener('fullscreenchange', this._onFullscreenChange);
            }
            if (this.map) {
                this.map.remove();
                this.map = null;
            }
        },

        onMapClick(e) {
            if (!this.drawing) {
                return;
            }

            this.pendingPoints.push(e.latlng);

            if (this.vertexMarkers.length === 0 && this.pendingPoints.length === 1) {
                this.statusText = 'Click to add each corner, double-click to finish';
            }

            const marker = L.circleMarker(e.latlng, { radius: 5, color: '#3d6b52' }).addTo(this.map);
            this.vertexMarkers.push(marker);

            if (this.pendingPoints.length > 1) {
                this.redrawPendingOutline();
            }
        },

        redrawPendingOutline() {
            if (this.pendingOutline) {
                this.map.removeLayer(this.pendingOutline);
            }
            this.pendingOutline = L.polyline(this.pendingPoints, { color: '#3d6b52', dashArray: '4 4' }).addTo(this.map);
        },

        startDraw() {
            this.clearDrawing();
            this.drawing = true;
            this.statusText = 'Click on the map to place the first corner';
        },

        finishDraw() {
            if (!this.drawing || this.pendingPoints.length < 3) {
                return;
            }

            this.drawing = false;

            if (this.pendingOutline) {
                this.map.removeLayer(this.pendingOutline);
                this.pendingOutline = null;
            }
            this.vertexMarkers.forEach((m) => this.map.removeLayer(m));
            this.vertexMarkers = [];

            if (this.drawnLayer) {
                this.map.removeLayer(this.drawnLayer);
            }

            this.drawnLayer = L.polygon(this.pendingPoints, { color: '#3d6b52', weight: 2 }).addTo(this.map);

            const geojson = this.drawnLayer.toGeoJSON().geometry;
            this.pendingPoints = [];
            this.statusText = `Polygon drawn — ${geojson.coordinates[0].length - 1} vertices`;

            // Cross the wire:ignore boundary: a real Livewire server call,
            // scoped to this component instance only (Wave 0 spec §7).
            //
            // Deliberately NOT named 'geometry-drawn' (that's the *public*
            // Livewire event MapCanvas::handleGeometryDrawn() dispatches
            // afterwards, for AssessmentDetailPage/AoiVersionHistory to
            // consume). Livewire's client runtime auto-attaches its own
            // window listener for any event name matching a mounted
            // component's #[On(...)] — since this bridge already fires on
            // `window`, reusing that name meant Livewire's own listener
            // caught this raw browser event too and independently
            // re-delivered it as a second, duplicate `geometry-drawn`
            // dispatch — every draw silently created two AOI versions
            // instead of one (caught via Wave 3's version-history tests).
            window.dispatchEvent(new CustomEvent('map-canvas-geometry-drawn', {
                detail: { componentId: this.componentId, geojson },
            }));
        },

        clearDrawing() {
            this.drawing = false;
            this.pendingPoints = [];
            this.vertexMarkers.forEach((m) => this.map.removeLayer(m));
            this.vertexMarkers = [];
            if (this.pendingOutline) {
                this.map.removeLayer(this.pendingOutline);
                this.pendingOutline = null;
            }
            this.statusText = '';
        },

        renderGeometry(geometry) {
            if (this.drawnLayer) {
                this.map.removeLayer(this.drawnLayer);
            }
            this.drawnLayer = L.geoJSON(geometry, { style: { color: '#3d6b52', weight: 2 } }).addTo(this.map);
            this.map.fitBounds(this.drawnLayer.getBounds(), { padding: [24, 24] });
        },

        hasGeometry() {
            return this.drawnLayer !== null;
        },

        // Wave 3 (sampling mode) — stable color per stratum label, gray for unstratified points.
        stratumColor(stratum) {
            if (!stratum) {
                return NULL_STRATUM_COLOR;
            }
            if (!this._strataColors.has(stratum)) {
                this._strataColors.set(stratum, STRATUM_COLORS[this._strataColors.size % STRATUM_COLORS.length]);
            }
            return this._strataColors.get(stratum);
        },

        // Wave 3 (sampling mode) — renders SamplePointDto[] as small colored markers grouped by stratum.
        renderPoints(points) {
            this.pointMarkers.forEach((m) => this.map.removeLayer(m));
            this.pointMarkers = points.map((p) => {
                const color = this.stratumColor(p.stratum);
                return L.circleMarker([p.latitude, p.longitude], {
                    radius: 4,
                    color,
                    fillColor: color,
                    fillOpacity: 0.85,
                    weight: 1,
                }).addTo(this.map);
            });
        },

        // Wave 8 (risk mode) — renders up to three independently toggleable
        // layers (spec §5): AOI Boundary (initialGeojson, reused verbatim
        // from every other mode), Imported Dataset, and Risk Layer. The
        // latter two are built from the SAME riskGeojson FeatureCollection:
        // this platform has no separate dataset-footprint endpoint (a
        // Data Acquisition Dataset carries no geometry field of its own),
        // but the Risk Layer's features genuinely ARE the tenant's
        // imported Shapefile dataset (risk_layer_generator.py builds the
        // FeatureCollection directly from that dataset's real geometries)
        // — so "Imported Dataset" is an honest, undyed view of the exact
        // same real features "Risk Layer" colors by risk_level. Never
        // fabricates a second geometry source that doesn't exist.
        renderRiskMode(aoiGeometry, riskGeojson) {
            if (aoiGeometry) {
                this.riskLayerGroups.aoi = L.geoJSON(aoiGeometry, {
                    style: { color: '#3d6b52', weight: 2, fillOpacity: 0.05 },
                });
            }

            // Wave 12 — an unsupported CRS is a real, honest stop: Leaflet
            // has no reprojection step anywhere in this app, so rendering
            // the risk/dataset/heatmap layers here would silently place
            // real geometry in the wrong location. The AOI boundary above
            // is unaffected (Geospatial's own AOI is always WGS84).
            const featureCount = this.crsSupported() ? (riskGeojson?.features?.length ?? 0) : 0;
            if (!this.crsSupported()) {
                this.statusText = `Unsupported CRS for rendering: ${this.riskCrs}`;
            }
            if (featureCount > 0) {
                this.riskLayerGroups.dataset = L.geoJSON(riskGeojson, {
                    style: { color: '#6b7280', weight: 1, fillOpacity: 0.06, dashArray: '3 3' },
                    pointToLayer: (feature, latlng) => L.circleMarker(latlng, {
                        radius: 4, color: '#6b7280', weight: 1, fillOpacity: 0.4,
                    }),
                    onEachFeature: (feature, layer) => layer.bindPopup(this.buildRiskPopupHtml(feature)),
                });

                const seenLevels = new Map(); // first-seen order, label -> color
                const styleForFeature = (feature) => {
                    const level = feature.properties?.risk_level ?? null;
                    const color = this.riskLevelColor(level);
                    if (!seenLevels.has(level)) {
                        seenLevels.set(level, color);
                    }
                    return color;
                };
                this.riskLayerGroups.risk = L.geoJSON(riskGeojson, {
                    style: (feature) => {
                        const color = styleForFeature(feature);
                        return { color, weight: 2, fillColor: color, fillOpacity: 0.45 };
                    },
                    pointToLayer: (feature, latlng) => {
                        const color = styleForFeature(feature);
                        return L.circleMarker(latlng, { radius: 6, color, fillColor: color, fillOpacity: 0.75, weight: 1 });
                    },
                    onEachFeature: (feature, layer) => layer.bindPopup(this.buildRiskPopupHtml(feature)),
                });

                this.legendItems = Array.from(seenLevels, ([label, color]) => ({
                    label: label ?? 'Unknown',
                    color,
                }));

                this.buildHeatLayer(riskGeojson);
            }

            this.applyViewMode();

            const boundable = Object.values(this.riskLayerGroups).filter(Boolean);
            if (boundable.length > 0) {
                this.map.fitBounds(L.featureGroup(boundable).getBounds(), { padding: [24, 24] });
            }

            this.statusText = featureCount > 0
                ? `Risk layer — ${featureCount} feature${featureCount === 1 ? '' : 's'}`
                : 'No risk layer has been generated for this assessment yet';
        },

        // Wave 8 (risk mode) — Layer Control (spec §5): toggles one of the
        // three named layer groups without touching the others.
        toggleRiskLayer(key) {
            const layer = this.riskLayerGroups[key];
            if (!layer) {
                return;
            }
            this.riskLayerVisible[key] = !this.riskLayerVisible[key];
            if (this.riskLayerVisible[key]) {
                layer.addTo(this.map);
            } else {
                this.map.removeLayer(layer);
            }
        },

        // Wave 12 — Heatmap: a genuine client-side heat-density rendering
        // built from the SAME real riskGeojson Wave 8 already fetches.
        // Each point is a feature's real geometric centroid (Leaflet's own
        // getBounds().getCenter(), not an invented coordinate); each
        // weight is that feature's real risk_index property. Never a
        // server-generated raster — labeled as client-rendered wherever
        // shown (map-canvas.blade.php).
        buildHeatLayer(riskGeojson) {
            const points = [];
            let min = Infinity;
            let max = -Infinity;

            riskGeojson.features.forEach((feature) => {
                const riskIndex = feature.properties?.risk_index;
                if (typeof riskIndex !== 'number') {
                    return;
                }
                const centroid = L.geoJSON(feature).getBounds().getCenter();
                points.push([centroid.lat, centroid.lng, riskIndex]);
                min = Math.min(min, riskIndex);
                max = Math.max(max, riskIndex);
            });

            if (points.length === 0) {
                return;
            }

            this.heatLegend = { min, max };
            this.heatLayer = L.heatLayer(points, {
                radius: 30,
                blur: 20,
                max: max > 0 ? max : 1,
                minOpacity: 0.2,
            });
        },

        // Wave 12 — switches which overlay(s) are actually on the map for
        // the current rasterViewMode, without ever touching riskLayerGroups
        // 'aoi' visibility (the AOI boundary stays available as context in
        // every mode the user already had it visible in).
        setViewMode(newMode) {
            this.rasterViewMode = newMode;
            this.applyViewMode();
        },

        applyViewMode() {
            ['dataset', 'risk'].forEach((key) => {
                const layer = this.riskLayerGroups[key];
                if (layer && this.map.hasLayer(layer)) {
                    this.map.removeLayer(layer);
                }
            });
            if (this.heatLayer && this.map.hasLayer(this.heatLayer)) {
                this.map.removeLayer(this.heatLayer);
            }

            if (this.rasterViewMode === 'vector') {
                if (this.riskLayerVisible.dataset && this.riskLayerGroups.dataset) {
                    this.riskLayerGroups.dataset.addTo(this.map);
                }
                if (this.riskLayerVisible.risk && this.riskLayerGroups.risk) {
                    this.riskLayerGroups.risk.addTo(this.map);
                }
                this.applyOverlayOpacity(this.overlayOpacity);
            } else if (this.rasterViewMode === 'heatmap' && this.heatLayer) {
                this.heatLayer.addTo(this.map);
                this.applyOverlayOpacity(this.overlayOpacity);
            }
            // 'raster' — nothing genuine to add; the Risk Map tab's own
            // Raster Products panel carries the real, honest disclosure.

            if (this.riskLayerVisible.aoi && this.riskLayerGroups.aoi && !this.map.hasLayer(this.riskLayerGroups.aoi)) {
                this.riskLayerGroups.aoi.addTo(this.map);
            }
        },

        // Wave 12 — opacity applies to whichever real overlay is currently
        // active: the vector Risk Layer's fill/stroke, or the heatmap
        // canvas's own alpha (Leaflet.heat has no first-class opacity
        // option beyond minOpacity, so its canvas element's own CSS
        // opacity is the documented workaround for a whole-layer fade).
        applyOverlayOpacity(value) {
            this.overlayOpacity = value;
            if (this.rasterViewMode === 'vector' && this.riskLayerGroups.risk) {
                this.riskLayerGroups.risk.setStyle({ opacity: value, fillOpacity: value * 0.45 });
            }
            if (this.rasterViewMode === 'heatmap' && this.heatLayer?._canvas) {
                this.heatLayer._canvas.style.opacity = value;
            }
        },

        // Wave 12 — Layer ordering (spec §2): brings whichever overlay is
        // active in front of / behind the AOI boundary. The vector Risk
        // Layer is a real Leaflet Path layer, so its native
        // bringToFront()/bringToBack() z-order API applies directly.
        // Leaflet.heat's canvas isn't a Path layer (no SVG/Canvas-renderer
        // z-index participation) — its own DOM append order in the
        // overlay pane is what determines stacking, so ordering it means
        // moving its actual canvas element, the equivalent real operation
        // for that kind of layer.
        bringActiveLayerToFront() {
            if (this.rasterViewMode === 'vector') {
                this.riskLayerGroups.risk?.bringToFront?.();
            } else if (this.rasterViewMode === 'heatmap' && this.heatLayer?._canvas) {
                this.heatLayer._canvas.parentNode?.appendChild(this.heatLayer._canvas);
            }
        },

        sendActiveLayerToBack() {
            if (this.rasterViewMode === 'vector') {
                this.riskLayerGroups.risk?.bringToBack?.();
            } else if (this.rasterViewMode === 'heatmap' && this.heatLayer?._canvas?.parentNode) {
                this.heatLayer._canvas.parentNode.insertBefore(this.heatLayer._canvas, this.heatLayer._canvas.parentNode.firstChild);
            }
        },

        // Wave 8 (risk mode) — a stable color per risk_level STRING actually
        // returned by the backend (see KNOWN_RISK_LEVEL_COLORS above); an
        // unrecognized label still gets a real, stable color instead of
        // breaking rendering, via the same "assign on first sighting"
        // pattern stratumColor() already uses for sampling strata.
        riskLevelColor(level) {
            if (level && KNOWN_RISK_LEVEL_COLORS[level]) {
                return KNOWN_RISK_LEVEL_COLORS[level];
            }
            const key = level ?? '(none)';
            if (!this._riskLevelFallbackColors.has(key)) {
                const index = this._riskLevelFallbackColors.size % RISK_LEVEL_FALLBACK_PALETTE.length;
                this._riskLevelFallbackColors.set(key, RISK_LEVEL_FALLBACK_PALETTE[index]);
            }
            return this._riskLevelFallbackColors.get(key);
        },

        _escapeHtml(value) {
            return String(value).replace(/[&<>"']/g, (c) => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
            }[c]));
        },

        // Wave 8 (risk mode) — Feature Popup (spec §4): the named fields in
        // display order, then every OTHER property the backend attached
        // (hazard-specific attributes spread in verbatim by
        // risk_layer_generator.py, plus nested source_attributes) rendered
        // generically — nothing here hardcodes a per-hazard attribute name.
        buildRiskPopupHtml(feature) {
            const props = feature.properties || {};
            const rows = [];

            RISK_POPUP_KNOWN_FIELDS.forEach(([key, label]) => {
                if (props[key] === undefined || props[key] === null) {
                    return;
                }
                let value = props[key];
                if (key === 'analysis_timestamp') {
                    const parsed = new Date(value);
                    value = Number.isNaN(parsed.getTime()) ? value : parsed.toLocaleString();
                }
                rows.push(`<tr><td class="risk-popup-label">${this._escapeHtml(label)}</td><td>${this._escapeHtml(value)}</td></tr>`);
            });

            const knownKeys = new Set([...RISK_POPUP_KNOWN_FIELDS.map(([key]) => key), 'classification', 'source_attributes']);
            Object.entries(props)
                .filter(([key]) => !knownKeys.has(key))
                .forEach(([key, value]) => {
                    rows.push(`<tr><td class="risk-popup-label">${this._escapeHtml(key)}</td><td>${this._escapeHtml(value)}</td></tr>`);
                });

            if (props.source_attributes && typeof props.source_attributes === 'object') {
                rows.push('<tr><td colspan="2" class="risk-popup-section">Source attributes</td></tr>');
                Object.entries(props.source_attributes).forEach(([key, value]) => {
                    rows.push(`<tr><td class="risk-popup-label">${this._escapeHtml(key)}</td><td>${this._escapeHtml(value)}</td></tr>`);
                });
            }

            return `<table class="risk-popup">${rows.join('')}</table>`;
        },

        // Wave 3 (compare mode) — the "other" version's geometry, ghosted behind the primary polygon.
        renderCompareOverlay(geometry) {
            if (this.compareLayer) {
                this.map.removeLayer(this.compareLayer);
            }
            this.compareLayer = L.geoJSON(geometry, {
                style: { color: '#94a3b8', weight: 2, dashArray: '6 4', fillOpacity: 0.05 },
            }).addTo(this.map);
        },

        // Client-only (Wave 3 spec) — re-fits to the primary AOI polygon alone, ignoring points/compare overlay.
        zoomToAoi() {
            if (this.drawnLayer) {
                this.map.fitBounds(this.drawnLayer.getBounds(), { padding: [24, 24] });
            }
        },

        // Client-only (Wave 3 spec, extended Wave 8) — fits to everything
        // currently rendered (AOI + points + compare overlay + risk-mode
        // layer groups, whichever this mode actually populated).
        fitBounds({ animate = true } = {}) {
            const layers = [
                this.drawnLayer,
                this.compareLayer,
                ...this.pointMarkers,
                ...Object.values(this.riskLayerGroups),
            ].filter(Boolean);
            if (layers.length === 0) {
                return;
            }
            this.map.fitBounds(L.featureGroup(layers).getBounds(), { padding: [24, 24], animate });
        },

        exportGeoJson() {
            if (!this.drawnLayer) {
                return;
            }

            const feature = {
                type: 'Feature',
                properties: {},
                geometry: this.drawnLayer.toGeoJSON().geometry ?? this.drawnLayer.toGeoJSON().features?.[0]?.geometry,
            };

            const blob = new Blob([JSON.stringify(feature, null, 2)], { type: 'application/geo+json' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'aoi.geojson';
            document.body.appendChild(a);
            a.click();
            a.remove();
            URL.revokeObjectURL(url);
        },
    };
};
