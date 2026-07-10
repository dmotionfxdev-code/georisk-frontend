<div wire:init="load">
    <div class="mb-3 flex items-center justify-between">
        <h3 class="text-sm font-semibold text-ink">Sampling campaigns</h3>
        <x-permission-gate permission="assessment:manage">
            <button type="button" wire:click="openWizard" class="rounded-md bg-brand px-3 py-1.5 text-sm font-semibold text-white hover:bg-brand-strong">
                + New campaign
            </button>
        </x-permission-gate>
    </div>

    @if (! $loaded && ! $loadError)
        <x-loading-state variant="text" :rows="3" />
    @elseif ($loadError)
        <div class="rounded-lg border border-status-red bg-status-red/10 p-4 text-sm text-status-red">
            {{ $loadError }}
        </div>
    @elseif (count($campaigns) === 0)
        <x-empty-state icon="⬡" title="No sampling campaigns yet" message="Create one to generate stratified or simple random sample points over this assessment's AOI." />
    @else
        <div class="overflow-hidden rounded-lg border border-line bg-surface-raised">
            <table class="w-full text-sm">
                <thead class="bg-surface-sunken text-left font-mono text-[10px] uppercase tracking-wide text-ink-faint">
                    <tr>
                        <th class="px-4 py-2.5">Name</th>
                        <th class="px-4 py-2.5">Method</th>
                        <th class="px-4 py-2.5">Status</th>
                        <th class="px-4 py-2.5">Samples</th>
                        <th class="px-4 py-2.5">Created</th>
                        <th class="px-4 py-2.5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($campaigns as $campaign)
                        <tr class="cursor-pointer hover:bg-surface-sunken" wire:click="openCampaign('{{ $campaign->id }}')">
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-ink">{{ $campaign->name }}</td>
                            <td class="px-4 py-3 text-ink-dim">{{ $campaign->strategy->method->label() }}</td>
                            <td class="px-4 py-3">
                                <x-status-pill :label="$campaign->status->label()" :tone="$campaign->status->tone()" />
                            </td>
                            <td class="px-4 py-3 text-ink-dim">{{ $campaign->sampleCount }}</td>
                            <td class="px-4 py-3 text-ink-dim">{{ $campaign->createdAt->diffForHumans() }}</td>
                            <td class="px-4 py-3 text-right text-ink-faint">→</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
