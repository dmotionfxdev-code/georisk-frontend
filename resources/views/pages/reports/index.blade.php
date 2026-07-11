<div>
    <div class="mb-6">
        <h1 class="text-xl font-bold text-ink">Reports</h1>
        <p class="text-sm text-ink-dim">
            Every report ever generated across every assessment this tenant can see — real data from
            <code>GET /dashboard/reports</code>. To generate a new report, open an assessment's own
            Reports tab.
        </p>
    </div>

    @if ($loadError)
        <div class="rounded-lg border border-status-red bg-status-red/10 p-6 text-center text-sm text-status-red">
            {{ $loadError }}
        </div>
    @elseif (count($reports) === 0)
        <x-empty-state icon="▣" title="No reports yet" message="Open an assessment and use its Reports tab to generate the first one." />
    @else
        <div class="overflow-hidden rounded-lg border border-line">
            <table class="w-full text-sm">
                <thead class="bg-surface-sunken text-left text-xs uppercase tracking-wide text-ink-faint">
                    <tr>
                        <th class="px-4 py-2">Assessment</th>
                        <th class="px-4 py-2">Generated</th>
                        <th class="px-4 py-2">User</th>
                        <th class="px-4 py-2">Version</th>
                        <th class="px-4 py-2">Status</th>
                        <th class="px-4 py-2">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($reports as $report)
                        <tr class="border-t border-line">
                            <td class="px-4 py-2">
                                <a href="{{ route('assessments.show', $report->assessmentId) }}" class="font-medium text-brand-strong hover:underline">
                                    {{ $report->assessmentSummary?->name ?? $report->assessmentId }}
                                </a>
                            </td>
                            <td class="px-4 py-2">{{ $report->generatedAt->diffForHumans() }}</td>
                            <td class="px-4 py-2 font-mono text-xs">{{ $report->issuedBy }}</td>
                            <td class="px-4 py-2">v{{ $report->version }}</td>
                            <td class="px-4 py-2"><x-status-chip :status="$report->status" /></td>
                            <td class="px-4 py-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('assessments.reports.view', [$report->assessmentId, $report->id]) }}" target="_blank" class="text-xs font-medium text-brand-strong hover:underline">View</a>
                                    <a href="{{ route('assessments.reports.pdf', [$report->assessmentId, $report->id]) }}?download=1" class="text-xs font-medium text-brand-strong hover:underline">Download PDF</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
