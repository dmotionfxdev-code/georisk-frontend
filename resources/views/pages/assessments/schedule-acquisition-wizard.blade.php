<div>
    <div class="mb-4 flex items-center gap-2 font-mono text-xs text-ink-faint">
        @foreach (['Provider', 'Dataset', 'AOI', 'Processing', 'Review'] as $i => $label)
            <span class="{{ $step === $i + 1 ? 'text-brand-strong font-semibold' : '' }}">{{ $i + 1 }}. {{ $label }}</span>
            @if (! $loop->last)
                <span class="text-ink-faint">→</span>
            @endif
        @endforeach
    </div>

    @if ($submitError)
        <div class="mb-4 rounded-md border border-status-red bg-status-red/10 px-3 py-2 text-xs text-status-red">
            {{ $submitError }}
        </div>
    @endif

    {{-- Step 1 — Provider --}}
    @if ($step === 1)
        <div class="space-y-4">
            <div>
                <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Provider</label>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    @foreach ($this->providers() as $option)
                        <label class="flex cursor-pointer items-center gap-2 rounded-md border px-3 py-2 text-sm {{ $provider === $option->value ? 'border-brand bg-brand-soft' : 'border-line' }}">
                            <input type="radio" wire:model="provider" value="{{ $option->value }}" />
                            {{ $option->label() }}
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex justify-end">
                <button type="button" wire:click="goToStep(2)" class="rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-strong">
                    Next
                </button>
            </div>
        </div>
    @endif

    {{-- Step 2 — Dataset --}}
    @if ($step === 2)
        <div class="space-y-4">
            <div>
                <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Dataset source</label>
                @if (count($datasetSources) === 0)
                    <p class="text-xs text-ink-faint">No dataset sources registered yet — ask an Admin to register one first.</p>
                @else
                    <select wire:model="datasetSourceId" class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink">
                        <option value="">Choose a dataset source…</option>
                        @foreach ($datasetSources as $source)
                            <option value="{{ $source->id }}">{{ $source->name }} ({{ $source->provider->label() }})</option>
                        @endforeach
                    </select>
                @endif
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Source reference</label>
                <input
                    type="text"
                    wire:model="sourceReference"
                    placeholder="{{ $this->isLocalUpload() ? 'A name for this upload' : 'Collection/product identifier' }}"
                    class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink"
                />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Format</label>
                    <select wire:model="format" class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink">
                        @foreach ($this->formats() as $option)
                            <option value="{{ $option->value }}">{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Declared CRS</label>
                    <input type="text" wire:model="declaredCrs" class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink" />
                </div>
            </div>

            @if ($this->isLocalUpload())
                <div>
                    <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">File</label>
                    <input type="file" wire:model="uploadedFile" class="block w-full text-sm text-ink-dim" />
                    <div wire:loading wire:target="uploadedFile" class="mt-1 text-xs text-ink-faint">Uploading…</div>
                    @error('uploadedFile') <p class="mt-1 text-xs text-status-red">{{ $message }}</p> @enderror
                </div>
            @endif

            <div class="flex justify-between">
                <button type="button" wire:click="goToStep(1)" class="rounded-md border border-line px-4 py-2 text-sm font-medium text-ink-dim hover:bg-surface-sunken">
                    Back
                </button>
                <button type="button" wire:click="goToStep(3)" class="rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-strong">
                    Next
                </button>
            </div>
        </div>
    @endif

    {{-- Step 3 — AOI (only meaningful for Google Earth Engine) --}}
    @if ($step === 3)
        <div class="space-y-4">
            @if ($this->isGoogleEarthEngine())
                <div class="rounded-md border border-status-amber bg-status-amber/10 px-3 py-2 text-xs text-status-amber">
                    Google Earth Engine jobs require an AOI — reduceRegion/getDownloadURL both need a bounded region.
                </div>

                @if ($aoiId === null)
                    <p class="text-xs text-status-red">This assessment has no AOI defined yet — define one on the AOI tab first.</p>
                @else
                    <label class="flex items-center gap-2 text-sm text-ink-dim">
                        <input type="checkbox" wire:model="useAssessmentAoi" />
                        Use this assessment's current AOI
                    </label>
                @endif

                <div>
                    <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Remote sensing source</label>
                    <select wire:model="remoteSensingSource" class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink">
                        @foreach ($this->remoteSensingSources() as $option)
                            <option value="{{ $option->value }}">{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Temporal start</label>
                        <input type="date" wire:model="temporalStart" class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Temporal end</label>
                        <input type="date" wire:model="temporalEnd" class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink" />
                    </div>
                </div>
            @else
                <p class="text-xs text-ink-faint">AOI-based processing only applies to Google Earth Engine jobs — nothing to configure here for this provider.</p>
            @endif

            <div class="flex justify-between">
                <button type="button" wire:click="goToStep(2)" class="rounded-md border border-line px-4 py-2 text-sm font-medium text-ink-dim hover:bg-surface-sunken">
                    Back
                </button>
                <button type="button" wire:click="goToStep(4)" class="rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-strong">
                    Next
                </button>
            </div>
        </div>
    @endif

    {{-- Step 4 — Processing --}}
    @if ($step === 4)
        <div class="space-y-4">
            <div>
                <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Preprocessing</label>
                <div class="flex flex-wrap gap-3">
                    @foreach ($this->preprocessingSteps() as $option)
                        <label class="flex cursor-pointer items-center gap-2 text-sm text-ink-dim">
                            <input type="checkbox" wire:model="requestedPreprocessing" value="{{ $option->value }}" />
                            {{ $option->label() }}
                        </label>
                    @endforeach
                </div>
            </div>

            @if ($this->isGoogleEarthEngine())
                <div>
                    <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Spectral indices</label>
                    <div class="flex flex-wrap gap-3">
                        @foreach ($this->spectralIndices() as $option)
                            <label class="flex cursor-pointer items-center gap-2 text-sm text-ink-dim">
                                <input type="checkbox" wire:model="requestedIndices" value="{{ $option->value }}" />
                                {{ $option->label() }}
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="flex justify-between">
                <button type="button" wire:click="goToStep(3)" class="rounded-md border border-line px-4 py-2 text-sm font-medium text-ink-dim hover:bg-surface-sunken">
                    Back
                </button>
                <button type="button" wire:click="goToStep(5)" class="rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-strong">
                    Next
                </button>
            </div>
        </div>
    @endif

    {{-- Step 5 — Review & Submit --}}
    @if ($step === 5)
        <div class="space-y-4">
            <div class="rounded-lg border border-line bg-surface-raised p-4 text-sm">
                <dl class="space-y-1.5">
                    <div class="flex justify-between"><dt class="text-ink-dim">Provider</dt><dd class="text-ink">{{ \App\Enums\DataProvider::from($provider)->label() }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-dim">Source reference</dt><dd class="text-ink">{{ $sourceReference }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-dim">Format</dt><dd class="text-ink">{{ \App\Enums\AcquisitionFormat::from($format)->label() }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-dim">CRS</dt><dd class="text-ink">{{ $declaredCrs }}</dd></div>
                    @if ($this->isGoogleEarthEngine())
                        <div class="flex justify-between"><dt class="text-ink-dim">Remote sensing source</dt><dd class="text-ink">{{ \App\Enums\RemoteSensingSource::from($remoteSensingSource)->label() }}</dd></div>
                        <div class="flex justify-between"><dt class="text-ink-dim">AOI</dt><dd class="text-ink">{{ $useAssessmentAoi && $aoiId ? 'This assessment\'s current AOI' : 'None' }}</dd></div>
                    @endif
                    @if ($this->isLocalUpload())
                        <div class="flex justify-between"><dt class="text-ink-dim">File</dt><dd class="text-ink">{{ $uploadedFile?->getClientOriginalName() ?? 'None chosen' }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-ink-dim">Preprocessing</dt><dd class="text-ink">{{ count($requestedPreprocessing) === 0 ? 'None' : implode(', ', $requestedPreprocessing) }}</dd></div>
                    @if ($this->isGoogleEarthEngine())
                        <div class="flex justify-between"><dt class="text-ink-dim">Indices</dt><dd class="text-ink">{{ count($requestedIndices) === 0 ? 'None' : implode(', ', $requestedIndices) }}</dd></div>
                    @endif
                </dl>
            </div>

            <div class="flex justify-between">
                <button type="button" wire:click="goToStep(4)" class="rounded-md border border-line px-4 py-2 text-sm font-medium text-ink-dim hover:bg-surface-sunken">
                    Back
                </button>
                <div class="flex gap-2">
                    <button type="button" wire:click="cancel" class="rounded-md border border-line px-4 py-2 text-sm font-medium text-ink-dim hover:bg-surface-sunken">
                        Cancel
                    </button>
                    <button
                        type="button"
                        wire:click="submit"
                        wire:loading.attr="disabled"
                        wire:target="submit"
                        class="rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-strong disabled:opacity-60"
                    >
                        <span wire:loading.remove wire:target="submit">Schedule acquisition</span>
                        <span wire:loading wire:target="submit">Scheduling…</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
