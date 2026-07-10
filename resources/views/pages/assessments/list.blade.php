<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-ink">Assessments</h1>
            <p class="text-sm text-ink-dim">Real data from the GeoRisk API — {{ config('georisk.base_url') }}</p>
        </div>

        <x-permission-gate permission="assessment:manage">
            <a
                href="{{ route('assessments.create') }}"
                class="rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-strong"
            >
                + New assessment
            </a>
        </x-permission-gate>
    </div>

    {{-- Status/Hazard filter the real API and reset pagination. Search/Owner/Date only
         filter what's already loaded — see AssessmentListPage's docblock for why. --}}
    <div class="mb-4 grid grid-cols-1 gap-3 rounded-lg border border-line bg-surface-raised p-4 sm:grid-cols-2 lg:grid-cols-5">
        <div>
            <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Search</label>
            <input
                type="text"
                wire:model.live.debounce.300ms="searchTerm"
                placeholder="Assessment name…"
                class="w-full rounded-md border border-line bg-surface px-3 py-1.5 text-sm text-ink focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
            >
        </div>

        <div>
            <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Status</label>
            <select
                wire:model.live="statusFilter"
                class="w-full rounded-md border border-line bg-surface px-3 py-1.5 text-sm text-ink focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
            >
                <option value="">Any</option>
                @foreach (\App\Enums\AssessmentStatus::cases() as $status)
                    <option value="{{ $status->value }}">{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Hazard</label>
            <select
                wire:model.live="hazardFilter"
                class="w-full rounded-md border border-line bg-surface px-3 py-1.5 text-sm text-ink focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
            >
                <option value="">Any</option>
                @foreach (\App\Enums\HazardType::cases() as $hazard)
                    <option value="{{ $hazard->value }}">{{ $hazard->label() }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Owner</label>
            <select
                wire:model.live="ownerFilter"
                class="w-full rounded-md border border-line bg-surface px-3 py-1.5 text-sm text-ink focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
            >
                <option value="">Anyone</option>
                @foreach ($owners as $owner)
                    <option value="{{ $owner['id'] }}">{{ $owner['email'] }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Created</label>
            <div class="flex items-center gap-1.5">
                <input
                    type="date"
                    wire:model.live="dateFrom"
                    class="w-full rounded-md border border-line bg-surface px-2 py-1.5 text-sm text-ink focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
                >
                <span class="text-ink-faint">–</span>
                <input
                    type="date"
                    wire:model.live="dateTo"
                    class="w-full rounded-md border border-line bg-surface px-2 py-1.5 text-sm text-ink focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
                >
            </div>
        </div>
    </div>

    @if ($this->hasLocalFilters())
        <div class="mb-4 flex items-center justify-between rounded-md border border-dashed border-line bg-surface-sunken px-3 py-2 text-xs text-ink-dim">
            <span>Search / Owner / Created-date filter only the {{ count($assessments) }} row(s) already loaded — they don't re-query the API.</span>
            <button type="button" wire:click="clearFilters" class="font-medium text-brand-strong hover:underline">Clear all filters</button>
        </div>
    @endif

    @if ($loadError)
        <div class="rounded-lg border border-status-red bg-status-red/10 p-6 text-center">
            <p class="text-sm text-status-red">{{ $loadError }}</p>
            <button
                type="button"
                wire:click="retry"
                wire:loading.attr="disabled"
                class="mt-3 rounded-md border border-status-red px-3 py-1.5 text-sm font-medium text-status-red hover:bg-status-red/10"
            >
                Try again
            </button>
        </div>
    @else
        {{-- Wave 1: the same shared DataTable UserRosterPage and WorkflowTemplatePage use. --}}
        <livewire:shared.data-table
            key="assessments-table"
            :columns="[
                ['key' => 'name', 'label' => 'Name'],
                ['key' => 'hazard', 'label' => 'Hazard'],
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'updated', 'label' => 'Updated'],
                ['key' => 'actions', 'label' => ''],
            ]"
            :rows="$this->rows()"
            :next-cursor="$cursor"
            :has-more="$hasMore"
            :loading="$loading"
            empty-title="No assessments yet"
            empty-message="Create your first assessment to get started."
            empty-icon="▤"
        />
    @endif
</div>
