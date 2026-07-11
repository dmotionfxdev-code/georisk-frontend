<div>
    <div class="mb-6">
        <h1 class="text-xl font-bold text-ink">Activity Log</h1>
        <p class="text-sm text-ink-dim">
            Assembled from real Assessment/Dataset-Job/Report/Notification history — this platform has no
            dedicated backend audit-log endpoint yet (every domain event is written to an internal outbox for
            audit purposes, but nothing exposes it via API today), so Prediction and Validation runs are not
            included here (only a per-assessment list endpoint exists for those, not a tenant-wide one — see
            each assessment's own Prediction/Validation tabs for those). Search, filter, and pagination below
            operate on this assembled feed, not a backend cursor.
        </p>
    </div>

    @if ($loadError)
        <div class="mb-4 rounded-md border border-status-red bg-status-red/10 px-3 py-2 text-sm text-status-red">{{ $loadError }}</div>
    @elseif (! $loaded)
        <x-loading-state variant="table" :rows="6" />
    @else
        <div class="mb-4 flex flex-wrap items-center gap-2">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search user, action, assessment, status…" class="w-64 rounded-md border border-line bg-surface px-3 py-1.5 text-sm">
            <select wire:model.live="sourceType" class="rounded-md border border-line bg-surface px-3 py-1.5 text-sm">
                <option value="">All sources</option>
                <option value="ASSESSMENT">Assessment</option>
                <option value="DATA_ACQUISITION">Data Acquisition</option>
                <option value="REPORT">Report</option>
                <option value="NOTIFICATION">Notification</option>
            </select>
            <span class="ml-auto text-xs text-ink-dim">{{ count($this->filteredEntries()) }} matching event(s)</span>
        </div>

        @if (count($this->filteredEntries()) === 0)
            <x-empty-state icon="☰" title="No matching activity" message="Try a different search or filter." />
        @else
            <div class="overflow-hidden rounded-lg border border-line">
                <table class="w-full text-sm">
                    <thead class="bg-surface-sunken text-left text-xs uppercase tracking-wide text-ink-faint">
                        <tr>
                            <th class="px-4 py-2">Time</th>
                            <th class="px-4 py-2">User</th>
                            <th class="px-4 py-2">Action</th>
                            <th class="px-4 py-2">Assessment</th>
                            <th class="px-4 py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($this->paginatedEntries() as $entry)
                            <tr class="border-t border-line">
                                <td class="px-4 py-2 text-xs text-ink-dim" title="{{ $entry->timestamp->toDayDateTimeString() }}">{{ $entry->timestamp->diffForHumans() }}</td>
                                <td class="px-4 py-2 font-mono text-xs">{{ $entry->user }}</td>
                                <td class="px-4 py-2">{{ $entry->action }}</td>
                                <td class="px-4 py-2">
                                    @if ($entry->assessmentId)
                                        <a href="{{ route('assessments.show', $entry->assessmentId) }}" class="text-brand-strong hover:underline">{{ $entry->assessmentName }}</a>
                                    @else
                                        <span class="text-ink-faint">{{ $entry->assessmentName ?? '—' }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2 font-mono text-xs">{{ $entry->status }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-3 flex items-center justify-between text-xs text-ink-dim">
                <span>Page {{ $page }} of {{ $this->totalPages() }}</span>
                <div class="flex gap-2">
                    <button type="button" wire:click="goToPage({{ $page - 1 }})" @if($page <= 1) disabled @endif class="rounded-md border border-line px-2 py-1 disabled:opacity-40">Previous</button>
                    <button type="button" wire:click="goToPage({{ $page + 1 }})" @if($page >= $this->totalPages()) disabled @endif class="rounded-md border border-line px-2 py-1 disabled:opacity-40">Next</button>
                </div>
            </div>
        @endif
    @endif
</div>
