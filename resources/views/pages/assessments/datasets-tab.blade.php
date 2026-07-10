<div wire:init="load" x-data="{ selectedDataset: null, selectedJob: null }">
    @if ($view === 'wizard')
        <button type="button" wire:click="backToCatalog" class="mb-3 font-mono text-xs text-ink-dim hover:text-ink">
            ← Back to datasets
        </button>
        <livewire:assessments.schedule-acquisition-wizard
            :assessment-id="$assessmentId"
            :aoi-id="$aoiId"
            :dataset-sources="$datasetSources"
            :retry-from="$this->retryFromJob()"
            :key="'schedule-wizard-'.$assessmentId.'-'.($retryFromJobId ?? 'new')"
        />
    @elseif (! $loaded && ! $loadError)
        <x-loading-state variant="text" :rows="4" />
    @elseif ($loadError)
        <div class="rounded-lg border border-status-red bg-status-red/10 p-4 text-sm text-status-red">
            {{ $loadError }}
        </div>
    @else
        @if ($actionError)
            <div class="mb-4 rounded-md border border-status-red bg-status-red/10 px-3 py-2 text-sm text-status-red">
                {{ $actionError }}
            </div>
        @endif

        {{-- Assessment Integration — Linked datasets (spec §5) --}}
        <div class="mb-4 rounded-lg border border-line bg-surface-raised p-4">
            <div class="mb-2 flex items-center justify-between">
                <h3 class="text-sm font-semibold text-ink">Linked datasets</h3>
                <button type="button" wire:click="refresh" class="rounded border border-line px-2 py-1 font-mono text-[10px] text-ink-dim hover:bg-surface-sunken">
                    ↺ Refresh status
                </button>
            </div>

            @if ($aoiId === null)
                <p class="text-xs text-ink-faint">Define an AOI on the AOI tab to link acquisitions to this assessment.</p>
            @elseif (count($this->linkedDatasets()) === 0)
                <p class="text-xs text-ink-faint">No datasets acquired against this assessment's AOI yet.</p>
            @else
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($this->linkedDatasets() as $dataset)
                        <button type="button" x-on:click="selectedDataset = '{{ $dataset->id }}'; $dispatch('open-drawer', 'dataset-detail')" class="rounded-md border border-line bg-surface-sunken px-2 py-1 font-mono text-[11px] text-ink-dim hover:bg-surface">
                            {{ $dataset->name }} (v{{ $dataset->version }})
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Provider Status (spec §7) — derived from real job history, not a live health check --}}
        <div class="mb-4 rounded-lg border border-line bg-surface-raised p-4">
            <h3 class="mb-2 text-sm font-semibold text-ink">Provider status</h3>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-5">
                @foreach ($this->providerStatuses() as $entry)
                    @php
                        [$label, $tone] = match ($entry['state']) {
                            'configured' => ['Configured', 'green'],
                            'auth_error' => ['Authentication error', 'red'],
                            'unavailable' => ['Unavailable', 'red'],
                            'pending' => ['Pending', 'amber'],
                            default => ['Not yet used', 'dim'],
                        };
                    @endphp
                    <div>
                        <p class="font-mono text-[10px] uppercase tracking-wide text-ink-faint">{{ $entry['provider']->label() }}</p>
                        <div class="mt-1"><x-status-pill :label="$label" :tone="$tone" /></div>
                    </div>
                @endforeach
            </div>
            <p class="mt-2 text-xs text-ink-faint">Derived from each provider's most recent real acquisition job — the API has no dedicated provider-health endpoint.</p>
        </div>

        {{-- Dataset Catalog (spec §1) --}}
        <div class="mb-4 rounded-lg border border-line bg-surface-raised p-4">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-sm font-semibold text-ink">Dataset catalog</h3>
                <x-permission-gate permission="dataset:manage">
                    <button type="button" wire:click="openWizard" class="rounded-md bg-brand px-3 py-1.5 text-sm font-semibold text-white hover:bg-brand-strong">
                        + Schedule acquisition
                    </button>
                </x-permission-gate>
            </div>

            <div class="mb-3 flex flex-wrap items-center gap-2">
                <input
                    type="text"
                    wire:model.live="search"
                    placeholder="Search name, provider, source…"
                    class="w-64 rounded-md border border-line bg-surface px-3 py-1.5 text-sm text-ink"
                />
                <select wire:model="datasetTypeFilter" class="rounded-md border border-line bg-surface px-2 py-1.5 text-sm text-ink">
                    <option value="">All types</option>
                    @foreach (\App\Enums\DatasetType::cases() as $type)
                        <option value="{{ $type->value }}">{{ $type->label() }}</option>
                    @endforeach
                </select>
                <label class="flex items-center gap-1.5 text-xs text-ink-dim">
                    <input type="checkbox" wire:model="mlrReadyFilter" /> MLR ready
                </label>
                <label class="flex items-center gap-1.5 text-xs text-ink-dim">
                    <input type="checkbox" wire:model="correlationReadyFilter" /> Correlation ready
                </label>
            </div>

            @if (count($this->filteredDatasets()) === 0)
                <x-empty-state icon="⇪" title="No datasets found" message="Schedule an acquisition to catalog your first dataset." />
            @else
                <div class="overflow-hidden rounded-lg border border-line">
                    <table class="w-full text-sm">
                        <thead class="bg-surface-sunken text-left font-mono text-[10px] uppercase tracking-wide text-ink-faint">
                            <tr>
                                <th class="px-4 py-2.5">Name</th>
                                <th class="px-4 py-2.5">Type</th>
                                <th class="px-4 py-2.5">Provider</th>
                                <th class="px-4 py-2.5">Resolution</th>
                                <th class="px-4 py-2.5">CRS</th>
                                <th class="px-4 py-2.5">Status</th>
                                <th class="px-4 py-2.5"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($this->filteredDatasets() as $dataset)
                                <tr class="cursor-pointer hover:bg-surface-sunken" x-on:click="selectedDataset = '{{ $dataset->id }}'; $dispatch('open-drawer', 'dataset-detail')">
                                    <td class="whitespace-nowrap px-4 py-3 font-medium text-ink">{{ $dataset->name }}</td>
                                    <td class="px-4 py-3 text-ink-dim">{{ $dataset->datasetType->label() }}</td>
                                    <td class="px-4 py-3 text-ink-dim">{{ $dataset->provider->label() }}</td>
                                    <td class="px-4 py-3 text-ink-dim">{{ $dataset->spatialResolutionM ? number_format($dataset->spatialResolutionM, 1).' m' : '—' }}</td>
                                    <td class="px-4 py-3 text-ink-dim">{{ $dataset->crs }}</td>
                                    <td class="px-4 py-3"><x-status-pill :label="$dataset->status->label()" :tone="$dataset->status->tone()" /></td>
                                    <td class="px-4 py-3 text-right text-ink-faint">→</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Acquisition Jobs Queue (spec §3) --}}
        <div class="mb-4 rounded-lg border border-line bg-surface-raised p-4">
            <h3 class="mb-3 text-sm font-semibold text-ink">Acquisition jobs</h3>

            @foreach (\App\Enums\AcquisitionJobStatus::cases() as $status)
                @php $jobs = $this->jobsByStatus($status); @endphp
                @if (count($jobs) > 0)
                    <div class="mb-3">
                        <p class="mb-1.5 font-mono text-[10px] uppercase tracking-wide text-ink-faint">{{ $status->label() }} ({{ count($jobs) }})</p>
                        <div class="space-y-1.5">
                            @foreach ($jobs as $job)
                                <div class="flex items-center justify-between rounded-md border border-line bg-surface-sunken px-3 py-2 text-sm">
                                    <button type="button" class="text-left text-ink hover:underline" x-on:click="selectedJob = '{{ $job->id }}'; $dispatch('open-drawer', 'job-timeline')">
                                        {{ $job->sourceReference }} <span class="text-ink-faint">— {{ $job->provider->label() }}</span>
                                    </button>
                                    <div class="flex items-center gap-2">
                                        @if ($job->status->value === 'SCHEDULED')
                                            <x-permission-gate permission="dataset:manage">
                                                <button
                                                    type="button"
                                                    wire:click="launchAcquisition('{{ $job->id }}')"
                                                    wire:loading.attr="disabled"
                                                    wire:target="launchAcquisition('{{ $job->id }}')"
                                                    class="rounded border border-line px-2 py-1 font-mono text-[10px] text-ink-dim hover:bg-surface"
                                                >
                                                    ▶ Launch acquisition
                                                </button>
                                                <button
                                                    type="button"
                                                    disabled
                                                    title="Cancelling a scheduled job isn't supported by the API yet"
                                                    class="rounded border border-line px-2 py-1 font-mono text-[10px] text-ink-faint opacity-50"
                                                >
                                                    ✕ Cancel
                                                </button>
                                            </x-permission-gate>
                                        @endif
                                        @if ($job->status->value === 'FAILED')
                                            <x-permission-gate permission="dataset:manage">
                                                <button type="button" wire:click="retryJob('{{ $job->id }}')" class="rounded border border-line px-2 py-1 font-mono text-[10px] text-ink-dim hover:bg-surface">
                                                    ↻ Retry
                                                </button>
                                            </x-permission-gate>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach

            @if (count($acquisitionJobs) === 0)
                <x-empty-state icon="⇪" title="No acquisition jobs yet" message="Schedule one from the Dataset Catalog above." />
            @endif
        </div>

        {{-- Map (spec §8) --}}
        <div class="mb-4">
            <h3 class="mb-2 text-sm font-semibold text-ink">Map</h3>
            <livewire:shared.map-canvas
                :initial-geojson="$aoiGeometry"
                mode="display"
                :key="'datasets-map-'.$assessmentId"
            />
            <p class="mt-2 text-xs text-ink-faint">
                Showing this assessment's current AOI. Dataset footprint/coverage overlays are not available yet —
                a catalogued Dataset carries no geometry field in the API today, only a free-text spatial_coverage description.
            </p>
        </div>

        {{-- Dataset Details Drawer (spec §2) --}}
        <x-drawer name="dataset-detail" title="Dataset detail">
            <template x-if="selectedDataset === null">
                <div><x-empty-state title="No dataset selected" message="Click a dataset above." /></div>
            </template>

            @foreach ($datasets as $dataset)
                <div x-show="selectedDataset === '{{ $dataset->id }}'">
                    <div class="space-y-4">
                        <div>
                            <h4 class="mb-2 font-mono text-[10px] uppercase tracking-wide text-ink-faint">Metadata</h4>
                            <dl class="space-y-1.5 text-sm">
                                <div class="flex justify-between"><dt class="text-ink-dim">Name</dt><dd class="text-ink">{{ $dataset->name }}</dd></div>
                                <div class="flex justify-between"><dt class="text-ink-dim">Type</dt><dd class="text-ink">{{ $dataset->datasetType->label() }}</dd></div>
                                <div class="flex justify-between"><dt class="text-ink-dim">Provider</dt><dd class="text-ink">{{ $dataset->provider->label() }}</dd></div>
                                <div class="flex justify-between"><dt class="text-ink-dim">Version</dt><dd class="text-ink">v{{ $dataset->version }}</dd></div>
                                <div class="flex justify-between"><dt class="text-ink-dim">Status</dt><dd class="text-ink">{{ $dataset->status->label() }}</dd></div>
                                <div class="flex justify-between"><dt class="text-ink-dim">Acquisition date</dt><dd class="text-ink">{{ $dataset->acquisitionDate }}</dd></div>
                                <div class="flex justify-between"><dt class="text-ink-dim">Resolution</dt><dd class="text-ink">{{ $dataset->spatialResolutionM ? number_format($dataset->spatialResolutionM, 1).' m' : '—' }}</dd></div>
                                <div class="flex justify-between"><dt class="text-ink-dim">Temporal resolution</dt><dd class="text-ink">{{ $dataset->temporalResolution?->label() ?? '—' }}</dd></div>
                                <div class="flex justify-between"><dt class="text-ink-dim">CRS</dt><dd class="text-ink">{{ $dataset->crs }}</dd></div>
                                <div class="flex justify-between"><dt class="text-ink-dim">Processing method</dt><dd class="text-ink">{{ $dataset->processingMethod->label() }}</dd></div>
                                <div class="flex justify-between"><dt class="text-ink-dim">Model used</dt><dd class="text-ink">{{ $dataset->modelUsed ?? '—' }}</dd></div>
                                <div class="flex justify-between"><dt class="text-ink-dim">Catalogued by</dt><dd class="text-ink">{{ $dataset->cataloguedBy }}</dd></div>
                                <div class="flex justify-between"><dt class="text-ink-dim">Catalogued</dt><dd class="text-ink">{{ $dataset->createdAt->diffForHumans() }}</dd></div>
                            </dl>
                        </div>

                        <div>
                            <h4 class="mb-2 font-mono text-[10px] uppercase tracking-wide text-ink-faint">Spatial / temporal coverage</h4>
                            <p class="text-xs text-ink-dim">{{ $dataset->spatialCoverage }}</p>
                            <p class="mt-1 text-xs text-ink-dim">{{ $dataset->temporalCoverageStart->toDateString() }} → {{ $dataset->temporalCoverageEnd->toDateString() }}</p>
                        </div>

                        @if (count($dataset->readiness) > 0)
                            <div>
                                <h4 class="mb-2 font-mono text-[10px] uppercase tracking-wide text-ink-faint">Readiness</h4>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($dataset->readiness as $tag)
                                        <x-status-pill :label="$tag->label()" tone="green" />
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div>
                            <h4 class="mb-2 font-mono text-[10px] uppercase tracking-wide text-ink-faint">Provenance</h4>
                            <dl class="space-y-1.5">
                                @foreach ($dataset->provenance as $entry)
                                    <div class="text-xs">
                                        <span class="font-mono text-ink-faint">{{ $entry->timestamp->diffForHumans() }}</span>
                                        — <span class="font-semibold text-ink">{{ $entry->action }}</span>
                                        <p class="text-ink-dim">{{ $entry->description }}</p>
                                    </div>
                                @endforeach
                            </dl>
                        </div>
                    </div>
                </div>
            @endforeach
        </x-drawer>

        {{-- Job Timeline Drawer (spec §6) --}}
        <x-drawer name="job-timeline" title="Job timeline">
            <template x-if="selectedJob === null">
                <div><x-empty-state title="No job selected" message="Click a job above." /></div>
            </template>

            @foreach ($acquisitionJobs as $job)
                <div x-show="selectedJob === '{{ $job->id }}'">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <h4 class="text-sm font-semibold text-ink">{{ $job->sourceReference }}</h4>
                            <x-status-pill :label="$job->status->label()" :tone="$job->status->tone()" />
                        </div>

                        @if ($job->error)
                            <p class="text-xs text-status-red">{{ $job->error }}</p>
                        @endif

                        <dl class="space-y-1.5 text-sm">
                            <div class="flex justify-between"><dt class="text-ink-dim">Provider</dt><dd class="text-ink">{{ $job->provider->label() }}</dd></div>
                            <div class="flex justify-between"><dt class="text-ink-dim">Format</dt><dd class="text-ink">{{ $job->format->label() }}</dd></div>
                            <div class="flex justify-between"><dt class="text-ink-dim">Scheduled</dt><dd class="text-ink">{{ $job->scheduledAt->diffForHumans() }}</dd></div>
                            <div class="flex justify-between"><dt class="text-ink-dim">Started</dt><dd class="text-ink">{{ $job->startedAt?->diffForHumans() ?? '—' }}</dd></div>
                            <div class="flex justify-between"><dt class="text-ink-dim">Completed</dt><dd class="text-ink">{{ $job->completedAt?->diffForHumans() ?? '—' }}</dd></div>
                        </dl>

                        <div>
                            <h4 class="mb-2 font-mono text-[10px] uppercase tracking-wide text-ink-faint">Timeline</h4>
                            <ol class="space-y-2 border-l-2 border-line pl-4">
                                @foreach ($job->provenance as $entry)
                                    <li class="text-xs">
                                        <span class="font-mono text-ink-faint">{{ $entry->timestamp->diffForHumans() }}</span>
                                        — <span class="font-semibold text-ink">{{ $entry->action }}</span>
                                        <p class="text-ink-dim">{{ $entry->description }}</p>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    </div>
                </div>
            @endforeach
        </x-drawer>
    @endif
</div>
