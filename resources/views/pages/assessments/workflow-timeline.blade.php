<div wire:init="load">
    @if (! $loaded && ! $loadError)
        <x-loading-state variant="text" :rows="3" />
    @elseif ($loadError)
        <div class="rounded-lg border border-status-red bg-status-red/10 p-4 text-sm text-status-red">
            {{ $loadError }}
        </div>
    @else
        @if ($assessmentStatus->value === 'DRAFT')
            <x-empty-state
                icon="⏸"
                title="Not ready yet"
                message="Mark this assessment Ready from the action bar above before a workflow can start."
            />
        @elseif ($assessmentStatus->value === 'READY' && $workflow->workflowTemplateId === null)
            <div class="rounded-lg border border-line bg-surface-raised p-4">
                <h3 class="text-sm font-semibold text-ink">Start the workflow</h3>
                <p class="mt-1 text-xs text-ink-dim">
                    Choose a published {{ $hazardType->label() }} template — only templates matching this
                    assessment's hazard type and in PUBLISHED status are eligible.
                </p>

                @if ($actionError)
                    <div class="mt-3 rounded-md border border-status-red bg-status-red/10 px-3 py-2 text-xs text-status-red">
                        {{ $actionError }}
                    </div>
                @endif

                @if (count($availableTemplates) === 0)
                    <p class="mt-3 text-xs text-ink-faint">
                        No published {{ $hazardType->label() }} templates yet — ask an Admin to publish one first.
                    </p>
                @else
                    <x-permission-gate permission="assessment:manage">
                        <div class="mt-3 flex flex-wrap items-end gap-3">
                            <div>
                                <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Template</label>
                                <select
                                    wire:model="selectedTemplateId"
                                    class="rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
                                >
                                    <option value="">Choose a template…</option>
                                    @foreach ($availableTemplates as $template)
                                        <option value="{{ $template->id }}">{{ $template->name }} (v{{ $template->version }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <button
                                type="button"
                                wire:click="startWorkflow"
                                wire:loading.attr="disabled"
                                wire:target="startWorkflow"
                                class="rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-strong disabled:opacity-60"
                            >
                                <span wire:loading.remove wire:target="startWorkflow">Start workflow</span>
                                <span wire:loading wire:target="startWorkflow">Starting…</span>
                            </button>
                        </div>
                    </x-permission-gate>
                @endif
            </div>
        @endif

        {{-- Wave 10 (spec §2) — cross-context milestone timeline, additive to the stage DAG table below. --}}
        <div class="mb-4 rounded-lg border border-line bg-surface-raised p-4">
            <h3 class="mb-1 text-sm font-semibold text-ink">Assessment Timeline</h3>
            <p class="mb-3 text-xs text-ink-dim">
                Assembled from real Assessment/Dataset/Analysis/Prediction/Validation/Risk-Layer/Report data —
                a milestone not yet reached shows honestly as "Not yet available," never a guessed date.
            </p>
            <ol class="space-y-0">
                @foreach ($this->milestones() as $i => $milestone)
                    <li class="relative flex gap-3 pb-4 last:pb-0">
                        @if (! $loop->last)
                            <span class="absolute left-[7px] top-4 h-full w-px {{ $milestone['available'] ? 'bg-status-green' : 'bg-line' }}"></span>
                        @endif
                        <span class="z-10 mt-1 h-3.5 w-3.5 shrink-0 rounded-full border-2 {{ $milestone['available'] ? 'border-status-green bg-status-green' : 'border-line bg-surface' }}"></span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-baseline gap-2">
                                <span class="text-sm font-medium {{ $milestone['available'] ? 'text-ink' : 'text-ink-faint' }}">{{ $milestone['label'] }}</span>
                                @if ($milestone['available'])
                                    <span class="text-xs text-ink-dim">{{ $milestone['timestamp']->diffForHumans() }}</span>
                                    @if ($milestone['user'])
                                        <span class="font-mono text-[10px] text-ink-faint">by {{ $milestone['user'] }}</span>
                                    @endif
                                    @if ($milestone['durationFromPrevious'])
                                        <span class="rounded bg-surface-sunken px-1.5 py-0.5 font-mono text-[10px] text-ink-dim">+{{ $milestone['durationFromPrevious'] }}</span>
                                    @endif
                                @else
                                    <span class="text-xs text-ink-faint">Not yet available</span>
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>

        @if ($workflow->entries !== [])
            <div class="mt-4 overflow-hidden rounded-lg border border-line bg-surface-raised">
                <table class="w-full text-sm">
                    <thead class="bg-surface-sunken text-left font-mono text-[10px] uppercase tracking-wide text-ink-faint">
                        <tr>
                            <th class="px-4 py-2.5">Stage</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5">Attempts</th>
                            <th class="px-4 py-2.5">Started</th>
                            <th class="px-4 py-2.5">Completed</th>
                            <th class="px-4 py-2.5">Error</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($workflow->entries as $entry)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3 font-medium text-ink">
                                    {{ $entry->stageType->label() }}
                                    @if ($entry->stageType->isOptionalNonGating())
                                        <span class="ml-1 font-mono text-[10px] text-ink-faint">optional</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <x-status-pill :label="$entry->status->label()" :tone="$entry->status->tone()" />
                                </td>
                                <td class="px-4 py-3 text-ink-dim">{{ $entry->attemptCount }}</td>
                                <td class="px-4 py-3 text-ink-dim">{{ $entry->startedAt?->diffForHumans() ?? '—' }}</td>
                                <td class="px-4 py-3 text-ink-dim">{{ $entry->completedAt?->diffForHumans() ?? '—' }}</td>
                                <td class="px-4 py-3 text-status-red">{{ $entry->lastError ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @elseif ($assessmentStatus->value !== 'DRAFT' && $assessmentStatus->value !== 'READY')
            <x-empty-state title="No stage progress recorded" />
        @endif
    @endif
</div>
