<div wire:init="load">
    @if (! $loaded && ! $loadError)
        <x-loading-state variant="table" :rows="3" />
    @elseif ($loadError)
        <div class="rounded-lg border border-status-red bg-status-red/10 p-6 text-center text-sm text-status-red">
            {{ $loadError }}
        </div>
    @else
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold text-ink">Reports</h2>
                <p class="text-xs text-ink-dim">
                    Generated from this assessment's real Analysis/Prediction/Validation/Risk Layer results.
                    Every generation creates a brand-new, immutable version — reports cannot be deleted
                    (the backend has no delete endpoint for them).
                </p>
            </div>
            <x-permission-gate permission="assessment:manage">
                <button
                    type="button"
                    wire:click="generate"
                    wire:loading.attr="disabled"
                    wire:target="generate"
                    class="rounded-md bg-brand px-3 py-1.5 text-sm font-medium text-white hover:opacity-90 disabled:opacity-60"
                >
                    + Generate new report
                </button>
            </x-permission-gate>
        </div>

        @if ($flashMessage)
            <div class="mb-4 rounded-md border border-status-green bg-status-green/10 px-3 py-2 text-sm text-status-green">
                {{ $flashMessage }}
            </div>
        @endif
        @if ($actionError)
            <div class="mb-4 rounded-md border border-status-red bg-status-red/10 px-3 py-2 text-sm text-status-red">
                {{ $actionError }}
            </div>
        @endif

        @if (count($reports) === 0)
            <x-empty-state icon="▤" title="No reports yet" message="Generate the first one above — only the assessment itself is required; every other section fills in from whatever real Analysis/Prediction/Validation/Risk Layer data already exists." />
        @else
            <div class="overflow-hidden rounded-lg border border-line">
                <table class="w-full text-sm">
                    <thead class="bg-surface-sunken text-left text-xs uppercase tracking-wide text-ink-faint">
                        <tr>
                            <th class="px-4 py-2">Version</th>
                            <th class="px-4 py-2">Generated</th>
                            <th class="px-4 py-2">User</th>
                            <th class="px-4 py-2">Status</th>
                            <th class="px-4 py-2">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reports as $report)
                            <tr class="border-t border-line">
                                <td class="px-4 py-2">v{{ $report->version }}</td>
                                <td class="px-4 py-2">{{ $report->generatedAt->diffForHumans() }}</td>
                                <td class="px-4 py-2 font-mono text-xs">{{ $report->issuedBy }}</td>
                                <td class="px-4 py-2">
                                    <x-status-chip :status="$report->status" />
                                </td>
                                <td class="px-4 py-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('assessments.reports.view', [$assessmentId, $report->id]) }}" target="_blank" class="text-xs font-medium text-brand-strong hover:underline">
                                            View
                                        </a>
                                        <a href="{{ route('assessments.reports.pdf', [$assessmentId, $report->id]) }}" target="_blank" class="text-xs font-medium text-brand-strong hover:underline">
                                            Open PDF
                                        </a>
                                        <a href="{{ route('assessments.reports.pdf', [$assessmentId, $report->id]) }}?download=1" class="text-xs font-medium text-brand-strong hover:underline">
                                            Download PDF
                                        </a>
                                        @if ($report->status->value === 'DRAFT')
                                            <x-permission-gate permission="assessment:manage">
                                                <button type="button" wire:click="finalize('{{ $report->id }}')" wire:confirm="Finalize this report? This cannot be undone." class="text-xs font-medium text-ink-dim hover:text-ink hover:underline">
                                                    Finalize
                                                </button>
                                            </x-permission-gate>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @endif
</div>
