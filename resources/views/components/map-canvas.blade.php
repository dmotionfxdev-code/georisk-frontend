<div
    x-data="mapCanvas(@js($initialGeojson), @js($mode), @js($this->getId()), @js($points), @js($compareGeojson), @js($riskGeojson), @js($riskCrs))"
    x-init="mount()"
    x-on:map-canvas-geometry-drawn.window="if ($event.detail.componentId === componentId) { $wire.call('handleGeometryDrawn', $event.detail.geojson) }"
    x-ref="wrapperEl"
    class="overflow-hidden rounded-lg border border-line bg-surface"
>
    <div class="flex flex-wrap items-center gap-2 border-b border-line bg-surface-sunken px-3 py-2 font-mono text-xs text-ink-dim">
        <template x-if="mode === 'draw'">
            <span>
                <button type="button" x-on:click="startDraw()" class="rounded border border-line px-2 py-1 hover:bg-surface-raised" :class="drawing && 'bg-brand-soft text-brand-strong'">
                    ◇ Draw polygon
                </button>
                <button type="button" x-on:click="clearDrawing()" class="rounded border border-line px-2 py-1 hover:bg-surface-raised">
                    ↺ Clear
                </button>
            </span>
        </template>

        <button type="button" x-on:click="exportGeoJson()" x-bind:disabled="!hasGeometry()" class="rounded border border-line px-2 py-1 hover:bg-surface-raised disabled:opacity-40">
            ⬇ Export GeoJSON
        </button>

        <button type="button" x-on:click="zoomToAoi()" x-bind:disabled="!hasGeometry()" class="rounded border border-line px-2 py-1 hover:bg-surface-raised disabled:opacity-40">
            ▣ Zoom to AOI
        </button>

        <button type="button" x-on:click="fitBounds()" class="rounded border border-line px-2 py-1 hover:bg-surface-raised">
            ⛝ Fit bounds
        </button>

        {{-- Wave 8 spec §1 — Fullscreen, generic to every mode (native Fullscreen API, not a Leaflet plugin). --}}
        <button type="button" x-on:click="toggleFullscreen()" class="rounded border border-line px-2 py-1 hover:bg-surface-raised">
            <span x-text="isFullscreen ? '⤡ Exit fullscreen' : '⤢ Fullscreen'"></span>
        </button>

        <span x-show="statusText" x-text="statusText" class="ml-auto"></span>
    </div>

    {{-- Wave 12 — View switch (spec §4): Vector Risk Layer -> Raster Layer -> Heatmap. "Raster" never renders anything on the map itself — this platform generates no real GeoTIFF/pixel-grid product (see the Risk Map tab's own Raster Products panel for the honest, backend-sourced reason). --}}
    <template x-if="mode === 'risk'">
        <div class="flex flex-wrap items-center gap-4 border-b border-line bg-surface-sunken px-3 py-2 text-xs text-ink-dim">
            <span class="font-mono text-[10px] uppercase tracking-wide text-ink-faint">View</span>
            <div class="flex gap-1">
                <button type="button" x-on:click="setViewMode('vector')" class="rounded border px-2 py-1" :class="rasterViewMode === 'vector' ? 'border-brand bg-brand-soft text-brand-strong' : 'border-line'">Vector Risk Layer</button>
                <button type="button" x-on:click="setViewMode('raster')" class="rounded border px-2 py-1" :class="rasterViewMode === 'raster' ? 'border-brand bg-brand-soft text-brand-strong' : 'border-line'">Raster Layer</button>
                <button type="button" x-on:click="setViewMode('heatmap')" x-bind:disabled="!heatLayer" class="rounded border px-2 py-1 disabled:opacity-40" :class="rasterViewMode === 'heatmap' ? 'border-brand bg-brand-soft text-brand-strong' : 'border-line'">Heatmap</button>
            </div>

            <template x-if="rasterViewMode !== 'raster'">
                <div class="flex items-center gap-2">
                    <span class="font-mono text-[10px] uppercase tracking-wide text-ink-faint">Opacity</span>
                    <input type="range" min="0.1" max="1" step="0.05" x-model.number="overlayOpacity" x-on:input="applyOverlayOpacity(overlayOpacity)" class="w-24" />
                    <button type="button" x-on:click="bringActiveLayerToFront()" title="Bring active layer to front" class="rounded border border-line px-1.5 py-0.5">⬆</button>
                    <button type="button" x-on:click="sendActiveLayerToBack()" title="Send active layer to back" class="rounded border border-line px-1.5 py-0.5">⬇</button>
                </div>
            </template>
        </div>
    </template>

    {{-- Wave 8 (risk mode) — Layer Control (spec §5): three independently toggleable layers, only meaningful in Vector view. --}}
    <template x-if="mode === 'risk' && rasterViewMode === 'vector'">
        <div class="flex flex-wrap items-center gap-4 border-b border-line bg-surface-sunken px-3 py-2 text-xs text-ink-dim">
            <span class="font-mono text-[10px] uppercase tracking-wide text-ink-faint">Layers</span>
            <label class="flex items-center gap-1.5">
                <input type="checkbox" x-model="riskLayerVisible.aoi" x-on:change="toggleRiskLayer('aoi')" x-bind:disabled="!riskLayerGroups.aoi" />
                AOI Boundary
            </label>
            <label class="flex items-center gap-1.5">
                <input type="checkbox" x-model="riskLayerVisible.dataset" x-on:change="toggleRiskLayer('dataset')" x-bind:disabled="!riskLayerGroups.dataset" />
                Imported Dataset
            </label>
            <label class="flex items-center gap-1.5">
                <input type="checkbox" x-model="riskLayerVisible.risk" x-on:change="toggleRiskLayer('risk')" x-bind:disabled="!riskLayerGroups.risk" />
                Risk Layer
            </label>
        </div>
    </template>

    {{-- Wave 12 — an unsupported CRS is a real, honest stop, never a silent mis-render. --}}
    <template x-if="mode === 'risk' && !crsSupported()">
        <div class="border-b border-status-red bg-status-red/10 px-3 py-2 text-xs text-status-red">
            Unsupported CRS for web map rendering: <span x-text="riskCrs"></span>. This app renders GeoJSON as WGS84 (EPSG:4326) with no reprojection step — the vector/dataset/heatmap layers are not shown to avoid silently misplacing real geometry.
        </div>
    </template>

    <div class="relative">
        <div
            wire:ignore
            x-ref="mapEl"
            x-bind:class="isFullscreen ? 'h-screen' : 'h-96'"
            class="w-full"
        ></div>

        {{-- Wave 12 — Raster view honestly renders nothing on the map itself; this overlay says so in place, rather than leaving a silently-blank map. --}}
        <template x-if="mode === 'risk' && rasterViewMode === 'raster'">
            <div class="absolute inset-0 z-[900] flex items-center justify-center bg-surface/90 text-center text-sm text-ink-dim">
                <p class="max-w-md px-6">No raster/pixel-grid layer exists for this assessment — see the Raster Products panel below for the real, backend-sourced reason.</p>
            </div>
        </template>

        {{-- Wave 8 spec §6 — dynamic legend, built only from risk_level values actually present in the loaded Risk Layer (never a fixed five-level scheme the backend doesn't produce). --}}
        <template x-if="mode === 'risk' && rasterViewMode === 'vector' && legendItems.length > 0">
            <div class="absolute bottom-3 right-3 z-[1000] rounded-md border border-line bg-surface-raised/95 px-3 py-2 text-xs shadow-md backdrop-blur">
                <p class="mb-1 font-mono text-[10px] uppercase tracking-wide text-ink-faint">Risk level</p>
                <template x-for="item in legendItems" :key="item.label">
                    <div class="flex items-center gap-2 py-0.5">
                        <span class="h-3 w-3 rounded-sm" x-bind:style="`background-color: ${item.color}`"></span>
                        <span x-text="item.label" class="text-ink"></span>
                    </div>
                </template>
            </div>
        </template>

        {{-- Wave 12 — heatmap legend: a real gradient bar spanning the ACTUAL min/max risk_index across this layer's features (never a fixed scale). --}}
        <template x-if="mode === 'risk' && rasterViewMode === 'heatmap' && heatLayer">
            <div class="absolute bottom-3 right-3 z-[1000] rounded-md border border-line bg-surface-raised/95 px-3 py-2 text-xs shadow-md backdrop-blur">
                <p class="mb-1 font-mono text-[10px] uppercase tracking-wide text-ink-faint">Heatmap — risk index (client-rendered)</p>
                <div class="h-2 w-40 rounded" style="background: linear-gradient(to right, blue, cyan, lime, yellow, red)"></div>
                <div class="mt-1 flex justify-between text-ink">
                    <span x-text="heatLegend.min.toFixed(4)"></span>
                    <span x-text="heatLegend.max.toFixed(4)"></span>
                </div>
            </div>
        </template>
    </div>

    @once
        {{-- Wave 8 — Feature Popup content is built as raw HTML in
             map-canvas.js (Leaflet popups render outside Blade/Tailwind's
             normal template scanning, so these classes need real CSS, not
             utility classes). @once so N map instances on one page emit
             this exactly once; staying inside the root div keeps Livewire's
             one-root-element-per-component rule intact. --}}
        <style>
            .leaflet-popup-content .risk-popup { border-collapse: collapse; font-size: 12px; }
            .leaflet-popup-content .risk-popup td { padding: 2px 6px 2px 0; vertical-align: top; }
            .leaflet-popup-content .risk-popup-label { font-weight: 600; color: #57534e; white-space: nowrap; }
            .leaflet-popup-content .risk-popup-section { padding-top: 6px; font-weight: 600; text-transform: uppercase; font-size: 10px; letter-spacing: 0.05em; color: #78716c; }
        </style>
    @endonce
</div>
