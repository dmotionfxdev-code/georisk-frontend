<div wire:init="load">
    @if (! $loaded && ! $loadError)
        <x-loading-state variant="text" :rows="3" />
    @elseif ($loadError)
        <div class="rounded-lg border border-status-red bg-status-red/10 p-4 text-sm text-status-red">
            {{ $loadError }}
        </div>
    @elseif (count($versions) === 0)
        <x-empty-state icon="▦" title="No AOI versions yet" message="Draw a polygon above to create the first version." />
    @else
        <div class="mb-3 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-ink">Version history</h3>
            @if (count($compareSelection) > 0)
                <button type="button" wire:click="clearCompare" class="rounded border border-line px-2 py-1 font-mono text-xs text-ink-dim hover:bg-surface-sunken">
                    ↺ Clear compare selection
                </button>
            @endif
        </div>

        <div class="overflow-hidden rounded-lg border border-line bg-surface-raised">
            <table class="w-full text-sm">
                <thead class="bg-surface-sunken text-left font-mono text-[10px] uppercase tracking-wide text-ink-faint">
                    <tr>
                        <th class="px-4 py-2.5">Version</th>
                        <th class="px-4 py-2.5">Status</th>
                        <th class="px-4 py-2.5">Source</th>
                        <th class="px-4 py-2.5">Created</th>
                        <th class="px-4 py-2.5">Area</th>
                        <th class="px-4 py-2.5">Perimeter</th>
                        <th class="px-4 py-2.5">Compare</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach (array_reverse($versions) as $version)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-ink">v{{ $version->version }}</td>
                            <td class="px-4 py-3">
                                <x-status-pill :label="$version->statusEnum()->label()" :tone="$version->statusEnum()->tone()" />
                            </td>
                            <td class="px-4 py-3 text-ink-dim">{{ $version->source }}</td>
                            <td class="px-4 py-3 text-ink-dim">{{ $version->createdAt->diffForHumans() }}</td>
                            <td class="px-4 py-3 text-ink-dim">{{ number_format($version->areaKm2(), 2) }} km²</td>
                            <td class="px-4 py-3 text-ink-dim">{{ number_format($version->perimeterKm(), 2) }} km</td>
                            <td class="px-4 py-3">
                                <label class="inline-flex items-center gap-1.5 text-xs text-ink-dim">
                                    <input
                                        type="checkbox"
                                        wire:click="toggleCompare('{{ $version->id }}')"
                                        @checked(in_array($version->id, $compareSelection, true))
                                        class="rounded border-line"
                                    />
                                    Select
                                </label>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($this->compareLeft() && $this->compareRight())
            <div class="mt-4">
                <h3 class="mb-2 text-sm font-semibold text-ink">
                    Comparing v{{ $this->compareLeft()->version }}
                    <span class="text-ink-faint">(solid)</span>
                    vs v{{ $this->compareRight()->version }}
                    <span class="text-ink-faint">(dashed)</span>
                </h3>
                <livewire:shared.map-canvas
                    :initial-geojson="$this->compareLeft()->geometry"
                    :compare-geojson="$this->compareRight()->geometry"
                    mode="compare"
                    :key="'aoi-compare-'.$compareSelection[0].'-'.$compareSelection[1]"
                />
            </div>
        @elseif (count($compareSelection) === 1)
            <p class="mt-3 text-xs text-ink-faint">Select one more version above to compare it against v{{ $this->compareLeft()?->version }}.</p>
        @endif
    @endif
</div>
