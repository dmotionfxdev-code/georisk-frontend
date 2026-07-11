<header class="flex h-16 items-center gap-4 border-b border-line bg-surface-raised px-4 sm:px-6 lg:px-8">
    <div class="flex-1"></div>

    <x-theme-switcher />

    @php
        $roleToneClasses = match ($roleTone) {
            'red' => 'border-status-red text-status-red',
            'amber' => 'border-status-amber text-status-amber',
            'green' => 'border-status-green text-status-green',
            default => 'border-status-neutral text-status-neutral',
        };
    @endphp

    @if ($user)
        <div class="flex items-center gap-3 border-l border-line pl-4">
            <span class="rounded-full border px-2.5 py-0.5 font-mono text-xs font-semibold {{ $roleToneClasses }}">
                {{ $user->role->label() }}
            </span>

            <a href="{{ route('profile') }}" class="hidden text-sm text-ink-dim hover:text-ink hover:underline sm:inline">{{ $user->email }}</a>

            <button
                type="button"
                wire:click="logout"
                wire:loading.attr="disabled"
                wire:target="logout"
                class="rounded-md border border-line px-3 py-1.5 text-sm font-medium text-ink-dim hover:bg-surface-sunken hover:text-ink disabled:opacity-50"
            >
                <span wire:loading.remove wire:target="logout">Log out</span>
                <span wire:loading wire:target="logout">Logging out…</span>
            </button>
        </div>
    @endif
</header>
