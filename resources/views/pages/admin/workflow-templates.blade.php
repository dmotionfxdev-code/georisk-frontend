<div>
    <div class="mb-6">
        <h1 class="text-xl font-bold text-ink">Workflow Templates</h1>
        <p class="text-sm text-ink-dim">Real data from {{ config('georisk.base_url') }}</p>
    </div>

    @if ($loadError)
        <div class="rounded-lg border border-status-red bg-status-red/10 p-6 text-center text-sm text-status-red">
            {{ $loadError }}
        </div>
    @else
        <livewire:shared.data-table
            key="workflow-templates-table"
            :columns="[
                ['key' => 'name', 'label' => 'Template'],
                ['key' => 'hazard', 'label' => 'Hazard'],
                ['key' => 'version', 'label' => 'Version'],
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'stages', 'label' => 'Stages'],
            ]"
            :rows="$this->rows()"
            :row-actions="$this->rowActions()"
            :next-cursor="null"
            :has-more="false"
            :loading="$loading"
            empty-title="No workflow templates yet"
            empty-message="None have been authored for this tenant — creating one needs workflow_template:manage."
            empty-icon="⌘"
        />
    @endif
</div>
