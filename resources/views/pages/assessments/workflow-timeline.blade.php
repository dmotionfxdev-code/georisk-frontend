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
