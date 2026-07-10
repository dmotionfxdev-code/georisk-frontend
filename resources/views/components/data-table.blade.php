<div>
    @if ($loading)
        <x-loading-state variant="table" :rows="4" />
    @elseif (count($rows) === 0)
        <x-empty-state :title="$emptyTitle" :message="$emptyMessage" :icon="$emptyIcon" />
    @else
        <div class="overflow-hidden rounded-lg border border-line bg-surface-raised">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-surface-sunken text-left font-mono text-[10px] uppercase tracking-wide text-ink-faint">
                        <tr>
                            @foreach ($columns as $column)
                                <th class="whitespace-nowrap px-4 py-2.5">{{ $column['label'] }}</th>
                            @endforeach
                            @if (count($rowActions) > 0)
                                <th class="px-4 py-2.5"></th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($rows as $row)
                            <tr wire:key="row-{{ $row[$rowKey] }}" class="hover:bg-surface-sunken">
                                @foreach ($columns as $column)
                                    <td class="whitespace-nowrap px-4 py-3 text-ink">
                                        {!! $row[$column['key']] ?? '' !!}
                                    </td>
                                @endforeach

                                @if (count($rowActions) > 0)
                                    <td class="px-4 py-3 text-right">
                                        <div class="flex justify-end gap-3">
                                            @foreach ($rowActions as $action)
                                                <x-permission-gate :permission="$action['permission'] ?? null">
                                                    <button
                                                        type="button"
                                                        wire:click="runAction('{{ $action['event'] }}', '{{ $row[$rowKey] }}')"
                                                        wire:loading.attr="disabled"
                                                        wire:target="runAction('{{ $action['event'] }}', '{{ $row[$rowKey] }}')"
                                                        class="font-medium text-brand-strong hover:underline disabled:opacity-50"
                                                    >
                                                        {{ $action['label'] }}
                                                    </button>
                                                </x-permission-gate>
                                            @endforeach
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if ($hasMore)
            <div class="mt-3 text-center">
                <button
                    type="button"
                    wire:click="requestPage"
                    wire:loading.attr="disabled"
                    wire:target="requestPage"
                    class="rounded-md border border-line px-4 py-1.5 text-sm font-medium text-ink-dim hover:bg-surface-sunken hover:text-ink disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="requestPage">Load more</span>
                    <span wire:loading wire:target="requestPage">Loading…</span>
                </button>
            </div>
        @endif
    @endif
</div>
