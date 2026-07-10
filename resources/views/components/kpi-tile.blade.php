<div class="rounded-lg border border-line bg-surface-raised p-4">
    <p class="font-mono text-[10px] uppercase tracking-wide text-ink-faint">{{ $label }}</p>

    @if ($placeholder)
        <p class="mt-2 text-2xl font-bold text-ink-faint">—</p>
        <p class="mt-1 text-xs text-ink-faint">Wired up in a later wave</p>
    @else
        <p class="mt-2 text-2xl font-bold text-ink">{{ $value }}</p>
    @endif
</div>
