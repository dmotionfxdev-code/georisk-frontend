<div wire:init="load">
    <div class="mb-6">
        <h1 class="text-xl font-bold text-ink">Remote Sensing</h1>
        <p class="text-sm text-ink-dim">
            Real Google Earth Engine acquisitions (Sprint 14) across every assessment in this tenant. This
            module is honest about two structural gaps in the real backend: there is no live per-scene
            satellite catalog (only a reference catalog of the six supported collections, below), and there
            is no raster/thumbnail preview capability — GEE composites are read as AOI-mean scalar
            statistics only, never per-pixel imagery.
        </p>
    </div>

    <div class="mb-4 flex flex-wrap gap-1 border-b border-line">
        @foreach ([
            'dashboard' => 'Dashboard',
            'catalog' => 'Satellite Catalog',
            'acquire' => 'Acquire & Preview',
            'history' => 'Acquisition History',
            'configuration' => 'Configuration',
        ] as $key => $label)
            <button type="button" wire:click="switchTab('{{ $key }}')" class="border-b-2 px-3 py-2 text-sm font-medium {{ $tab === $key ? 'border-brand text-brand-strong' : 'border-transparent text-ink-dim hover:text-ink' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    @if ($loadError)
        <div class="mb-4 rounded-md border border-status-red bg-status-red/10 px-3 py-2 text-sm text-status-red">{{ $loadError }}</div>
    @endif

    @if (! $loaded && ! $loadError)
        <x-loading-state variant="table" :rows="4" />
    @else
        {{-- ============ DASHBOARD TAB ============ --}}
        <div @if ($tab !== 'dashboard') style="display:none" @endif>
            <div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                <x-kpi-tile label="Recent Acquisitions" :value="count($this->recentAcquisitions())" />
                <x-kpi-tile label="Processing Queue" :value="count($this->processingQueue())" />
                <x-kpi-tile label="Completed (GEE)" :value="$this->geeJobCounts()['completed']" />
                <x-kpi-tile label="Failed (GEE)" :value="$this->geeJobCounts()['failed']" />
                <x-kpi-tile label="Total GEE Jobs" :value="$this->geeJobCounts()['total']" />
                <x-kpi-tile label="Dataset Sources" :value="count($datasetSources)" />
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <div>
                    <h2 class="mb-2 text-sm font-semibold text-ink">Recent Acquisitions</h2>
                    @forelse ($this->recentAcquisitions() as $job)
                        <div class="mb-2 flex items-center justify-between rounded-lg border border-line p-2 text-xs">
                            <div class="min-w-0">
                                <p class="truncate font-medium text-ink">{{ $job->sourceReference }}</p>
                                <p class="text-ink-dim">{{ $job->remoteSensingSource?->label() ?? $job->provider->label() }} &middot; {{ $job->scheduledAt->diffForHumans() }}</p>
                            </div>
                            <x-status-chip :status="$job->status" />
                        </div>
                    @empty
                        <p class="text-xs text-ink-dim">No acquisitions yet.</p>
                    @endforelse
                </div>

                <div>
                    <h2 class="mb-2 text-sm font-semibold text-ink">Processing Queue</h2>
                    <p class="mb-2 text-xs text-ink-dim">Real jobs not yet finished. This backend executes synchronously within one request — a job normally only sits here between being scheduled and a user clicking "Execute," never mid-flight.</p>
                    @forelse ($this->processingQueue() as $job)
                        <div class="mb-2 flex items-center justify-between rounded-lg border border-line p-2 text-xs">
                            <p class="truncate font-medium text-ink">{{ $job->sourceReference }}</p>
                            <x-status-chip :status="$job->status" />
                        </div>
                    @empty
                        <p class="text-xs text-ink-dim">Nothing queued right now.</p>
                    @endforelse
                </div>

                <div>
                    <h2 class="mb-2 text-sm font-semibold text-ink">Latest Imagery (real computed spectral indices)</h2>
                    @forelse ($this->latestImagery() as $job)
                        <div class="mb-2 rounded-lg border border-line p-2 text-xs">
                            <p class="font-medium text-ink">{{ $job->remoteSensingSource?->label() }} &middot; {{ $job->completedAt?->diffForHumans() }}</p>
                            @if ($job->extractedFeatures)
                                <p class="mt-1 text-ink-dim">{{ collect($job->extractedFeatures)->map(fn($v, $k) => "$k=".number_format($v, 4))->implode(', ') }}</p>
                            @else
                                <p class="mt-1 text-ink-faint">No spectral indices were requested for this job.</p>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-ink-dim">No completed Google Earth Engine acquisitions yet.</p>
                    @endforelse
                </div>

                <div>
                    <h2 class="mb-2 text-sm font-semibold text-ink">Cloud Coverage</h2>
                    <p class="mb-2 text-xs text-ink-dim">The real backend never returns a numeric cloud-cover percentage for a composite image — shown honestly below is the real count of completed jobs eligible for cloud masking (Sentinel-2/Landsat only) versus how many actually had it applied.</p>
                    @php($cloud = $this->cloudMaskingSummary())
                    <p class="text-sm text-ink">{{ $cloud['applied'] }} / {{ $cloud['eligible'] }} eligible jobs had cloud masking applied</p>
                </div>

                <div>
                    <h2 class="mb-2 text-sm font-semibold text-ink">Dataset Usage (completed acquisitions by satellite)</h2>
                    <div class="space-y-1">
                        @foreach ($this->datasetUsageBySource() as $sourceValue => $count)
                            <div class="flex justify-between text-xs">
                                <span class="text-ink-dim">{{ \App\Enums\RemoteSensingSource::from($sourceValue)->label() }}</span>
                                <span class="font-mono text-ink">{{ $count }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div>
                    <h2 class="mb-2 text-sm font-semibold text-ink">Storage Consumption</h2>
                    <p class="text-xs text-ink-dim">Not available — the real backend exposes no byte-size/storage-usage field for any acquisition or dataset (no object-storage backend is wired in this platform; GEE-fetched imagery is read for its statistics and discarded, never persisted). This is disclosed here rather than showing a fabricated number.</p>
                </div>
            </div>
        </div>

        {{-- ============ SATELLITE CATALOG TAB ============ --}}
        <div @if ($tab !== 'catalog') style="display:none" @endif>
            <div class="mb-4 rounded-lg border border-status-amber bg-status-amber/10 p-3 text-xs text-status-amber">
                This is a static reference catalog of the six real Earth Engine collections this platform's
                connector supports — not a live per-scene browser. The real API has no endpoint to search or
                list individual scenes (no per-scene acquisition date or cloud-cover percentage is ever
                returned). "Last acquired" below is real, per-tenant job history; everything else is
                documented, citable fact about the named collection.
            </div>

            @php($availability = $this->geeAvailability())
            <div class="mb-4 rounded-lg border border-line bg-surface-raised p-3 text-xs">
                <p class="font-semibold text-ink">Google Earth Engine availability in this environment</p>
                <p class="mt-1 text-ink-dim">
                    <span class="rounded px-1.5 py-0.5 font-mono text-[10px] font-bold uppercase {{ match($availability['state']) { 'configured' => 'bg-status-green text-white', 'not_configured', 'error' => 'bg-status-red text-white', default => 'bg-status-neutral text-ink' } }}">
                        {{ str_replace('_', ' ', $availability['state']) }}
                    </span>
                    {{ $availability['detail'] }}
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-line text-ink-faint">
                            <th class="py-2 pr-3 font-mono uppercase">Mission</th>
                            <th class="py-2 pr-3 font-mono uppercase">Processing Level</th>
                            <th class="py-2 pr-3 font-mono uppercase">Resolution</th>
                            <th class="py-2 pr-3 font-mono uppercase">Coverage</th>
                            <th class="py-2 pr-3 font-mono uppercase">Computable Indices</th>
                            <th class="py-2 pr-3 font-mono uppercase">Last Acquired (this tenant)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($this->catalogRows() as $row)
                            <tr class="border-b border-line/50">
                                <td class="py-2 pr-3 text-ink">{{ $row['mission'] }}<br><span class="font-mono text-[10px] text-ink-faint">{{ $row['collectionAssetId'] }}</span></td>
                                <td class="py-2 pr-3 text-ink-dim">{{ $row['processingLevel'] }}</td>
                                <td class="py-2 pr-3 text-ink-dim">{{ $row['resolutionMetres'] >= 1000 ? number_format($row['resolutionMetres'] / 1000, 1).' km' : $row['resolutionMetres'].' m' }}</td>
                                <td class="py-2 pr-3 text-ink-dim">{{ $row['coverage'] }}</td>
                                <td class="py-2 pr-3 text-ink-dim">{{ count($row['computableIndices']) === 0 ? 'None (no optical/thermal band in this pipeline)' : implode(', ', array_map(fn($i) => $i->label(), $row['computableIndices'])) }}</td>
                                <td class="py-2 pr-3 text-ink-dim">
                                    @php($last = $this->lastAcquiredAt($row['source']))
                                    {{ $last ? $last->diffForHumans() : 'Never acquired in this tenant' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ============ ACQUIRE & PREVIEW TAB ============ --}}
        <div @if ($tab !== 'acquire') style="display:none" @endif>
            @if ($acquireError)
                <div class="mb-4 rounded-md border border-status-red bg-status-red/10 px-3 py-2 text-sm text-status-red">{{ $acquireError }}</div>
            @endif

            @if ($this->geeDatasetSourceId() === null)
                <div class="mb-4 rounded-lg border border-status-amber bg-status-amber/10 p-3 text-xs text-status-amber">
                    No Google Earth Engine dataset source is registered yet — every acquisition job requires one.
                    <x-permission-gate permission="dataset:manage">
                        <button type="button" wire:click="registerGeeDatasetSource" class="ml-2 rounded-md bg-brand px-2 py-1 text-white hover:opacity-90">Register one now</button>
                    </x-permission-gate>
                </div>
            @endif

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <div class="space-y-4">
                    <div>
                        <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Assessment (its real AOI is used)</label>
                        <select wire:model.live="acquireAssessmentId" class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink">
                            <option value="">Choose an assessment…</option>
                            @foreach ($assessmentOptions as $a)
                                <option value="{{ $a->id }}">{{ $a->name }}</option>
                            @endforeach
                        </select>
                        @if ($acquireAoiError)
                            <p class="mt-1 text-xs text-status-red">{{ $acquireAoiError }}</p>
                        @elseif ($acquireAoiId)
                            <p class="mt-1 text-xs text-status-green">Real AOI resolved: {{ $acquireAoiId }}</p>
                        @endif
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Satellite</label>
                        <select wire:model.live="acquireRemoteSensingSource" class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink">
                            @foreach (\App\Enums\RemoteSensingSource::cases() as $option)
                                <option value="{{ $option->value }}">{{ $option->label() }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-ink-faint">
                            Resolution: {{ \App\Support\SatelliteCatalog::resolutionMetres(\App\Enums\RemoteSensingSource::from($acquireRemoteSensingSource)) }} m (native, fixed — the real API has no resolution parameter; every job reads at this collection's native ground-sample-distance).
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Date range start</label>
                            <input type="date" wire:model="acquireTemporalStart" class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Date range end</label>
                            <input type="date" wire:model="acquireTemporalEnd" class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink" />
                        </div>
                    </div>

                    <div>
                        <label class="flex items-center gap-2 text-xs text-ink-dim">
                            <input type="checkbox" wire:model.live="acquireUseComparisonWindow" />
                            Add a comparison window (for dNBR pre/post-fire comparison)
                        </label>
                        @if ($acquireUseComparisonWindow)
                            <div class="mt-2 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <input type="date" wire:model="acquireComparisonStart" class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink" />
                                <input type="date" wire:model="acquireComparisonEnd" class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink" />
                            </div>
                        @endif
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Cloud threshold</label>
                        <p class="mb-1 text-xs text-ink-faint">The real API has no numeric cloud-cover threshold parameter — only an on/off Cloud Masking preprocessing step (QA-band masking, Sentinel-2/Landsat only).</p>
                        <div class="flex flex-wrap gap-3">
                            @foreach (\App\Enums\PreprocessingStep::cases() as $option)
                                <label class="flex cursor-pointer items-center gap-2 text-sm text-ink-dim">
                                    <input type="checkbox" wire:model="acquireRequestedPreprocessing" value="{{ $option->value }}" />
                                    {{ $option->label() }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Spectral index</label>
                        <div class="flex flex-wrap gap-3">
                            @foreach (\App\Enums\SpectralIndex::cases() as $option)
                                @php($computable = in_array($option, $this->computableIndicesForAcquireSource(), true))
                                <label class="flex items-center gap-2 text-sm {{ $computable ? 'cursor-pointer text-ink-dim' : 'cursor-not-allowed text-ink-faint' }}" title="{{ $computable ? '' : 'Not computable for this satellite — missing required band(s)' }}">
                                    <input type="checkbox" wire:model="acquireRequestedIndices" value="{{ $option->value }}" @disabled(! $computable) />
                                    {{ $option->label() }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <x-permission-gate permission="dataset:manage">
                        <button
                            type="button"
                            wire:click="submitAcquisition"
                            wire:loading.attr="disabled"
                            wire:target="submitAcquisition"
                            class="w-full rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-strong disabled:opacity-60"
                        >
                            <span wire:loading.remove wire:target="submitAcquisition">Acquire imagery</span>
                            <span wire:loading wire:target="submitAcquisition">Acquiring (real, synchronous)…</span>
                        </button>
                    </x-permission-gate>
                </div>

                <div>
                    <h2 class="mb-2 text-sm font-semibold text-ink">Preview</h2>
                    <p class="mb-3 text-xs text-ink-dim">
                        True Color and False Color previews are <strong>not available</strong> — this backend has no
                        raster/tile pipeline (no GDAL/rasterio dependency exists anywhere in this platform); GEE
                        composites are read only as AOI-mean scalar band statistics via <code>reduceRegion</code>,
                        never per-pixel imagery. What follows is the real computed spectral-index value(s) for your
                        chosen AOI/date range, shown immediately after a real (persisted) acquisition job completes —
                        there is no non-persisting "dry run" preview endpoint on the real API.
                    </p>

                    @if ($acquireResultJob)
                        <div class="rounded-lg border border-line bg-surface-raised p-3 text-xs">
                            <div class="mb-2 flex items-center justify-between">
                                <span class="font-medium text-ink">{{ $acquireResultJob->sourceReference }}</span>
                                <x-status-chip :status="$acquireResultJob->status" />
                            </div>
                            @if ($acquireResultJob->status === \App\Enums\AcquisitionJobStatus::Completed)
                                <p class="text-ink-dim">Applied preprocessing: {{ count($acquireResultJob->appliedPreprocessing) === 0 ? 'None' : implode(', ', array_map(fn($s) => $s->label(), $acquireResultJob->appliedPreprocessing)) }}</p>
                                @if ($acquireResultJob->extractedFeatures)
                                    <div class="mt-2 space-y-1">
                                        @foreach ($acquireResultJob->extractedFeatures as $index => $value)
                                            <div class="flex justify-between rounded bg-brand-soft/30 px-2 py-1">
                                                <span class="font-mono font-semibold text-brand-strong">{{ $index }}</span>
                                                <span class="font-mono text-ink">{{ number_format($value, 4) }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                                @if ($acquireResultJob->skippedFeatures)
                                    <div class="mt-2 space-y-1">
                                        @foreach ($acquireResultJob->skippedFeatures as $index => $reason)
                                            <p class="text-status-amber">{{ $index }}: {{ $reason }}</p>
                                        @endforeach
                                    </div>
                                @endif
                            @else
                                <p class="text-status-red">{{ $acquireResultJob->error }}</p>
                            @endif
                        </div>
                    @else
                        <p class="text-xs text-ink-faint">No acquisition run yet this session.</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- ============ ACQUISITION HISTORY TAB ============ --}}
        <div @if ($tab !== 'history') style="display:none" @endif>
            <div class="mb-3 rounded-md border border-status-amber bg-status-amber/10 px-3 py-2 text-xs text-status-amber">
                Re-download is not offered here: the real backend has no content-download endpoint for any
                acquisition or dataset, for any provider — GEE-fetched imagery is read for its statistics
                and discarded (no object storage is wired), and even Local Upload's original bytes are never
                exposed back out via any route.
            </div>

            <div class="mb-3 flex flex-wrap gap-2">
                <input type="text" wire:model.live="historySearch" placeholder="Search source/provider/satellite…" class="rounded-md border border-line bg-surface px-3 py-1.5 text-sm" />
                <select wire:model.live="historyStatusFilter" class="rounded-md border border-line bg-surface px-3 py-1.5 text-sm">
                    <option value="">All statuses</option>
                    @foreach (\App\Enums\AcquisitionJobStatus::cases() as $status)
                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                    @endforeach
                </select>
                <select wire:model.live="historySourceFilter" class="rounded-md border border-line bg-surface px-3 py-1.5 text-sm">
                    <option value="">All satellites</option>
                    @foreach (\App\Enums\RemoteSensingSource::cases() as $source)
                        <option value="{{ $source->value }}">{{ $source->label() }}</option>
                    @endforeach
                </select>
                <span class="self-center text-xs text-ink-faint">{{ count($this->filteredJobs()) }} of {{ count($jobs) }} jobs</span>
            </div>

            <p class="mb-3 text-xs text-ink-faint">
                Note: this table shows every real job in the tenant with its raw AOI id — assessment names
                are not resolved here (the real API has no reverse lookup from an AOI id to its owning
                assessment without an extra per-assessment call); open the relevant assessment's own
                Datasets tab for full assessment context.
            </p>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-line text-ink-faint">
                            <th class="py-2 pr-3 font-mono uppercase">Source Reference</th>
                            <th class="py-2 pr-3 font-mono uppercase">Satellite</th>
                            <th class="py-2 pr-3 font-mono uppercase">Status</th>
                            <th class="py-2 pr-3 font-mono uppercase">Scheduled</th>
                            <th class="py-2 pr-3 font-mono uppercase">Completed</th>
                            <th class="py-2 pr-3 font-mono uppercase">Error</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->paginatedJobs() as $job)
                            <tr class="border-b border-line/50">
                                <td class="py-2 pr-3 text-ink">{{ $job->sourceReference }}</td>
                                <td class="py-2 pr-3 text-ink-dim">{{ $job->remoteSensingSource?->label() ?? '—' }}</td>
                                <td class="py-2 pr-3"><x-status-chip :status="$job->status" /></td>
                                <td class="py-2 pr-3 text-ink-dim">{{ $job->scheduledAt->diffForHumans() }}</td>
                                <td class="py-2 pr-3 text-ink-dim">{{ $job->completedAt?->diffForHumans() ?? '—' }}</td>
                                <td class="py-2 pr-3 text-status-red">{{ $job->error ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-4 text-center text-ink-faint">No jobs match these filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3 flex items-center justify-between text-xs text-ink-dim">
                <span>Page {{ $historyPage }} of {{ $this->historyTotalPages() }}</span>
                <div class="flex gap-2">
                    <button type="button" wire:click="goToHistoryPage({{ $historyPage - 1 }})" @disabled($historyPage <= 1) class="rounded-md border border-line px-3 py-1.5 disabled:opacity-40">Previous</button>
                    <button type="button" wire:click="goToHistoryPage({{ $historyPage + 1 }})" @disabled($historyPage >= $this->historyTotalPages()) class="rounded-md border border-line px-3 py-1.5 disabled:opacity-40">Next</button>
                </div>
            </div>
        </div>

        {{-- ============ CONFIGURATION TAB ============ --}}
        <div @if ($tab !== 'configuration') style="display:none" @endif>
            <div class="mb-4 rounded-lg border border-line bg-surface-raised p-4 text-xs">
                <h2 class="mb-2 text-sm font-semibold text-ink">Earth Engine Credentials</h2>
                <p class="text-ink-dim">
                    Service Account email, Private Key, and Project ID are configured via server-side
                    environment variables in this platform (<code>GEE_SERVICE_ACCOUNT_EMAIL</code>,
                    <code>GEE_SERVICE_ACCOUNT_PRIVATE_KEY</code>, <code>GEE_PROJECT_ID</code>) at deploy time.
                    There is no backend API to view, set, or update them at runtime — this frontend never has
                    access to their values, so they can never be exposed here, by construction. Configuring
                    them requires redeploying/restarting the backend process with the real credentials set.
                </p>
            </div>

            <x-role-gate minimum="ADMIN">
                <div class="rounded-lg border border-line bg-surface-raised p-4">
                    <h2 class="mb-2 text-sm font-semibold text-ink">Test Earth Engine Connectivity</h2>
                    <p class="mb-3 text-xs text-ink-dim">
                        The only genuine validation possible: this runs a real, minimal Google Earth Engine
                        acquisition (Sentinel-2, a 10-day window, no indices) against a chosen assessment's
                        real AOI, and reports its real outcome. There is no dry-run/no-op check on the real
                        API — this creates one real, persisted AcquisitionJob in your tenant, exactly like
                        any other acquisition.
                    </p>

                    @if ($testError)
                        <div class="mb-3 rounded-md border border-status-red bg-status-red/10 px-3 py-2 text-status-red">{{ $testError }}</div>
                    @endif

                    <div class="flex flex-wrap items-center gap-2">
                        <select wire:model.live="testAssessmentId" class="rounded-md border border-line bg-surface px-3 py-1.5 text-sm">
                            <option value="">Choose an assessment…</option>
                            @foreach ($assessmentOptions as $a)
                                <option value="{{ $a->id }}">{{ $a->name }}</option>
                            @endforeach
                        </select>
                        <button type="button" wire:click="testConnectivity" wire:loading.attr="disabled" wire:target="testConnectivity" class="rounded-md bg-brand px-3 py-1.5 text-sm font-medium text-white hover:opacity-90 disabled:opacity-60">
                            Test connectivity
                        </button>
                    </div>
                    @if ($testAoiError)
                        <p class="mt-1 text-xs text-status-red">{{ $testAoiError }}</p>
                    @endif

                    @if ($testResultJob)
                        <div class="mt-3 rounded-lg border p-3 text-xs {{ $testResultJob->status === \App\Enums\AcquisitionJobStatus::Completed ? 'border-status-green bg-status-green/10' : 'border-status-red bg-status-red/10' }}">
                            <div class="mb-1 flex items-center gap-2">
                                <x-status-chip :status="$testResultJob->status" />
                                <span class="font-medium text-ink">{{ $testResultJob->status === \App\Enums\AcquisitionJobStatus::Completed ? 'Configured and reachable' : 'Not reachable' }}</span>
                            </div>
                            @if ($testResultJob->error)
                                <p class="text-ink">{{ $testResultJob->error }}</p>
                            @endif
                        </div>
                    @endif
                </div>
            </x-role-gate>
        </div>
    @endif
</div>
