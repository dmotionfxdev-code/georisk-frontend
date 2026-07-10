<div wire:init="load">
    <button type="button" wire:click="backToList" class="mb-3 font-mono text-xs text-ink-dim hover:text-ink">
        ← Back to campaigns
    </button>

    @if (! $loaded && ! $loadError)
        <x-loading-state variant="text" :rows="4" />
    @elseif ($loadError)
        <div class="rounded-lg border border-status-red bg-status-red/10 p-4 text-sm text-status-red">
            {{ $loadError }}
        </div>
    @else
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-ink">{{ $campaign->name }}</h2>
                <p class="text-sm text-ink-dim">{{ $campaign->strategy->method->label() }}</p>
            </div>
            <x-status-pill :label="$campaign->status->label()" :tone="$campaign->status->tone()" />
        </div>

        @if ($actionError)
            <div class="mb-4 rounded-md border border-status-red bg-status-red/10 px-3 py-2 text-sm text-status-red">
                {{ $actionError }}
            </div>
        @endif

        {{-- Sampling Metadata panel (Wave 3 §4) --}}
        <div class="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="rounded-lg border border-line bg-surface-raised p-4">
                <h3 class="mb-2 text-sm font-semibold text-ink">Strategy</h3>
                <dl class="space-y-1.5 text-sm">
                    <div class="flex justify-between"><dt class="text-ink-dim">Sample size</dt><dd class="text-ink">{{ $campaign->strategy->sampleSize }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-dim">Min per class</dt><dd class="text-ink">{{ $campaign->strategy->minPerClass }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-dim">Allocation</dt><dd class="text-ink">{{ $campaign->strategy->allocationMethod->label() }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-dim">Coordinate system</dt><dd class="text-ink">{{ $campaign->strategy->coordinateSystem }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-dim">Random seed</dt><dd class="text-ink">{{ $campaign->strategy->randomSeed }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-dim">Output formats</dt><dd class="text-ink">{{ implode(', ', array_map(fn ($f) => $f->label(), $campaign->strategy->outputFormats)) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-dim">Sample count</dt><dd class="text-ink">{{ $campaign->sampleCount }}</dd></div>
                </dl>
            </div>

            <div class="rounded-lg border border-line bg-surface-raised p-4">
                <h3 class="mb-2 text-sm font-semibold text-ink">Strata</h3>
                @if (count($campaign->strata) === 0)
                    <p class="text-xs text-ink-faint">Unstratified — simple random sampling.</p>
                @else
                    <dl class="space-y-1.5 text-sm">
                        @foreach ($campaign->strata as $stratum)
                            <div class="flex justify-between"><dt class="text-ink-dim">{{ $stratum->label }}</dt><dd class="text-ink">{{ number_format($stratum->proportion * 100, 1) }}%</dd></div>
                        @endforeach
                    </dl>
                @endif
            </div>
        </div>

        {{-- Generate points action --}}
        @if ($campaign->status->value === 'DRAFT')
            <x-permission-gate permission="assessment:manage">
                <div class="mb-4 rounded-lg border border-line bg-surface-raised p-4">
                    <p class="mb-3 text-sm text-ink-dim">This campaign hasn't generated sample points yet.</p>
                    <button
                        type="button"
                        wire:click="generatePoints"
                        wire:loading.attr="disabled"
                        wire:target="generatePoints"
                        class="rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-strong disabled:opacity-60"
                    >
                        <span wire:loading.remove wire:target="generatePoints">Generate sample points</span>
                        <span wire:loading wire:target="generatePoints">Generating…</span>
                    </button>
                </div>
            </x-permission-gate>
        @endif

        {{-- Sampling Visualization (Wave 3 §4) — AOI boundary + sample points --}}
        @if ($campaign->status->value === 'GENERATED')
            <h3 class="mb-2 text-sm font-semibold text-ink">Sample points</h3>
            <livewire:shared.map-canvas
                :initial-geojson="$aoiGeometry"
                :points="$points"
                mode="sampling"
                :key="'sampling-map-'.$campaignId"
            />
        @endif
    @endif
</div>
