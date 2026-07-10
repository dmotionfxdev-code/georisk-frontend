<div>
    <div class="mb-4 flex items-center gap-2 font-mono text-xs text-ink-faint">
        @foreach (['Basic Info & Method', 'Strategy', 'Review & Submit'] as $i => $label)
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

    {{-- Step 1 — Basic Info & Method --}}
    @if ($step === 1)
        <div class="space-y-4">
            <div>
                <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Campaign name</label>
                <input
                    type="text"
                    wire:model="name"
                    class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
                    placeholder="e.g. Flood exposure — round 1"
                />
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Method</label>
                <div class="flex gap-3">
                    @foreach ($this->methods() as $option)
                        <label class="flex cursor-pointer items-center gap-2 rounded-md border px-3 py-2 text-sm {{ $method === $option->value ? 'border-brand bg-brand-soft' : 'border-line' }}">
                            <input type="radio" wire:model="method" value="{{ $option->value }}" />
                            {{ $option->label() }}
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex justify-end">
                <button type="button" wire:click="goToStep(2)" wire:target="name" class="rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-strong">
                    Next
                </button>
            </div>
        </div>
    @endif

    {{-- Step 2 — Strategy --}}
    @if ($step === 2)
        <div class="space-y-4">
            <div>
                <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Sample size</label>
                <input
                    type="number"
                    wire:model="sampleSize"
                    class="w-40 rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
                />
            </div>

            @if ($this->requiresStrata())
                <div>
                    <div class="mb-1 flex items-center justify-between">
                        <label class="block text-xs font-medium uppercase tracking-wide text-ink-dim">Strata</label>
                        <button type="button" wire:click="addStratum" class="rounded border border-line px-2 py-1 font-mono text-xs text-ink-dim hover:bg-surface-sunken">+ Add stratum</button>
                    </div>

                    @if (count($strata) === 0)
                        <p class="text-xs text-ink-faint">Stratified random sampling requires at least one stratum.</p>
                    @endif

                    @foreach ($strata as $i => $stratum)
                        <div class="mb-2 flex items-center gap-2">
                            <input type="text" wire:model="strata.{{ $i }}.label" placeholder="Label" class="flex-1 rounded-md border border-line bg-surface px-3 py-1.5 text-sm text-ink" />
                            <input type="number" step="0.01" wire:model="strata.{{ $i }}.proportion" placeholder="Proportion" class="w-28 rounded-md border border-line bg-surface px-3 py-1.5 text-sm text-ink" />
                            <button type="button" wire:click="removeStratum({{ $i }})" class="rounded border border-line px-2 py-1.5 text-xs text-status-red hover:bg-status-red/10">✕</button>
                        </div>
                    @endforeach
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Allocation method</label>
                    <select wire:model="allocationMethod" class="rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink">
                        @foreach ($this->allocationMethods() as $option)
                            <option value="{{ $option->value }}">{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div>
                <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Output formats</label>
                <div class="flex gap-3">
                    @foreach ($this->outputFormatOptions() as $option)
                        <label class="flex cursor-pointer items-center gap-2 text-sm text-ink-dim">
                            <input type="checkbox" wire:model="outputFormats" value="{{ $option->value }}" />
                            {{ $option->label() }}
                        </label>
                    @endforeach
                </div>
            </div>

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

    {{-- Step 3 — Review & Submit --}}
    @if ($step === 3)
        <div class="space-y-4">
            <div class="rounded-lg border border-line bg-surface-raised p-4 text-sm">
                <dl class="space-y-1.5">
                    <div class="flex justify-between"><dt class="text-ink-dim">Name</dt><dd class="text-ink">{{ $name }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-dim">Method</dt><dd class="text-ink">{{ \App\Enums\SamplingMethod::from($method)->label() }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-dim">Sample size</dt><dd class="text-ink">{{ $sampleSize }}</dd></div>
                    @if ($this->requiresStrata())
                        <div class="flex justify-between"><dt class="text-ink-dim">Strata</dt><dd class="text-ink">{{ count($strata) }} defined</dd></div>
                        <div class="flex justify-between"><dt class="text-ink-dim">Allocation</dt><dd class="text-ink">{{ \App\Enums\AllocationMethod::from($allocationMethod)->label() }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-ink-dim">Output formats</dt><dd class="text-ink">{{ implode(', ', $outputFormats) }}</dd></div>
                </dl>
            </div>

            <div class="flex justify-between">
                <button type="button" wire:click="goToStep(2)" class="rounded-md border border-line px-4 py-2 text-sm font-medium text-ink-dim hover:bg-surface-sunken">
                    Back
                </button>
                <button
                    type="button"
                    wire:click="submit"
                    wire:loading.attr="disabled"
                    wire:target="submit"
                    class="rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-strong disabled:opacity-60"
                >
                    <span wire:loading.remove wire:target="submit">Create campaign</span>
                    <span wire:loading wire:target="submit">Creating…</span>
                </button>
            </div>
        </div>
    @endif
</div>
