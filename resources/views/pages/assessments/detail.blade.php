<div x-data="{ tab: 'overview' }">
    @if ($loadError)
        <div class="rounded-lg border border-status-red bg-status-red/10 p-6 text-center text-sm text-status-red">
            {{ $loadError }}
        </div>
    @elseif ($assessment)
        {{-- Header + Status Chip + Action Bar --}}
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-ink">{{ $assessment->name }}</h1>
                <p class="text-sm text-ink-dim">{{ $assessment->hazardType->label() }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-status-chip :status="$assessment->status" />

                <x-permission-gate permission="assessment:manage">
                    @if ($assessment->status->value === 'DRAFT')
                        <button
                            type="button"
                            wire:click="confirmMarkReady"
                            class="rounded-md border border-line px-3 py-1.5 text-sm font-medium text-ink-dim hover:bg-surface-sunken hover:text-ink"
                        >
                            Mark Ready
                        </button>
                    @endif
                </x-permission-gate>

                <x-permission-gate permission="assessment:cancel">
                    @if (in_array($assessment->status->value, ['DRAFT', 'READY', 'RUNNING'], true))
                        <button
                            type="button"
                            wire:click="openCancelPrompt"
                            class="rounded-md border border-status-red px-3 py-1.5 text-sm font-medium text-status-red hover:bg-status-red/10"
                        >
                            Cancel
                        </button>
                    @endif
                </x-permission-gate>
            </div>
        </div>

        @if ($flashMessage)
            <div class="mb-4 rounded-md border border-status-green bg-status-green/10 px-3 py-2 text-sm text-status-green">
                {{ $flashMessage }}
            </div>
        @endif

        @if ($actionError && ! $showCancelPrompt)
            <div class="mb-4 rounded-md border border-status-red bg-status-red/10 px-3 py-2 text-sm text-status-red">
                {{ $actionError }}
            </div>
        @endif

        {{-- Tabs --}}
        <div class="mb-4 flex flex-wrap gap-1 border-b border-line">
            @foreach ([
                'overview' => 'Overview',
                'aoi' => 'AOI',
                'sampling' => 'Sampling',
                'datasets' => 'Datasets',
                'workflow' => 'Workflow',
                'hazard' => 'Hazard Analysis',
                'riskMap' => 'Risk Map',
                'prediction' => 'Prediction',
                'validation' => 'Validation',
                'reports' => 'Reports',
                'audit' => 'Audit Trail',
            ] as $key => $label)
                <button
                    type="button"
                    x-on:click="tab = '{{ $key }}'"
                    x-bind:class="tab === '{{ $key }}' ? 'border-brand text-brand-strong' : 'border-transparent text-ink-dim hover:text-ink'"
                    class="border-b-2 px-3 py-2 text-sm font-medium"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>

        {{-- Overview (real) --}}
        <div x-show="tab === 'overview'">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-lg border border-line bg-surface-raised p-4">
                    <p class="font-mono text-[10px] uppercase tracking-wide text-ink-faint">Created by</p>
                    <p class="mt-1 text-sm text-ink">{{ $assessment->createdBy }}</p>
                </div>
                <div class="rounded-lg border border-line bg-surface-raised p-4">
                    <p class="font-mono text-[10px] uppercase tracking-wide text-ink-faint">Created</p>
                    <p class="mt-1 text-sm text-ink">{{ $assessment->createdAt->diffForHumans() }}</p>
                </div>
                <div class="rounded-lg border border-line bg-surface-raised p-4">
                    <p class="font-mono text-[10px] uppercase tracking-wide text-ink-faint">AOI</p>
                    <p class="mt-1 text-sm text-ink">
                        @if ($aoi)
                            Defined — v{{ $aoi->version }}, {{ number_format($aoi->areaM2 / 1_000_000, 1) }} km²
                        @else
                            Not defined yet
                        @endif
                    </p>
                </div>
            </div>
        </div>

        {{-- AOI (real) --}}
        <div x-show="tab === 'aoi'">
            <h2 class="mb-2 text-sm font-semibold text-ink">Area of Interest</h2>
            <p class="mb-3 text-xs text-ink-dim">
                Draw a polygon, then double-click to finish — it saves against this assessment automatically.
                Drawing again over an existing AOI replaces it with a new version; nothing is ever deleted.
                Export downloads whatever polygon is currently shown as a <code>.geojson</code> file.
            </p>

            @if (auth()->user()?->hasPermission(\App\Enums\PermissionCode::AssessmentManage))
                <livewire:shared.map-canvas
                    :initial-geojson="$aoi?->geometry"
                    mode="draw"
                    :key="'aoi-map-'.$assessmentId"
                />
            @else
                <livewire:shared.map-canvas
                    :initial-geojson="$aoi?->geometry"
                    mode="display"
                    :key="'aoi-map-'.$assessmentId"
                />
            @endif

            @if ($aoi)
                {{-- AOI Details + Metadata panels — no extra fetch needed, $aoi is already loaded by the parent's mount() --}}
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="rounded-lg border border-line bg-surface-raised p-4">
                        <h3 class="mb-2 text-sm font-semibold text-ink">Details</h3>
                        <dl class="space-y-1.5 text-sm">
                            <div class="flex justify-between"><dt class="text-ink-dim">Name</dt><dd class="text-ink">{{ $aoi->name }}</dd></div>
                            <div class="flex justify-between"><dt class="text-ink-dim">Active version</dt><dd class="text-ink">v{{ $aoi->version }}</dd></div>
                            <div class="flex justify-between"><dt class="text-ink-dim">Source</dt><dd class="text-ink">{{ $aoi->source }}</dd></div>
                            <div class="flex justify-between"><dt class="text-ink-dim">Created</dt><dd class="text-ink">{{ $aoi->createdAt->diffForHumans() }}</dd></div>
                            <div class="flex justify-between"><dt class="text-ink-dim">Created by</dt><dd class="text-ink">{{ $aoi->createdBy }}</dd></div>
                        </dl>
                    </div>
                    <div class="rounded-lg border border-line bg-surface-raised p-4">
                        <h3 class="mb-2 text-sm font-semibold text-ink">Geometry statistics</h3>
                        <dl class="space-y-1.5 text-sm">
                            <div class="flex justify-between"><dt class="text-ink-dim">Area</dt><dd class="text-ink">{{ number_format($aoi->areaKm2(), 2) }} km²</dd></div>
                            <div class="flex justify-between"><dt class="text-ink-dim">Perimeter</dt><dd class="text-ink">{{ number_format($aoi->perimeterKm(), 2) }} km</dd></div>
                            <div class="flex justify-between"><dt class="text-ink-dim">Centroid</dt><dd class="text-ink">{{ number_format($aoi->centroidLatitude, 4) }}, {{ number_format($aoi->centroidLongitude, 4) }}</dd></div>
                        </dl>
                    </div>
                </div>

                <div class="mt-4">
                    <livewire:assessments.aoi-version-history
                        :assessment-id="$assessmentId"
                        :key="'aoi-history-'.$assessmentId"
                    />
                </div>
            @endif
        </div>

        {{-- Sampling (real) --}}
        <div x-show="tab === 'sampling'">
            <livewire:assessments.sampling-tab
                :assessment-id="$assessmentId"
                :aoi-id="$aoi?->id"
                :aoi-geometry="$aoi?->geometry"
                :key="'sampling-tab-'.$assessmentId"
            />
        </div>

        {{-- Datasets (real) --}}
        <div x-show="tab === 'datasets'">
            <livewire:assessments.datasets-tab
                :assessment-id="$assessmentId"
                :aoi-id="$aoi?->id"
                :aoi-geometry="$aoi?->geometry"
                :key="'datasets-tab-'.$assessmentId"
            />
        </div>

        {{-- Workflow (real) --}}
        <div x-show="tab === 'workflow'">
            <livewire:assessments.workflow-timeline
                :assessment-id="$assessmentId"
                :hazard-type="$assessment->hazardType"
                :assessment-status="$assessment->status"
                :assessment-created-at="$assessment->createdAt"
                :assessment-created-by="$assessment->createdBy"
                :aoi-id="$aoi?->id"
                :key="'workflow-'.$assessmentId"
            />
        </div>

        {{-- Hazard Analysis (real) — a single generic screen for every hazard type (Wave 4 spec §1); renders whichever hazard strategy $assessment->hazardType resolves to (FIRAS/WRRAS/...), never a separate page per system. --}}
        <div x-show="tab === 'hazard'">
            <livewire:assessments.hazard-analysis-tab
                :assessment-id="$assessmentId"
                :hazard-type="$assessment->hazardType"
                :aoi-geometry="$aoi?->geometry"
                :key="'hazard-'.$assessmentId"
            />
        </div>

        {{-- Risk Map (real, Wave 8) — consumes Sprint C's real GeoJSON Risk Layer API; auto-loads/refreshes on the same 'assessment-status-changed' event HazardAnalysisTab already listens to, so a freshly-completed RISK stage's layer appears with no manual refresh. --}}
        <div x-show="tab === 'riskMap'">
            <livewire:assessments.risk-map-tab
                :assessment-id="$assessmentId"
                :aoi-geometry="$aoi?->geometry"
                :key="'risk-map-tab-'.$assessmentId"
            />
        </div>

        {{-- Prediction (real) --}}
        <div x-show="tab === 'prediction'">
            <livewire:assessments.prediction-tab
                :assessment-id="$assessmentId"
                :hazard-type="$assessment->hazardType"
                :key="'prediction-'.$assessmentId"
            />
        </div>

        {{-- Validation (real) --}}
        <div x-show="tab === 'validation'">
            <livewire:assessments.validation-tab
                :assessment-id="$assessmentId"
                :key="'validation-'.$assessmentId"
            />
        </div>

        {{-- Reports (real, Wave 9) --}}
        <div x-show="tab === 'reports'">
            <livewire:assessments.reports-tab
                :assessment-id="$assessmentId"
                :key="'reports-tab-'.$assessmentId"
            />
        </div>

        {{-- Audit Trail (placeholder — no API exposes the outbox event log yet) --}}
        <div x-show="tab === 'audit'">
            <x-empty-state icon="▤" title="Audit Trail" message="Not available yet — the backend records every domain event, but no endpoint exposes it to the frontend today." />
        </div>
    @endif

    {{-- Cancel prompt — a real free-text reason, which the shared ConfirmDialog (Wave 1) doesn't support, so it's its own small inline overlay rather than a change to that component. --}}
    @if ($showCancelPrompt)
        <div class="fixed inset-0 z-[55] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/40" wire:click="$set('showCancelPrompt', false)"></div>

            <div class="relative w-full max-w-md rounded-lg border border-line bg-surface-raised p-6 shadow-lg">
                <h2 class="text-base font-bold text-ink">Cancel this assessment?</h2>
                <p class="mt-2 text-sm text-ink-dim">This can be reached from DRAFT, READY, or RUNNING — a reason is required.</p>

                @if ($actionError)
                    <div class="mt-3 rounded-md border border-status-red bg-status-red/10 px-3 py-2 text-xs text-status-red">
                        {{ $actionError }}
                    </div>
                @endif

                <div class="mt-4">
                    <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Reason</label>
                    <textarea
                        wire:model="cancelReason"
                        rows="3"
                        class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
                    ></textarea>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <button
                        type="button"
                        wire:click="$set('showCancelPrompt', false)"
                        class="rounded-md border border-line px-4 py-1.5 text-sm font-medium text-ink-dim hover:bg-surface-sunken hover:text-ink"
                    >
                        Back
                    </button>
                    <button
                        type="button"
                        wire:click="cancel"
                        wire:loading.attr="disabled"
                        wire:target="cancel"
                        class="rounded-md bg-status-red px-4 py-1.5 text-sm font-semibold text-white hover:opacity-90 disabled:opacity-60"
                    >
                        Confirm cancellation
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
