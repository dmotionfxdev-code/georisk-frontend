<div wire:init="load" x-data="{ selectedStage: null }">
    @if (! $loaded && ! $loadError)
        <x-loading-state variant="text" :rows="4" />
    @elseif ($loadError)
        <div class="rounded-lg border border-status-red bg-status-red/10 p-4 text-sm text-status-red">
            {{ $loadError }}
        </div>
    @else
        <div class="mb-4">
            <h2 class="text-sm font-semibold text-ink">Hazard Analysis — {{ $hazardType->analysisSystemLabel() }}</h2>
            <p class="text-xs text-ink-dim">
                Every stage below is driven entirely by this assessment's real StageResults — the same generic screen renders
                whichever hazard strategy this assessment's hazard type resolves to.
            </p>
        </div>

        {{-- Workflow Progress (spec §4) --}}
        @php
            $entries = collect($workflow->entries ?? []);
            $completedEntries = $entries->filter(fn ($e) => $e->status->value === 'COMPLETE');
            $runningEntry = $entries->first(fn ($e) => $e->status->value === 'RUNNING');
            $failedEntries = $entries->filter(fn ($e) => $e->status->value === 'FAILED');
            $currentEntry = $runningEntry ?? $entries->first(fn ($e) => $e->status->value === 'NOT_STARTED');
        @endphp
        <div class="mb-4 rounded-lg border border-line bg-surface-raised p-4">
            <h3 class="mb-3 text-sm font-semibold text-ink">Workflow progress</h3>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                <div>
                    <p class="font-mono text-[10px] uppercase tracking-wide text-ink-faint">Current stage</p>
                    <p class="mt-1 text-sm text-ink">{{ $currentEntry?->stageType->label() ?? '—' }}</p>
                </div>
                <div>
                    <p class="font-mono text-[10px] uppercase tracking-wide text-ink-faint">Completed stages</p>
                    <p class="mt-1 text-sm text-ink">
                        {{ $completedEntries->isEmpty() ? '—' : $completedEntries->map(fn ($e) => $e->stageType->label())->implode(', ') }}
                    </p>
                </div>
                <div>
                    <p class="font-mono text-[10px] uppercase tracking-wide text-ink-faint">Running stage</p>
                    <p class="mt-1 text-sm text-ink">{{ $runningEntry?->stageType->label() ?? '—' }}</p>
                </div>
                <div>
                    <p class="font-mono text-[10px] uppercase tracking-wide text-ink-faint">Failed stage</p>
                    <p class="mt-1 text-sm {{ $failedEntries->isEmpty() ? 'text-ink' : 'text-status-red' }}">
                        {{ $failedEntries->isEmpty() ? '—' : $failedEntries->map(fn ($e) => $e->stageType->label())->implode(', ') }}
                    </p>
                </div>
            </div>
        </div>

        {{-- Risk Summary (spec §7) --}}
        @php
            $risk = $this->riskResult();
            $resilience = $this->resilienceResult();
            $riskValue = $risk?->primaryIndicator();
            $resilienceValue = $resilience?->primaryIndicator();
        @endphp
        <div class="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-4">
            <div class="rounded-lg border border-line bg-surface-raised p-4">
                <p class="font-mono text-[10px] uppercase tracking-wide text-ink-faint">Overall risk</p>
                <p class="mt-1 text-xl font-bold text-ink">{{ $riskValue ? number_format($riskValue->value, 4) : '—' }}</p>
            </div>
            <div class="rounded-lg border border-line bg-surface-raised p-4">
                <p class="font-mono text-[10px] uppercase tracking-wide text-ink-faint">Resilience</p>
                <p class="mt-1 text-xl font-bold text-ink">{{ $resilienceValue ? number_format($resilienceValue->value, 4) : '—' }}</p>
            </div>
            <div class="rounded-lg border border-line bg-surface-raised p-4">
                <p class="font-mono text-[10px] uppercase tracking-wide text-ink-faint">Confidence</p>
                <p class="mt-1 text-sm text-ink">
                    @if ($risk?->confidenceTier)
                        <x-status-pill :label="$risk->confidenceTier->label()" :tone="$risk->confidenceTier->tone()" />
                    @else
                        —
                    @endif
                </p>
            </div>
            <div class="rounded-lg border border-line bg-surface-raised p-4">
                <p class="font-mono text-[10px] uppercase tracking-wide text-ink-faint">Strategy version</p>
                <p class="mt-1 text-sm text-ink">{{ $risk?->strategyVersion ?? $resilience?->strategyVersion ?? '—' }}</p>
            </div>
        </div>

        {{-- Stage Results + Indicator Cards (spec §2/§3) --}}
        <div class="mb-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
            @foreach ($this->displayStages() as $stageType)
                @php $result = $this->latestForStage($stageType); @endphp
                <div class="rounded-lg border border-line bg-surface-raised p-4">
                    <div class="mb-2 flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-ink">{{ $stageType->label() }}</h3>
                        @if ($result)
                            <x-status-pill :label="$result->status->label()" :tone="$result->status->tone()" />
                        @else
                            <x-status-pill label="Not yet computed" tone="dim" />
                        @endif
                    </div>

                    @if (! $result)
                        <p class="text-xs text-ink-faint">This stage hasn't produced a result yet — run the workflow from the Workflow tab.</p>
                    @else
                        @if ($result->status->value === 'FAILED')
                            <p class="mb-2 text-xs text-status-red">{{ $result->error }}</p>
                        @endif

                        <div class="space-y-3">
                            @foreach ($result->indicatorsBySubIndex() as $group => $indicators)
                                <div>
                                    @if ($group !== '')
                                        <p class="mb-1 font-mono text-[10px] uppercase tracking-wide text-ink-faint">{{ \App\DTOs\IndicatorDto::humanizeGroup($group) }}</p>
                                    @endif
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($indicators as $indicator)
                                            <span class="rounded-md border border-line bg-surface-sunken px-2 py-1 font-mono text-[11px] text-ink-dim" title="{{ $indicator->label() }}">
                                                {{ $indicator->code }} = {{ number_format($indicator->value, 4) }}{{ $indicator->unit ? ' '.$indicator->unit : '' }}
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-3 flex items-center justify-between border-t border-line pt-2">
                            <p class="font-mono text-[10px] text-ink-faint">
                                v{{ $result->version }} · {{ $result->strategyVersion ?? '—' }} · {{ $result->formulaVersion ?? '—' }} · {{ $result->createdAt->diffForHumans() }}
                            </p>
                            <button
                                type="button"
                                x-on:click="selectedStage = '{{ $stageType->value }}'; $dispatch('open-drawer', 'stage-detail')"
                                class="rounded border border-line px-2 py-1 font-mono text-[10px] text-ink-dim hover:bg-surface-sunken"
                            >
                                View details
                            </button>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- Map Integration (spec §8) --}}
        <div class="mb-4">
            <h3 class="mb-2 text-sm font-semibold text-ink">Map</h3>
            <livewire:shared.map-canvas
                :initial-geojson="$aoiGeometry"
                mode="display"
                :key="'hazard-map-'.$assessmentId"
            />
            <p class="mt-2 text-xs text-ink-faint">
                Showing this assessment's current AOI. Risk visualization overlays and raster/vector hazard layers are
                not available yet — no endpoint exposes rasterized or vectorized risk output today.
            </p>
        </div>

        {{-- Stage Detail Drawer (spec §6). All five stages' detail panels are
        pre-rendered (data's already loaded — no extra fetch to view a
        different stage) and toggled purely client-side via Alpine's
        `selectedStage`, matching Drawer's own client-driven design
        (component architecture doc, Wave 1) rather than round-tripping to
        the server just to change which already-loaded stage is shown. --}}
        <x-drawer name="stage-detail" title="Stage detail">
            <template x-if="selectedStage === null">
                <div><x-empty-state title="No stage selected" message="Click “View details” on a stage above." /></div>
            </template>

            @foreach ($this->displayStages() as $stageType)
                @php $detail = $this->latestForStage($stageType); @endphp
                @if ($detail)
                    <div x-show="selectedStage === '{{ $stageType->value }}'">
                        <div class="space-y-4">
                            <div>
                                <h4 class="mb-2 font-mono text-[10px] uppercase tracking-wide text-ink-faint">Metadata</h4>
                                <dl class="space-y-1.5 text-sm">
                                    <div class="flex justify-between"><dt class="text-ink-dim">Stage</dt><dd class="text-ink">{{ $detail->stageType->label() }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-ink-dim">Version</dt><dd class="text-ink">v{{ $detail->version }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-ink-dim">Status</dt><dd class="text-ink">{{ $detail->status->label() }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-ink-dim">Confidence tier</dt><dd class="text-ink">{{ $detail->confidenceTier?->label() ?? '—' }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-ink-dim">Strategy version</dt><dd class="text-ink">{{ $detail->strategyVersion ?? '—' }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-ink-dim">Formula version</dt><dd class="text-ink">{{ $detail->formulaVersion ?? '—' }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-ink-dim">Issued by</dt><dd class="text-ink">{{ $detail->issuedBy }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-ink-dim">Computed</dt><dd class="text-ink">{{ $detail->createdAt->diffForHumans() }}</dd></div>
                                </dl>
                            </div>

                            <div>
                                <h4 class="mb-2 font-mono text-[10px] uppercase tracking-wide text-ink-faint">Indicators (outputs)</h4>
                                <div class="space-y-3">
                                    @foreach ($detail->indicatorsBySubIndex() as $group => $indicators)
                                        <div>
                                            @if ($group !== '')
                                                <p class="mb-1 font-mono text-[10px] uppercase tracking-wide text-ink-faint">{{ \App\DTOs\IndicatorDto::humanizeGroup($group) }}</p>
                                            @endif
                                            <dl class="space-y-1">
                                                @foreach ($indicators as $indicator)
                                                    <div class="flex justify-between text-xs">
                                                        <dt class="text-ink-dim">{{ $indicator->label() }}</dt>
                                                        <dd class="text-ink">{{ number_format($indicator->value, 4) }}{{ $indicator->unit ? ' '.$indicator->unit : '' }}</dd>
                                                    </div>
                                                @endforeach
                                            </dl>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div>
                                <h4 class="mb-2 font-mono text-[10px] uppercase tracking-wide text-ink-faint">Inputs</h4>
                                <p class="text-xs text-ink-faint">
                                    Not available yet — the backend records the raw computation snapshot each stage consumed,
                                    but no endpoint exposes it to the frontend today.
                                </p>
                            </div>
                        </div>
                    </div>
                @endif
            @endforeach
        </x-drawer>
    @endif
</div>
