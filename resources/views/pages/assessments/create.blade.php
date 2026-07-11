<div class="mx-auto max-w-2xl">
    <h1 class="text-xl font-bold text-ink">New assessment</h1>

    {{-- Stepper --}}
    <div class="my-6 flex items-center gap-2">
        @foreach ([1 => 'Basic Information', 2 => 'Hazard Type', 3 => 'Workflow Template', 4 => 'Review & Submit'] as $n => $label)
            <div class="flex flex-1 items-center gap-2">
                <span
                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border font-mono text-xs font-semibold
                        {{ $step === $n ? 'border-brand bg-brand-soft text-brand-strong' : ($step > $n ? 'border-status-green text-status-green' : 'border-line text-ink-faint') }}"
                >
                    {{ $step > $n ? '✓' : $n }}
                </span>
                <span class="hidden text-xs font-medium sm:inline {{ $step === $n ? 'text-ink' : 'text-ink-faint' }}">{{ $label }}</span>
                @if ($n < 4)
                    <span class="h-px flex-1 bg-line"></span>
                @endif
            </div>
        @endforeach
    </div>

    <div class="rounded-lg border border-line bg-surface-raised p-6">
        {{-- Step 1: Basic Information --}}
        @if ($step === 1)
            <h2 class="mb-4 text-sm font-semibold text-ink">Basic Information</h2>

            <div>
                <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Assessment name</label>
                <input
                    type="text"
                    wire:model="name"
                    autofocus
                    placeholder="e.g. Rufiji Basin — Q3 Flood Watch"
                    class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
                >
                @error('name') <p class="mt-1 text-xs text-status-red">{{ $message }}</p> @enderror
            </div>

            <div class="mt-6 flex justify-end">
                <button
                    type="button"
                    wire:click="goToStep(2)"
                    class="rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-strong"
                >
                    Next →
                </button>
            </div>
        @endif

        {{-- Step 2: Hazard Type --}}
        @if ($step === 2)
            <h2 class="mb-4 text-sm font-semibold text-ink">Hazard Type</h2>

            <div class="grid grid-cols-2 gap-3">
                @foreach ($this->availableHazardTypes() as $hazard)
                    <button
                        type="button"
                        wire:click="selectHazard('{{ $hazard->value }}')"
                        {{ $hazard->isAvailable() ? '' : 'disabled' }}
                        class="rounded-md border p-4 text-left text-sm font-medium
                            {{ $hazardType === $hazard->value ? 'border-brand bg-brand-soft text-brand-strong' : 'border-line text-ink' }}
                            {{ $hazard->isAvailable() ? 'hover:border-brand' : 'cursor-not-allowed opacity-40' }}"
                    >
                        {{ $hazard->label() }}
                        @unless ($hazard->isAvailable())
                            <span class="mt-1 block text-xs font-normal text-ink-faint">— not yet supported by this platform</span>
                        @endunless
                    </button>
                @endforeach
            </div>

            <div class="mt-6 flex justify-between">
                <button type="button" wire:click="goToStep(1)" class="rounded-md border border-line px-4 py-2 text-sm font-medium text-ink-dim hover:bg-surface-sunken hover:text-ink">
                    ← Back
                </button>
                <button
                    type="button"
                    wire:click="goToStep(3)"
                    wire:loading.attr="disabled"
                    @disabled(! $hazardType)
                    class="rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-strong disabled:opacity-40"
                >
                    Next →
                </button>
            </div>
        @endif

        {{-- Step 3: Workflow Template (optional) --}}
        @if ($step === 3)
            <h2 class="mb-1 text-sm font-semibold text-ink">Workflow Template</h2>
            <p class="mb-4 text-xs text-ink-dim">
                Optional — choosing a published template starts the workflow immediately after creation.
                Skip this to create the assessment in DRAFT and start a workflow later from its Workspace.
            </p>

            @if (count($availableTemplates) === 0)
                <x-empty-state
                    icon="⌘"
                    title="No published templates for this hazard yet"
                    message="Skip this step — you can start a workflow later once one is published."
                />
            @else
                <div class="space-y-2">
                    @foreach ($availableTemplates as $template)
                        <label class="flex cursor-pointer items-center gap-3 rounded-md border p-3 text-sm {{ $selectedTemplateId === $template->id ? 'border-brand bg-brand-soft' : 'border-line' }}">
                            <input type="radio" wire:model="selectedTemplateId" value="{{ $template->id }}" class="accent-brand">
                            <span>
                                <span class="font-medium text-ink">{{ $template->name }}</span>
                                <span class="ml-2 font-mono text-xs text-ink-faint">v{{ $template->version }} · {{ count($template->stageDefinitions) }} stages</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            @endif

            <div class="mt-6 flex justify-between">
                <button type="button" wire:click="goToStep(2)" class="rounded-md border border-line px-4 py-2 text-sm font-medium text-ink-dim hover:bg-surface-sunken hover:text-ink">
                    ← Back
                </button>
                <button type="button" wire:click="goToStep(4)" class="rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-strong">
                    Next →
                </button>
            </div>
        @endif

        {{-- Step 4: Review & Submit --}}
        @if ($step === 4)
            <h2 class="mb-4 text-sm font-semibold text-ink">Review &amp; Submit</h2>

            @if ($submitError)
                <div class="mb-4 rounded-md border border-status-red bg-status-red/10 px-3 py-2 text-sm text-status-red">
                    {{ $submitError }}
                </div>
            @endif

            <dl class="divide-y divide-line rounded-md border border-line">
                <div class="flex justify-between px-4 py-2.5 text-sm">
                    <dt class="text-ink-dim">Name</dt>
                    <dd class="font-medium text-ink">{{ $name }}</dd>
                </div>
                <div class="flex justify-between px-4 py-2.5 text-sm">
                    <dt class="text-ink-dim">Hazard type</dt>
                    <dd class="font-medium text-ink">{{ \App\Enums\HazardType::from($hazardType)->label() }}</dd>
                </div>
                <div class="flex justify-between px-4 py-2.5 text-sm">
                    <dt class="text-ink-dim">Workflow</dt>
                    <dd class="font-medium text-ink">
                        @php $selected = collect($availableTemplates)->firstWhere('id', $selectedTemplateId); @endphp
                        @if ($selected)
                            Starts immediately with "{{ $selected->name }}"
                        @else
                            Not started — created in DRAFT
                        @endif
                    </dd>
                </div>
            </dl>

            <div class="mt-6 flex justify-between">
                <button type="button" wire:click="goToStep(3)" class="rounded-md border border-line px-4 py-2 text-sm font-medium text-ink-dim hover:bg-surface-sunken hover:text-ink">
                    ← Back
                </button>
                <button
                    type="button"
                    wire:click="submit"
                    wire:loading.attr="disabled"
                    wire:target="submit"
                    class="rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-strong disabled:opacity-60"
                >
                    <span wire:loading.remove wire:target="submit">Create assessment</span>
                    <span wire:loading wire:target="submit">Creating…</span>
                </button>
            </div>
        @endif
    </div>
</div>
