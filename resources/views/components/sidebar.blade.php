<aside
    x-bind:class="sidebarCollapsed ? 'w-16' : 'w-64'"
    class="hidden shrink-0 border-r border-line bg-surface-raised transition-[width] duration-150 sm:flex sm:flex-col"
>
    <div class="flex h-16 items-center gap-2 border-b border-line px-4">
        <span class="text-lg font-bold text-brand-strong">◎</span>
        <span x-show="!sidebarCollapsed" class="text-sm font-bold uppercase tracking-wide text-ink">
            NOVA GeoRisk
        </span>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto px-2 py-4">
        @foreach ($items as $item)
            @if ($item['available'])
                <a
                    href="{{ route($item['route']) }}"
                    class="flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition-colors
                        {{ $active === $item['key']
                            ? 'bg-brand-soft text-brand-strong'
                            : 'text-ink-dim hover:bg-surface-sunken hover:text-ink' }}"
                >
                    <span class="w-4 text-center">{{ $item['icon'] }}</span>
                    <span x-show="!sidebarCollapsed">{{ $item['label'] }}</span>
                </a>
            @else
                <span
                    title="Coming in a later wave"
                    class="flex items-center gap-3 rounded-md border border-dashed border-line px-3 py-2 text-sm text-ink-faint opacity-60"
                >
                    <span class="w-4 text-center">{{ $item['icon'] }}</span>
                    <span x-show="!sidebarCollapsed">{{ $item['label'] }}</span>
                </span>
            @endif
        @endforeach

        @if ($isAdmin)
            <div class="mt-4 border-t border-dashed border-line pt-4">
                <p x-show="!sidebarCollapsed" class="px-3 pb-1 font-mono text-[10px] uppercase tracking-wide text-ink-faint">
                    Admin / Owner only
                </p>

                <a
                    href="{{ route('admin.users') }}"
                    class="flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition-colors
                        {{ $active === 'admin'
                            ? 'bg-brand-soft text-brand-strong'
                            : 'text-ink-dim hover:bg-surface-sunken hover:text-ink' }}"
                >
                    <span class="w-4 text-center">⚙</span>
                    <span x-show="!sidebarCollapsed">Users</span>
                </a>

                <a
                    href="{{ route('admin.workflow-templates') }}"
                    class="flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition-colors
                        {{ $active === 'admin'
                            ? 'bg-brand-soft text-brand-strong'
                            : 'text-ink-dim hover:bg-surface-sunken hover:text-ink' }}"
                >
                    <span class="w-4 text-center">⌘</span>
                    <span x-show="!sidebarCollapsed">Workflow Templates</span>
                </a>
            </div>
        @endif
    </nav>

    <button
        type="button"
        x-on:click="sidebarCollapsed = !sidebarCollapsed"
        class="flex items-center justify-center border-t border-line py-3 text-ink-faint hover:bg-surface-sunken hover:text-ink"
    >
        <span x-show="!sidebarCollapsed">« Collapse</span>
        <span x-show="sidebarCollapsed">»</span>
    </button>
</aside>
